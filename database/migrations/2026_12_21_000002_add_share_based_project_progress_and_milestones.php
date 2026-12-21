<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->unsignedTinyInteger('progress')->default(0)->after('project_status');
        });

        Schema::create('site_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('milestones')->nullOnDelete();
            $table->string('milestone_name');
            $table->decimal('percentage', 5, 2);
            $table->string('status')->default('pending');
            $table->date('completed_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['site_id', 'milestone_id']);
        });

        Schema::create('site_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->date('progress_date');
            $table->unsignedTinyInteger('progress_percentage');
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_progress');
        Schema::dropIfExists('site_milestones');

        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('progress');
        });
    }
};
