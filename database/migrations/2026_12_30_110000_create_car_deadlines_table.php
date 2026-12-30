<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_deadlines', function (Blueprint $table) {
            $table->string('name', 20)->primary();
            $table->date('due_on');
            $table->smallInteger('reminded_at')->nullable()->comment('the last reminder sent for this date, in days before it');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_deadlines');
    }
};
