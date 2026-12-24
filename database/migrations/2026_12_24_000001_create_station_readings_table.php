<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('station_readings', function (Blueprint $table) {
            $table->id();
            $table->decimal('temperature', 4, 1)->nullable()->comment('degrees Celsius; null without a thermometer');
            $table->unsignedTinyInteger('processor')->nullable()->comment('percent in use');
            $table->unsignedTinyInteger('memory')->nullable()->comment('percent in use');
            $table->unsignedTinyInteger('disk')->nullable()->comment('percent in use');
            $table->timestamp('up_since')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('station_readings');
    }
};
