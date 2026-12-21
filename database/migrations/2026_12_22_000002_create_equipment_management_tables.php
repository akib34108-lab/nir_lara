<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_categories', function (Blueprint $table) {
            $table->id();
            $table->string('category_code', 50)->nullable()->unique();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('equipment_code', 50)->unique();
            $table->string('name');
            $table->foreignId('equipment_category_id')->constrained('equipment_categories')->restrictOnDelete();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable()->unique();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('operational_status')->default('available');
            $table->string('meter_type')->default('none');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['operational_status', 'equipment_category_id'], 'equip_status_category_idx');
        });

        Schema::create('equipment_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->restrictOnDelete();
            $table->foreignId('responsible_employee_id')->nullable()->constrained('employees')->restrictOnDelete();
            $table->date('assigned_on');
            $table->date('expected_return_on')->nullable();
            $table->date('actual_return_on')->nullable();
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['equipment_id', 'status'], 'equip_assign_status_idx');
            $table->index(['project_id', 'status'], 'equip_assign_project_idx');
            $table->index(['site_id', 'status'], 'equip_assign_site_idx');
        });

        Schema::create('equipment_maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->string('maintenance_type');
            $table->date('maintenance_date');
            $table->date('next_maintenance_date')->nullable();
            $table->string('service_provider')->nullable();
            $table->decimal('maintenance_cost', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('status')->default('scheduled');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['equipment_id', 'status'], 'equip_maint_status_idx');
            $table->index(['status', 'maintenance_date'], 'equip_maint_date_idx');
            $table->index('next_maintenance_date', 'equip_maint_next_idx');
        });

        Schema::create('equipment_fuel_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->restrictOnDelete();
            $table->string('fuel_type');
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 50);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->date('fuel_date');
            $table->decimal('meter_reading', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['equipment_id', 'fuel_date'], 'equip_fuel_date_idx');
            $table->index(['project_id', 'fuel_date'], 'equip_fuel_project_idx');
            $table->index(['site_id', 'fuel_date'], 'equip_fuel_site_idx');
        });

        Schema::create('equipment_usage_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at');
            $table->unsignedInteger('duration_minutes');
            $table->decimal('meter_reading', 14, 2)->nullable();
            $table->foreignId('operator_employee_id')->nullable()->constrained('employees')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['equipment_id', 'started_at'], 'equip_usage_time_idx');
            $table->index(['project_id', 'started_at'], 'equip_usage_project_idx');
            $table->index(['site_id', 'started_at'], 'equip_usage_site_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_usage_records');
        Schema::dropIfExists('equipment_fuel_records');
        Schema::dropIfExists('equipment_maintenance_records');
        Schema::dropIfExists('equipment_assignments');
        Schema::dropIfExists('equipment');
        Schema::dropIfExists('equipment_categories');
    }
};
