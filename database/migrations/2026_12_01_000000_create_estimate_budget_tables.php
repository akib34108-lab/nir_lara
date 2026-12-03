<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_CATEGORIES = [
        'Land Purchase',
        'Land Development',
        'Architectural Design',
        'Engineering & Consultancy',
        'Soil Testing',
        'Foundation Work',
        'Structural Construction',
        'Brick & Masonry Work',
        'Roofing & Slab Work',
        'Electrical Work',
        'Plumbing & Sanitary',
        'Lift & Elevator',
        'Flooring & Tiles',
        'Doors & Windows',
        'Painting & Finishing',
        'Interior Design',
        'Fire Safety',
        'Generator & Power Backup',
        'Water Supply & Tank',
        'Boundary Wall & Gate',
        'Labor Cost',
        'Construction Materials',
        'Government Approval & Fees',
        'Utility Connection',
        'Landscaping',
    ];

    public function up(): void
    {
        Schema::create('budget_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('is_predefined')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('estimate_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['site_id', 'created_at']);
        });

        Schema::create('estimate_budget_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estimate_budget_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('budget_categories')->restrictOnDelete();
            $table->decimal('estimated_amount', 15, 2);
            $table->timestamps();
            $table->unique(['estimate_budget_id', 'category_id']);
        });

        $now = now();
        DB::table('budget_categories')->insert(array_map(
            fn (string $name) => [
                'name' => $name,
                'is_predefined' => true,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            self::DEFAULT_CATEGORIES
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('estimate_budget_items');
        Schema::dropIfExists('estimate_budgets');
        Schema::dropIfExists('budget_categories');
    }
};
