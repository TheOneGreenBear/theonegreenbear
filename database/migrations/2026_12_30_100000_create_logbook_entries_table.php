<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_entries', function (Blueprint $table) {
            $table->id();
            $table->date('done_on')->index();
            $table->string('kind', 20);
            $table->string('title', 120);
            $table->text('notes')->nullable();
            $table->json('parts')->comment('keys from resources/garage/parts.json');
            $table->unsignedInteger('mileage')->nullable();
            $table->unsignedInteger('cost_pence')->nullable();
            $table->text('private_notes')->nullable()->comment('only ever shown in the admin area');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logbook_entries');
    }
};
