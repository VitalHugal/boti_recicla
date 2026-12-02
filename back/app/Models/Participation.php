<?php

namespace App\Models;

use Database\Factories\ParticipationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One weighing session per user. Lifecycle:
 * started -> confirmed (totem) -> finished weighing -> results -> finished interaction.
 */
class Participation extends Model
{
    /** @use HasFactory<ParticipationFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'participations';

    protected $fillable = [
        'fk_user_id',
        'started_weighing',
        'confirmation_weighing',
        'finished_weighing',
        'finished_interaction',
        'redeemed_credit',
        'credit',
        'trash_weight',
        'over_700',
    ];

    protected function casts(): array
    {
        return [
            'started_weighing' => 'boolean',
            'confirmation_weighing' => 'boolean',
            'finished_weighing' => 'boolean',
            'finished_interaction' => 'boolean',
            'redeemed_credit' => 'boolean',
            'over_700' => 'boolean',
            'credit' => 'integer',
            'trash_weight' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user_id');
    }

    public function redemption(): HasOne
    {
        return $this->hasOne(Redemption::class, 'fk_participation_id');
    }

    public function isInProgress(): bool
    {
        return $this->started_weighing && ! $this->finished_interaction;
    }

    /**
     * Totem state for the "check-finish-weight" endpoint:
     * false = weighing in progress, true = weighing finished, null = nothing to report.
     */
    public function weighingStatus(): ?bool
    {
        if (! $this->started_weighing) {
            return null;
        }

        if ($this->finished_interaction && $this->credit === null && $this->trash_weight === null) {
            return null;
        }

        return (bool) $this->finished_weighing;
    }

    public function scopeInProgress(Builder $query): void
    {
        $query->where('started_weighing', true)
            ->where(fn (Builder $q) => $q->whereNull('finished_interaction')->orWhere('finished_interaction', false));
    }

    public function scopeEligibleForRedemption(Builder $query): void
    {
        $query->where('finished_interaction', true)
            ->where('trash_weight', '>=', config('botirecicla.min_weight_for_redemption'))
            ->where(fn (Builder $q) => $q->whereNull('redeemed_credit')->orWhere('redeemed_credit', false))
            ->whereHas('user');
    }
}
