<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gym_goals', function (Blueprint $table) {
            $table->id();
            $table->string('exercise', 100)->comment('as it is spelled in the gym log');
            $table->decimal('target_kg', 6, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_goals');
    }
};
