<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('investment_installments')) {
            Schema::create('investment_installments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('investment_agreement_id')
                    ->constrained('investment_agreements')
                    ->cascadeOnDelete();
                $table->unsignedInteger('installment_no');
                $table->decimal('amount', 15, 2);
                $table->date('due_date');
                $table->text('note')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            $requiredColumns = [
                'id',
                'investment_agreement_id',
                'installment_no',
                'amount',
                'due_date',
                'note',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
                'deleted_at',
            ];

            foreach ($requiredColumns as $column) {
                if (! Schema::hasColumn('investment_installments', $column)) {
                    throw new RuntimeException(
                        "The existing investment_installments table is missing the required [{$column}] column."
                    );
                }
            }
        }

        if (! Schema::hasIndex('investment_installments', ['investment_agreement_id', 'installment_no'], 'unique')) {
            Schema::table('investment_installments', function (Blueprint $table) {
                $table->unique(
                    ['investment_agreement_id', 'installment_no'],
                    'investment_installments_agreement_no_unique'
                );
            });
        }

        if (! Schema::hasIndex('investment_installments', ['due_date', 'investment_agreement_id'], 'index')) {
            Schema::table('investment_installments', function (Blueprint $table) {
                $table->index(['due_date', 'investment_agreement_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_installments');
    }
};
