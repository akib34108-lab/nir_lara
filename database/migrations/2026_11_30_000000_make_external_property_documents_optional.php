<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_properties', function (Blueprint $table) {
            $table->string('document_title')->nullable()->change();
            $table->string('document_type', 50)->nullable()->change();
            $table->string('file_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('external_properties', function (Blueprint $table) {
            $table->string('document_title')->nullable(false)->change();
            $table->string('document_type', 50)->nullable(false)->change();
            $table->string('file_path')->nullable(false)->change();
        });
    }
};
