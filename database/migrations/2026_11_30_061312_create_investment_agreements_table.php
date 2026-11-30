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
        Schema::create('investment_agreements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shareholder_id')
                ->constrained('share_holders')
                ->cascadeOnDelete();

            $table->foreignId('flat_id')
                ->constrained('floor_flats')
                ->cascadeOnDelete();

            $table->string('agreement_no')->unique();
            $table->date('agreement_date');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('down_payment', 15, 2)->default(0);
            $table->unsignedInteger('payment_duration')->nullable();

            $table->unsignedTinyInteger('status')
                ->default(1)
                ->comment('1 = Active, 2 = Completed, 3 = Cancelled');

            $table->string('agreement_file')->nullable();
            $table->text('description')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investment_agreements');
    }
};
