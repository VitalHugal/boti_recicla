<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Jobs\ReportRegisteredUsersToZabbix;
use App\Models\User;
use App\Support\CpfHasher;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class UserRegistrationService
{
    public function __construct(
        private readonly CpfHasher $cpfHasher,
        private readonly ProfanityFilter $profanityFilter,
    ) {}

    /**
     * @param  array{name: string, email: string, cpf: string, notify?: bool|null}  $data
     * @return array{user: User, token: string, expires_at: CarbonInterface}
     */
    public function register(array $data): array
    {
        if ($this->profanityFilter->containsProfanity($data['name'])) {
            throw new BusinessRuleException('Nome inválido. Por favor, verifique.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $cpfHash = $this->cpfHasher->hash($data['cpf']);

        return Cache::lock("register:{$cpfHash}", 10)->block(5, fn () => DB::transaction(function () use ($data, $cpfHash) {
            if (User::query()->where('cpf_hash', $cpfHash)->exists()) {
                throw new BusinessRuleException('CPF já registrado. Por favor, verifique.');
            }

            $user = User::create([
                'cpf_hash' => $cpfHash,
                'info_user' => [
                    'name' => Str::upper($data['name']),
                    'email' => Str::lower($data['email']),
                    'cpf' => $data['cpf'],
                    'notify' => isset($data['notify']) ? (bool) $data['notify'] : null,
                ],
            ]);

            $expiresAt = now()->addMinutes(config('sanctum.expiration'));
            $token = $user->createToken('mobile', expiresAt: $expiresAt)->plainTextToken;

            ReportRegisteredUsersToZabbix::dispatch()->afterCommit();

            Log::info('User registered.', ['user_id' => $user->id]);

            // Clients historically receive only the secret part of the Sanctum token.
            return ['user' => $user, 'token' => Str::after($token, '|'), 'expires_at' => $expiresAt];
        }));
    }
}
