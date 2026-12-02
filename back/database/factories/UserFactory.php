<?php

namespace Database\Factories;

use App\Models\User;
use App\Support\CpfHasher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        $cpf = self::generateCpf();

        return [
            'info_user' => [
                'name' => mb_strtoupper(fake()->name()),
                'email' => fake()->unique()->safeEmail(),
                'cpf' => $cpf,
                'notify' => fake()->boolean(),
            ],
            'cpf_hash' => app(CpfHasher::class)->hash($cpf),
        ];
    }

    public function named(string $name): static
    {
        return $this->state(fn (array $attributes) => [
            'info_user' => [...$attributes['info_user'], 'name' => mb_strtoupper($name)],
        ]);
    }

    public static function generateCpf(): string
    {
        $digits = array_map(fn () => random_int(0, 9), range(1, 9));

        for ($position = 9; $position < 11; $position++) {
            $sum = 0;

            foreach ($digits as $i => $digit) {
                $sum += $digit * (($position + 1) - $i);
            }

            $digits[] = ((10 * $sum) % 11) % 10;
        }

        return implode('', $digits);
    }
}
