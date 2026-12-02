<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Static API tokens moved to the environment (TOTEM_API_TOKEN / PARTNER_API_TOKEN).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('app_token');
    }

    public function down(): void
    {
        Schema::create('app_token', function (Blueprint $table) {
            $table->id();
            $table->string('token');
            $table->timestamps();
            $table->softDeletes();
        });
    }
};
