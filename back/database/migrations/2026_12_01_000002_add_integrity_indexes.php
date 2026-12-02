<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('cpf_hash');
        });

        // The domain allows a single participation per user; enforce it in the database.
        Schema::table('participations', function (Blueprint $table) {
            $table->unique('fk_user_id');
        });

        Schema::table('exits', function (Blueprint $table) {
            $table->unique('fk_participation_id');
        });
    }

    public function down(): void
    {
        Schema::table('exits', function (Blueprint $table) {
            $table->dropUnique(['fk_participation_id']);
        });

        Schema::table('participations', function (Blueprint $table) {
            $table->dropUnique(['fk_user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['cpf_hash']);
        });
    }
};
