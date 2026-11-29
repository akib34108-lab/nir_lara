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
        Schema::create('external_property_details', function (Blueprint $table) {
        $table->id();

        $table->foreignId('external_property_id')
            ->constrained('external_properties')
            ->cascadeOnDelete();

        $table->string('field_name', 100);
        $table->text('field_value')->nullable();

        $table->timestamps();

        $table->unique(['external_property_id', 'field_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('external_property_details');
    }
};
