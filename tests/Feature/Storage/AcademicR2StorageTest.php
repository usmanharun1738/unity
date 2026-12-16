<?php

namespace Tests\Feature\Storage;

use App\Enums\RoleName;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseModule;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\FacultyProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Storage\AcademicStorageService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class AcademicR2StorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_course_material_uploads_and_downloads_using_configured_r2_disk(): void
    {
        Storage::fake('local');
        Storage::fake('r2');
        Config::set('filesystems.academic_disk', 'r2');

        $instructor = User::factory()->create();
        $instructor->assignRole(RoleName::Faculty->value);

        $department = Department::factory()->create();
        $facultyProfile = FacultyProfile::factory()->create([
            'user_id' => $instructor->id,
            'department_id' => $department->id,
        ]);

        $course = Course::factory()->create([
            'department_id' => $department->id,
            'faculty_profile_id' => $facultyProfile->id,
        ]);

        $module = CourseModule::factory()->create([
            'course_id' => $course->id,
            'title' => 'Week 1',
        ]);

        $file = UploadedFile::fake()->create('lecture-notes.pdf', 120, 'application/pdf');

        $this->actingAs($instructor);

        Livewire::test('pages::courses.home', ['course' => $course])
            ->set('material_title', 'Lecture 1 Notes')
            ->set('material_description', 'Introduction slides')
            ->set('material_module_id', $module->id)
            ->set('material_file', $file)
            ->call('uploadModuleMaterial')
            ->assertHasNoErrors();

        $material = CourseMaterial::query()->where('course_id', $course->id)->firstOrFail();

        Storage::disk('r2')->assertExists($material->file_path);
        Storage::disk('local')->assertMissing($material->file_path);

        $this->actingAs($instructor)
            ->get(route('courses.materials.download', [$course, $material]))
            ->assertRedirect();
    }

    public function test_assignment_submission_uploads_and_downloads_using_configured_r2_disk(): void
    {
        Storage::fake('local');
        Storage::fake('r2');
        Config::set('filesystems.academic_disk', 'r2');

        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        StudentProfile::factory()->create(['user_id' => $student->id]);

        $department = Department::factory()->create();
        $course = Course::factory()->create([
            'department_id' => $department->id,
        ]);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'due_date' => now()->addDays(3),
        ]);

        $file = UploadedFile::fake()->create('homework1.pdf', 64, 'application/pdf');

        $this->actingAs($student);

        Livewire::test('pages::courses.home', ['course' => $course])
            ->set('submission_assignment_id', $assignment->id)
            ->set('submission_file', $file)
            ->call('submitAssignment')
            ->assertHasNoErrors();

        $submission = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        Storage::disk('r2')->assertExists($submission->file_path);
        Storage::disk('local')->assertMissing($submission->file_path);

        $this->actingAs($student)
            ->get(route('courses.assignments.submissions.download', ['course' => $course->id, 'submission' => $submission->id]))
            ->assertRedirect();
    }

    public function test_academic_storage_service_redirects_to_presigned_url_when_supported(): void
    {
        Config::set('filesystems.academic_disk', 'r2');

        $mockDisk = Mockery::mock(Filesystem::class);
        $mockDisk->shouldReceive('providesTemporaryUrls')->once()->andReturn(true);
        $mockDisk->shouldReceive('temporaryUrl')
            ->once()
            ->with(
                'course-materials/1/syllabus/syllabus.pdf',
                Mockery::type(\DateTimeInterface::class),
                ['ResponseContentDisposition' => 'attachment; filename="Course_Syllabus.pdf"'],
            )
            ->andReturn('https://24f49c82fb6c9869bd859f4f7e9084e4.r2.cloudflarestorage.com/unity/signed');

        Storage::shouldReceive('disk')
            ->with('r2')
            ->once()
            ->andReturn($mockDisk);

        $response = app(AcademicStorageService::class)->downloadResponse(
            'course-materials/1/syllabus/syllabus.pdf',
            'Course_Syllabus.pdf',
        );

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(
            'https://24f49c82fb6c9869bd859f4f7e9084e4.r2.cloudflarestorage.com/unity/signed',
            $response->getTargetUrl(),
        );
    }

    public function test_migrate_to_r2_command_transfers_local_academic_files_and_cleans_up_when_requested(): void
    {
        Storage::fake('local');
        Storage::fake('r2');

        $course = Course::factory()->create();
        $materialPath = 'course-materials/'.$course->id.'/syllabus/syllabus.pdf';
        $submissionPath = 'assignment-submissions/'.$course->id.'/1/solution.pdf';

        Storage::disk('local')->put($materialPath, 'syllabus-pdf-bytes');
        Storage::disk('local')->put($submissionPath, 'submission-pdf-bytes');

        $uploader = User::factory()->create();
        CourseMaterial::factory()->create([
            'course_id' => $course->id,
            'uploaded_by' => $uploader->id,
            'file_path' => $materialPath,
            'original_name' => 'syllabus.pdf',
        ]);

        $assignment = Assignment::factory()->create(['course_id' => $course->id]);
        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $uploader->id,
            'file_path' => $submissionPath,
        ]);

        $this->artisan('storage:migrate-to-r2', ['--delete-local' => true])
            ->assertSuccessful();

        Storage::disk('r2')->assertExists($materialPath);
        Storage::disk('r2')->assertExists($submissionPath);
        $this->assertSame('syllabus-pdf-bytes', Storage::disk('r2')->get($materialPath));
        $this->assertSame('submission-pdf-bytes', Storage::disk('r2')->get($submissionPath));

        Storage::disk('local')->assertMissing($materialPath);
        Storage::disk('local')->assertMissing($submissionPath);
    }
}
