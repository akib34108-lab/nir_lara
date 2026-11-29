<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('external_properties', function (Blueprint $table) {
            $table->id();

            $table->foreignId('site_id')
                ->constrained('sites')
                ->restrictOnDelete();

            $table->string('property_code', 50);
            $table->string('property_name');
            $table->string('category', 100);

            $table->decimal('area', 10, 2);
            $table->string('area_unit', 30)->default('katha');

            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('width', 10, 2)->nullable();

            $table->string('location')->nullable();

            $table->unsignedTinyInteger('status')->default(1);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('document_title');
            $table->string('document_type', 50);
            $table->string('file_path');

            $table->text('description')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('external_properties');
    }
};
