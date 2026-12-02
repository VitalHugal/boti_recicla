<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Participation;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Owns the weighing lifecycle. Every transition runs inside a transaction
 * with the participation row locked, so concurrent totem/mobile calls
 * cannot interleave.
 */
final class ParticipationService
{
    /** The station weighs one user at a time. */
    private const QUEUE_LOCK = 'weighing-queue';

    public function current(): ?Participation
    {
        return Participation::query()
            ->inProgress()
            ->whereHas('user')
            ->with('user')
            ->latest('id')
            ->first();
    }

    public function start(User $user): Participation
    {
        try {
            return Cache::lock(self::QUEUE_LOCK, 10)->block(5, fn () => DB::transaction(function () use ($user) {
                $existing = $user->participation()->first();

                if ($existing !== null) {
                    throw new BusinessRuleException(
                        $existing->isInProgress() ? 'Participação em andamento.' : 'Usuário já participou.',
                        data: ['idParticipation' => $existing->id],
                    );
                }

                $active = $this->current();

                if ($active !== null) {
                    throw new BusinessRuleException('Participação em andamento.', data: ['idParticipation' => $active->id]);
                }

                $participation = $user->participation()->create(['started_weighing' => true]);

                Log::info('Weighing started.', ['participation_id' => $participation->id, 'user_id' => $user->id]);

                return $participation;
            }));
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Usuário já participou.');
        } catch (LockTimeoutException) {
            throw new BusinessRuleException('Participação em andamento.', Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }

    public function confirm(User $user): Participation
    {
        return $this->transition($user, function (Participation $participation) {
            if (! $participation->isInProgress()) {
                throw new BusinessRuleException('Não há pesagem em andamento para confirmar.');
            }

            $participation->update(['confirmation_weighing' => true]);
        }, 'Weighing confirmed.');
    }

    public function finishWeighing(User $user): Participation
    {
        return $this->transition($user, function (Participation $participation) {
            if ($participation->finished_weighing) {
                throw new BusinessRuleException('A pesagem desse usuário já foi finalizada.');
            }

            if (! $participation->confirmation_weighing) {
                throw new BusinessRuleException('Não é possível finalizar a pesagem pois ainda não foi confirmada pelo totem.');
            }

            $participation->update(['finished_weighing' => true]);
        }, 'Weighing finished.', missingMessage: 'Usuário informado não tem nenhuma pesagem para finalizar.');
    }

    public function recordResults(User $user, int $credits, int $weight): Participation
    {
        return $this->transition($user, function (Participation $participation) use ($credits, $weight) {
            if ($participation->finished_interaction) {
                throw new BusinessRuleException('Essa participação já foi finalizada.');
            }

            if (! $participation->finished_weighing) {
                throw new BusinessRuleException('A pesagem ainda não foi finalizada.');
            }

            $participation->update([
                'credit' => $credits,
                'trash_weight' => $weight,
                'over_700' => $weight >= config('botirecicla.min_weight_for_redemption'),
            ]);
        }, 'Weighing results recorded.');
    }

    public function finishInteraction(User $user): Participation
    {
        return $this->transition($user, function (Participation $participation) {
            if ($participation->finished_interaction) {
                throw new BusinessRuleException('Essa participação já foi finalizada.');
            }

            $participation->update(['finished_interaction' => true]);
        }, 'Interaction finished.');
    }

    /**
     * Totem timeout: closes the participation and deactivates the user.
     */
    public function timeout(User $user): Participation
    {
        return $this->transition($user, function (Participation $participation) use ($user) {
            $participation->update([
                'started_weighing' => true,
                'confirmation_weighing' => true,
                'finished_weighing' => true,
                'finished_interaction' => true,
            ]);

            $user->tokens()->delete();
            $user->delete();
        }, 'Participation timed out.');
    }

    public function forUser(User $user): Participation
    {
        return $user->participation()->first() ?? throw $this->missing();
    }

    /**
     * Finished participations still waiting for a redemption.
     *
     * Personal data is encrypted at rest, so the name filter has to run
     * after decryption instead of in SQL.
     *
     * @return Collection<int, Participation>
     */
    public function awaitingRedemption(?string $name = null): Collection
    {
        $needle = $name === null ? null : Str::lower(Str::ascii($name));

        return Participation::query()
            ->eligibleForRedemption()
            ->with('user')
            ->latest()
            ->get()
            ->when($needle !== null, fn (Collection $items) => $items->filter(
                fn (Participation $p) => str_contains(Str::lower(Str::ascii((string) $p->user->name)), $needle)
            ))
            ->values();
    }

    /**
     * @param  callable(Participation): void  $apply
     */
    private function transition(User $user, callable $apply, string $logMessage, ?string $missingMessage = null): Participation
    {
        return DB::transaction(function () use ($user, $apply, $logMessage, $missingMessage) {
            $participation = $user->participation()->lockForUpdate()->first()
                ?? throw $this->missing($missingMessage);

            $apply($participation);

            Log::info($logMessage, ['participation_id' => $participation->id, 'user_id' => $user->id]);

            return $participation;
        });
    }

    private function missing(?string $message = null): BusinessRuleException
    {
        return new BusinessRuleException(
            $message ?? 'Nenhuma participação encontrada para o id informado. Por favor, verifique.',
            Response::HTTP_NOT_FOUND,
        );
    }
}
