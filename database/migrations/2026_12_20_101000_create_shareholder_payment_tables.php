<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shareholder_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_id')
                ->constrained('share_holders')
                ->restrictOnDelete();
            $table->foreignId('investment_agreement_id')
                ->constrained('investment_agreements')
                ->restrictOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 32);
            $table->string('transaction_reference')->nullable();
            $table->text('notes')->nullable();
            $table->string('receipt_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('transaction_reference', 'shareholder_payments_reference_unique');
            $table->index(['payment_date', 'shareholder_id']);
        });

        Schema::create('shareholder_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shareholder_payment_id');
            $table->unsignedBigInteger('investment_installment_id');
            $table->decimal('amount', 15, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('shareholder_payment_id', 'shareholder_payment_allocations_payment_fk')
                ->references('id')
                ->on('shareholder_payments')
                ->cascadeOnDelete();
            $table->foreign('investment_installment_id', 'shareholder_payment_allocations_installment_fk')
                ->references('id')
                ->on('investment_installments')
                ->restrictOnDelete();
            $table->index('shareholder_payment_id', 'spa_payment_idx');
            $table->index('investment_installment_id', 'spa_installment_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shareholder_payment_allocations');
        Schema::dropIfExists('shareholder_payments');
    }
};
