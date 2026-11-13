<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kod_rahsia_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->unsignedBigInteger('host_id')->nullable();
            $table->json('state');
            $table->json('settings');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index('updated_at');
        });

        Schema::create('kod_rahsia_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('kod_rahsia_rooms')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('name', 24);
            $table->string('team', 1)->nullable();
            $table->string('role', 3)->nullable();
            $table->json('words');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kod_rahsia_players');
        Schema::dropIfExists('kod_rahsia_rooms');
    }
};
