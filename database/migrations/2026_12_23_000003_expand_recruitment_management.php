<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->id();
            $table->string('job_title');
            $table->foreignId('designation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('number_of_vacancies')->default(1);
            $table->string('employment_type');
            $table->string('job_location');
            $table->decimal('salary_minimum', 12, 2)->nullable();
            $table->decimal('salary_maximum', 12, 2)->nullable();
            $table->string('required_experience', 100)->nullable();
            $table->text('educational_requirements')->nullable();
            $table->longText('job_description');
            $table->text('required_skills')->nullable();
            $table->date('application_deadline');
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->index(['status', 'application_deadline']);
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->foreignId('job_vacancy_id')->nullable()->after('id')->constrained('job_vacancies')->nullOnDelete();
            $table->text('address')->nullable()->after('phone');
            $table->text('educational_qualification')->nullable()->after('address');
            $table->decimal('years_of_experience', 5, 2)->nullable()->after('educational_qualification');
            $table->longText('cover_letter')->nullable()->after('cv_storage_path');
            $table->timestamp('applied_at')->nullable()->after('cover_letter');
            $table->dropForeign(['created_by']);
            $table->unsignedBigInteger('created_by')->nullable()->change();
            $table->index(['job_vacancy_id', 'status']);
            $table->unique(['job_vacancy_id', 'email']);
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::table('job_applications')
            ->whereNull('applied_at')
            ->update(['applied_at' => DB::raw('created_at')]);

        Schema::create('job_interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained('job_applications')->cascadeOnDelete();
            $table->date('interview_date');
            $table->time('interview_time');
            $table->string('interview_type');
            $table->string('meeting_link')->nullable();
            $table->string('interview_location')->nullable();
            $table->text('notes')->nullable();
            $table->string('result')->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['job_application_id', 'interview_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_interviews');

        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropUnique(['job_vacancy_id', 'email']);
            $table->dropIndex(['job_vacancy_id', 'status']);
            $table->dropForeign(['job_vacancy_id']);
            $table->dropForeign(['created_by']);
            $table->unsignedBigInteger('created_by')->nullable(false)->change();
            $table->dropColumn([
                'job_vacancy_id',
                'address',
                'educational_qualification',
                'years_of_experience',
                'cover_letter',
                'applied_at',
            ]);
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::dropIfExists('job_vacancies');
    }
};
