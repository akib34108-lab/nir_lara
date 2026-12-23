<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->dateTime('ended_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('attendance_sessions')
            ->whereNull('ended_at')
            ->update([
                'ended_at' => DB::raw('started_at'),
                'worked_minutes' => 0,
            ]);

        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->dateTime('ended_at')->nullable(false)->change();
        });
    }
};
