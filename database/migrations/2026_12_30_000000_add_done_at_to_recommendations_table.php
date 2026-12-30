<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            $table->timestamp('done_at')->nullable()->after('status');
        });

        // The best guess for the ones that were checked out before this was kept.
        DB::table('recommendations')->where('status', 'done')->update(['done_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            $table->dropColumn('done_at');
        });
    }
};
