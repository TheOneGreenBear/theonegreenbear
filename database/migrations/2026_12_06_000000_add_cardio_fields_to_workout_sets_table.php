<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cardio entries (treadmill, rower...) record time and distance instead of sets, reps and weight,
     * so sets and reps become optional and each row says which kind it is.
     */
    public function up(): void
    {
        Schema::table('workout_sets', function (Blueprint $table) {
            $table->string('kind', 20)->default('strength')->after('exercise')->comment('strength or cardio');
            $table->unsignedSmallInteger('sets')->nullable()->default(null)->change();
            $table->unsignedSmallInteger('reps')->nullable()->default(null)->change();
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('weight_kg');
            $table->decimal('distance_km', 6, 2)->nullable()->after('duration_minutes');
        });
    }

    public function down(): void
    {
        DB::table('workout_sets')->whereNull('sets')->update(['sets' => 1]);
        DB::table('workout_sets')->whereNull('reps')->update(['reps' => 1]);

        Schema::table('workout_sets', function (Blueprint $table) {
            $table->dropColumn(['kind', 'duration_minutes', 'distance_km']);
            $table->unsignedSmallInteger('sets')->default(1)->nullable(false)->change();
            $table->unsignedSmallInteger('reps')->default(1)->nullable(false)->change();
        });
    }
};
