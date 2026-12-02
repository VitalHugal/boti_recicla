<?php

namespace Database\Factories;

use App\Models\Participation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participation>
 */
class ParticipationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fk_user_id' => User::factory(),
            'started_weighing' => true,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['confirmation_weighing' => true]);
    }

    public function weighed(): static
    {
        return $this->confirmed()->state(['finished_weighing' => true]);
    }

    public function completed(int $credits = 1000, int $weight = 800): static
    {
        return $this->weighed()->state([
            'credit' => $credits,
            'trash_weight' => $weight,
            'over_700' => $weight >= 700,
            'finished_interaction' => true,
        ]);
    }
}
