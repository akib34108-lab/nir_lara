<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_properties', function (Blueprint $table) {
            $table->string('dimension_unit', 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('external_properties', function (Blueprint $table) {
            $table->dropColumn('dimension_unit');
        });
    }
};
