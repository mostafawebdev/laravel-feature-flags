<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('description')->nullable();
            $table->boolean('enabled')->default(false);
            $table->unsignedTinyInteger('rollout')->default(100);
            $table->timestamps();
        });

        Schema::create('feature_flag_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_flag_id')->constrained('feature_flags')->cascadeOnDelete();
            $table->string('type', 16);            // user | tenant
            $table->string('value');
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['feature_flag_id', 'type', 'value']);
            $table->index(['type', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_flag_targets');
        Schema::dropIfExists('feature_flags');
    }
};
