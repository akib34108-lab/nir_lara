<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('floor_flats', 'shareholder_id')) {
            Schema::table('floor_flats', function (Blueprint $table) {
                $table->foreignId('shareholder_id')
                    ->nullable()
                    ->constrained('share_holders')
                    ->nullOnDelete();
            });
        } else {
            $shareholderForeignKey = collect(Schema::getForeignKeys('floor_flats'))
                ->first(fn (array $foreignKey) => $foreignKey['columns'] === ['shareholder_id']);

            if (! $shareholderForeignKey || $shareholderForeignKey['foreign_table'] !== 'share_holders') {
                $hasOrphanedShareholders = DB::table('floor_flats as flats')
                    ->leftJoin('share_holders as shareholders', 'shareholders.id', '=', 'flats.shareholder_id')
                    ->whereNotNull('flats.shareholder_id')
                    ->whereNull('shareholders.id')
                    ->exists();

                if ($hasOrphanedShareholders) {
                    throw new RuntimeException(
                        'Flat shareholder IDs must be mapped to share_holders before applying allocation snapshots.'
                    );
                }

                if ($shareholderForeignKey) {
                    Schema::table('floor_flats', function (Blueprint $table) use ($shareholderForeignKey) {
                        $table->dropForeign($shareholderForeignKey['name']);
                    });
                }

                Schema::table('floor_flats', function (Blueprint $table) {
                    $table->foreign('shareholder_id')
                        ->references('id')
                        ->on('share_holders')
                        ->nullOnDelete();
                });
            }
        }

        if (! Schema::hasColumn('floor_flats', 'ownership_percentage')) {
            Schema::table('floor_flats', function (Blueprint $table) {
                $table->decimal('ownership_percentage', 11, 8)->nullable();
            });
        }

        Schema::table('investment_agreements', function (Blueprint $table) {
            if (! Schema::hasColumn('investment_agreements', 'site_id_snapshot')) {
                $table->foreignId('site_id_snapshot')
                    ->nullable()
                    ->constrained('sites')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('investment_agreements', 'share_percentage')) {
                $table->decimal('share_percentage', 11, 8)->nullable();
            }
            if (! Schema::hasColumn('investment_agreements', 'project_budget_snapshot')) {
                $table->decimal('project_budget_snapshot', 15, 2)->nullable();
            }
            if (! Schema::hasColumn('investment_agreements', 'allocation_flat_count')) {
                $table->unsignedInteger('allocation_flat_count')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('investment_agreements', function (Blueprint $table) {
            if (Schema::hasColumn('investment_agreements', 'site_id_snapshot')) {
                $table->dropForeign(['site_id_snapshot']);
                $table->dropColumn('site_id_snapshot');
            }
            $columns = array_values(array_filter([
                'share_percentage',
                'project_budget_snapshot',
                'allocation_flat_count',
            ], fn (string $column) => Schema::hasColumn('investment_agreements', $column)));
            if ($columns) {
                $table->dropColumn($columns);
            }
        });

        if (Schema::hasColumn('floor_flats', 'ownership_percentage')) {
            Schema::table('floor_flats', fn (Blueprint $table) => $table->dropColumn('ownership_percentage'));
        }
    }
};
