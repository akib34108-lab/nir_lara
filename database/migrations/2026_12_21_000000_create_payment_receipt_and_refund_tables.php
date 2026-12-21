<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shareholder_payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_payment_id')
                ->constrained('shareholder_payments')
                ->restrictOnDelete();
            $table->string('receipt_no')->unique();
            $table->string('status', 24)->default('Issued');
            $table->timestamp('issued_at');
            $table->timestamp('last_reprinted_at')->nullable();
            $table->unsignedInteger('reprint_count')->default(0);
            $table->json('payment_snapshot')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shareholder_payment_id', 'status']);
        });

        Schema::create('shareholder_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_id')
                ->constrained('share_holders')
                ->restrictOnDelete();
            $table->foreignId('investment_agreement_id')
                ->constrained('investment_agreements')
                ->restrictOnDelete();
            $table->foreignId('shareholder_payment_id')->nullable()
                ->constrained('shareholder_payments')
                ->restrictOnDelete();
            $table->string('refund_reference')->unique();
            $table->date('refund_date');
            $table->decimal('amount', 15, 2);
            $table->string('refund_method', 32);
            $table->string('refund_reason', 255);
            $table->string('transaction_reference')->nullable();
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status', 24)->default('Completed');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['refund_date', 'shareholder_id', 'status']);
        });

        Schema::create('shareholder_refund_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shareholder_refund_id');
            $table->unsignedBigInteger('shareholder_payment_allocation_id');
            $table->decimal('amount', 15, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('shareholder_refund_id', 'sra_refund_fk')
                ->references('id')
                ->on('shareholder_refunds')
                ->cascadeOnDelete();
            $table->foreign('shareholder_payment_allocation_id', 'sra_payment_alloc_fk')
                ->references('id')
                ->on('shareholder_payment_allocations')
                ->restrictOnDelete();
            $table->index(['shareholder_refund_id', 'shareholder_payment_allocation_id'], 'sra_refund_payment_alloc_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shareholder_refund_allocations');
        Schema::dropIfExists('shareholder_refunds');
        Schema::dropIfExists('shareholder_payment_receipts');
    }
};
