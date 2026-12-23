<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobInterview;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruitmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_can_manage_vacancies_and_applications_without_duplicate_vacancy_applications(): void
    {
        [$hrManager, $department, $designation] = $this->recruitmentSetup();
        $this->actingAs($hrManager);
        Storage::fake('local');
        $this->get(route('home'))->assertOk()->assertSee('Recruitment Overview');

        $vacancyData = $this->vacancyData($department, $designation);
        $vacancyData['status'] = 'draft';
        $this->post(route('job-vacancies.store'), $vacancyData)
            ->assertRedirect(route('job-vacancies.index'));

        $vacancy = JobVacancy::firstOrFail();
        $this->assertSame('draft', $vacancy->status);
        $this->put(route('job-vacancies.update', $vacancy), $this->vacancyData($department, $designation))
            ->assertRedirect(route('job-vacancies.show', $vacancy));
        $vacancy->refresh();
        $this->assertSame('published', $vacancy->status);
        $this->assertTrue($vacancy->isAcceptingApplications());
        $this->get(route('job-vacancies.index'))->assertOk()->assertSee('Civil Engineer');
        $this->get(route('job-vacancies.show', $vacancy))->assertOk()->assertSee('Manage construction site operations.');
        $this->get(route('job-vacancies.edit', $vacancy))->assertOk()->assertSee('Edit Job Vacancy');
        $this->get(route('job-vacancies.create'))->assertOk()->assertSee('Create Job Vacancy');

        $applicationData = [
            'job_vacancy_id' => $vacancy->id,
            'applicant_name' => 'Samira Hasan',
            'email' => 'SAMIRA@example.test',
            'phone' => '01700000000',
            'address' => 'Dhaka',
            'educational_qualification' => 'BSc Civil Engineering',
            'years_of_experience' => 4.5,
            'cv' => UploadedFile::fake()->create('samira-cv.pdf', 100, 'application/pdf'),
            'cover_letter' => 'I am applying for this position.',
            'notes' => 'Internal screening note',
        ];
        $this->post(route('job-applications.store'), $applicationData)
            ->assertRedirect(route('job-applications.index'));

        $application = JobApplication::firstOrFail();
        $this->assertSame('samira@example.test', $application->email);
        $this->assertSame($vacancy->id, $application->job_vacancy_id);
        $this->assertSame('Civil Engineer', $application->position_applied_for);
        $this->assertSame('Internal screening note', $application->notes);
        $this->assertSame('I am applying for this position.', $application->cover_letter);
        $this->assertNotNull($application->applied_at);
        Storage::disk('local')->assertExists($application->cv_storage_path);
        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get(route('job-applications.cv', $application))->assertForbidden();
        $this->actingAs($hrManager)->get(route('job-applications.cv', $application))->assertOk();
        $publicReadyApplication = JobApplication::create([
            'job_vacancy_id' => $vacancy->id,
            'applicant_name' => 'Public Candidate',
            'position_applied_for' => $vacancy->job_title,
            'email' => 'public@example.test',
            'phone' => '01700000002',
            'applied_at' => now(),
        ]);
        $this->assertNull($publicReadyApplication->created_by);

        $duplicateData = $applicationData;
        unset($duplicateData['cv']);
        $this->from(route('job-applications.index'))
            ->post(route('job-applications.store'), $duplicateData)
            ->assertRedirect(route('job-applications.index'))
            ->assertSessionHasErrors('email');
        $this->assertSame(2, JobApplication::count());

        $this->get(route('job-applications.index', ['status' => 'applied', 'department_id' => $department->id]))
            ->assertOk()
            ->assertSee('Samira Hasan')
            ->assertSee('Civil Engineer');
        $this->get(route('job-applications.show', $application))
            ->assertOk()
            ->assertSee('Internal HR Notes')
            ->assertSee('Interview Management');

        $closedVacancy = $this->vacancyData($department, $designation);
        $closedVacancy['status'] = 'draft';
        $closedVacancy['application_deadline'] = now()->subDay()->toDateString();
        $this->post(route('job-vacancies.store'), $closedVacancy)->assertRedirect();
        $draft = JobVacancy::where('status', 'draft')->firstOrFail();
        $this->assertFalse($draft->isAcceptingApplications());
        $closedVacancy['status'] = 'published';
        $this->from(route('job-vacancies.edit', $draft))
            ->put(route('job-vacancies.update', $draft), $closedVacancy)
            ->assertSessionHasErrors('application_deadline');
        $draft->update(['status' => 'published']);
        $this->from(route('job-applications.index'))
            ->post(route('job-applications.store'), array_merge($applicationData, [
                'job_vacancy_id' => $draft->id,
                'email' => 'expired@example.test',
            ]))
            ->assertSessionHasErrors('job_vacancy_id');

        $this->delete(route('job-vacancies.destroy', $vacancy))
            ->assertSessionHasErrors('vacancy');
        $this->delete(route('job-vacancies.destroy', $draft))
            ->assertRedirect(route('job-vacancies.index'));
        $this->assertDatabaseMissing('job_vacancies', ['id' => $draft->id]);
        $this->delete(route('job-applications.destroy', $application))
            ->assertRedirect(route('job-applications.index'));
        Storage::disk('local')->assertMissing($application->cv_storage_path);
        $this->assertDatabaseMissing('job_applications', ['id' => $application->id]);
    }

    public function test_hired_applicant_can_be_interviewed_and_linked_to_exactly_one_employee(): void
    {
        [$hrManager, $department, $designation] = $this->recruitmentSetup();
        $this->actingAs($hrManager);
        $this->post(route('job-vacancies.store'), $this->vacancyData($department, $designation));
        $vacancy = JobVacancy::firstOrFail();

        $this->post(route('job-applications.store'), [
            'job_vacancy_id' => $vacancy->id,
            'applicant_name' => 'Samira Hasan',
            'email' => 'samira@example.test',
            'phone' => '01700000000',
        ]);
        $application = JobApplication::firstOrFail();

        $interview = [
            'interview_date' => now()->addDay()->toDateString(),
            'interview_time' => '10:30',
            'interview_type' => 'online',
            'meeting_link' => '',
            'interview_location' => '',
            'notes' => 'Technical interview',
            'result' => 'pending',
        ];
        $this->from(route('job-applications.show', $application))
            ->post(route('job-applications.interviews.store', $application), $interview)
            ->assertRedirect(route('job-applications.show', $application))
            ->assertSessionHasErrors('meeting_link');
        $interview['meeting_link'] = 'https://meet.example.test/room/123';
        $this->post(route('job-applications.interviews.store', $application), $interview)->assertRedirect();
        $this->assertSame(1, JobInterview::count());

        $this->put(route('job-applications.update', $application), [
            'status' => 'screening',
            'employee_id' => '',
        ])->assertRedirect();
        $this->post(route('job-applications.employee.store', $application), [
            'first_name' => 'Samira',
            'last_name' => 'Hasan',
        ])->assertSessionHasErrors('status');
        $this->assertSame(0, Employee::count());

        $this->put(route('job-applications.update', $application), [
            'status' => 'hired',
            'employee_id' => '',
            'notes' => 'Offer accepted',
        ])->assertRedirect();

        $employeeData = [
            'first_name' => 'Samira',
            'last_name' => 'Hasan',
            'phone' => '01700000000',
            'address' => 'Dhaka',
            'joining_date' => now()->toDateString(),
            'monthly_salary' => 55000,
        ];
        $this->get(route('job-applications.show', $application))
            ->assertOk()
            ->assertSee('Create and Link Employee');
        $this->post(route('job-applications.employee.store', $application), $employeeData)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $employee = Employee::firstOrFail();
        $this->assertSame($application->id, $employee->applications()->first()?->id);
        $this->assertSame($employee->id, $application->fresh()->employee_id);
        $this->get(route('job-applications.show', $application))
            ->assertOk()
            ->assertSee('Technical interview')
            ->assertSee($employee->employee_code);
        $this->post(route('job-applications.employee.store', $application), $employeeData)
            ->assertSessionHasErrors('employee_id');
        $this->assertSame(1, Employee::count());

        $this->put(route('job-applications.update', $application), [
            'status' => 'rejected',
            'employee_id' => $employee->id,
        ])->assertSessionHasErrors('employee_id');

        $this->put(route('job-vacancies.update', $vacancy), array_merge($this->vacancyData($department, $designation), [
            'status' => 'closed',
        ]))->assertRedirect();
        $this->assertFalse($vacancy->fresh()->isAcceptingApplications());
    }

    public function test_only_hired_applications_can_be_linked_to_an_existing_employee(): void
    {
        [$hrManager, $department, $designation] = $this->recruitmentSetup();
        $this->actingAs($hrManager);
        $this->post(route('job-vacancies.store'), $this->vacancyData($department, $designation));
        $vacancy = JobVacancy::firstOrFail();
        $this->post(route('job-applications.store'), [
            'job_vacancy_id' => $vacancy->id,
            'applicant_name' => 'Nadia Rahman',
            'email' => 'nadia@example.test',
            'phone' => '01700000001',
        ]);
        $application = JobApplication::firstOrFail();
        $employee = Employee::create([
            'employee_code' => 'EMP-EXISTING-1',
            'first_name' => 'Nadia',
            'last_name' => 'Rahman',
            'phone' => '01700000001',
            'joining_date' => now()->toDateString(),
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'monthly_salary' => 40000,
            'employment_type' => 'full-time',
            'status' => 'active',
        ]);

        $this->put(route('job-applications.update', $application), [
            'status' => 'screening',
            'employee_id' => $employee->id,
        ])->assertSessionHasErrors('employee_id');
        $this->put(route('job-applications.update', $application), [
            'status' => 'hired',
            'employee_id' => $employee->id,
        ])->assertRedirect();

        $this->assertSame($employee->id, $application->fresh()->employee_id);
        $this->assertSame(1, Employee::count());
    }

    /**
     * @return array{0: User, 1: Department, 2: Designation}
     */
    private function recruitmentSetup(): array
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $department = Department::create(['name' => 'Engineering']);
        $designation = Designation::create(['department_id' => $department->id, 'name' => 'Civil Engineer']);

        return [$hrManager, $department, $designation];
    }

    private function vacancyData(Department $department, Designation $designation): array
    {
        return [
            'job_title' => 'Civil Engineer',
            'designation_id' => $designation->id,
            'department_id' => $department->id,
            'number_of_vacancies' => 2,
            'employment_type' => 'full-time',
            'job_location' => 'Dhaka',
            'salary_minimum' => 40000,
            'salary_maximum' => 70000,
            'required_experience' => '3+ years',
            'educational_requirements' => 'BSc in Civil Engineering',
            'job_description' => 'Manage construction site operations.',
            'required_skills' => 'Project coordination',
            'application_deadline' => now()->addDays(10)->toDateString(),
            'status' => 'published',
        ];
    }
}
