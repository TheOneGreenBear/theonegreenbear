<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('day_logs', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('subject_type', 20)->comment('game, anime or project');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedInteger('amount')->default(0)->comment('game: minutes played; anime: episodes watched; project: syncs that saw new code');
            $table->timestamps();

            $table->unique(['day', 'subject_type', 'subject_id']);
        });

        Schema::table('anime_entries', function (Blueprint $table) {
            $table->date('finished_on')->nullable()->after('list_updated_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('anime_entries', function (Blueprint $table) {
            $table->dropIndex(['finished_on']);
            $table->dropColumn('finished_on');
        });

        Schema::dropIfExists('day_logs');
    }
};
