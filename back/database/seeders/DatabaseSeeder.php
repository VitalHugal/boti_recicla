<?php

namespace Database\Seeders;

use App\Models\Participation;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Products and the name blacklist are reference data seeded by their
     * migrations; this only adds demo participations for local development.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        Participation::factory()->count(5)->completed()->create();
    }
}
