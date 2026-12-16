<?php

namespace Tests\Feature\Curriculum;

use App\Actions\Courses\EnrollStudentInCourse;
use App\Enums\RoleName;
use App\Models\Course;
use App\Models\Department;
use App\Models\Grade;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\Curriculum\PrerequisiteValidatorService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PrerequisiteValidatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_student_cannot_enroll_when_prerequisite_subject_is_not_passed(): void
    {
        $department = Department::factory()->create();
        $cs101 = Subject::factory()->create(['department_id' => $department->id, 'code' => 'CS101']);
        $cs201 = Subject::factory()->create(['department_id' => $department->id, 'code' => 'CS201']);

        app(PrerequisiteValidatorService::class)->attachPrerequisite($cs201, $cs101, 'C');

        $advancedCourse = Course::factory()->create([
            'department_id' => $department->id,
            'subject_id' => $cs201->id,
            'code' => 'CS201',
            'enrollment_key' => 'CS201-KEY',
            'is_active' => true,
        ]);

        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        StudentProfile::factory()->create(['user_id' => $student->id]);

        $this->expectException(ValidationException::class);

        app(EnrollStudentInCourse::class)->handle($student, $advancedCourse, 'CS201-KEY');
    }

    public function test_student_cannot_enroll_when_prerequisite_grade_is_below_minimum(): void
    {
        $department = Department::factory()->create();
        $cs101 = Subject::factory()->create(['department_id' => $department->id, 'code' => 'CS101']);
        $cs201 = Subject::factory()->create(['department_id' => $department->id, 'code' => 'CS201']);

        app(PrerequisiteValidatorService::class)->attachPrerequisite($cs201, $cs101, 'C');

        $introCourse = Course::factory()->create([
            'department_id' => $department->id,
            'subject_id' => $cs101->id,
            'code' => 'CS101',
        ]);

        $advancedCourse = Course::factory()->create([
            'department_id' => $department->id,
            'subject_id' => $cs201->id,
            'code' => 'CS201',
            'enrollment_key' => 'CS201-KEY',
            'is_active' => true,
        ]);

        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        StudentProfile::factory()->create(['user_id' => $student->id]);

        // Grade D is below required C
        Grade::factory()->create([
            'user_id' => $student->id,
            'course_id' => $introCourse->id,
            'final_grade' => 55.00,
            'grade_letter' => 'D',
        ]);

        $this->expectException(ValidationException::class);

        app(EnrollStudentInCourse::class)->handle($student, $advancedCourse, 'CS201-KEY');
    }

    public function test_student_can_enroll_after_passing_all_prerequisite_subjects(): void
    {
        $department = Department::factory()->create();
        $cs101 = Subject::factory()->create(['department_id' => $department->id, 'code' => 'CS101']);
        $cs201 = Subject::factory()->create(['department_id' => $department->id, 'code' => 'CS201']);

        app(PrerequisiteValidatorService::class)->attachPrerequisite($cs201, $cs101, 'C');

        $introCourse = Course::factory()->create([
            'department_id' => $department->id,
            'subject_id' => $cs101->id,
            'code' => 'CS101',
        ]);

        $advancedCourse = Course::factory()->create([
            'department_id' => $department->id,
            'subject_id' => $cs201->id,
            'code' => 'CS201',
            'enrollment_key' => 'CS201-KEY',
            'is_active' => true,
        ]);

        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        StudentProfile::factory()->create(['user_id' => $student->id]);

        Grade::factory()->create([
            'user_id' => $student->id,
            'course_id' => $introCourse->id,
            'final_grade' => 76.00,
            'grade_letter' => 'B',
        ]);

        $enrollment = app(EnrollStudentInCourse::class)->handle($student, $advancedCourse, 'CS201-KEY');

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'user_id' => $student->id,
            'course_id' => $advancedCourse->id,
        ]);
    }

    public function test_prerequisite_validator_prevents_circular_dependencies(): void
    {
        $department = Department::factory()->create();
        $a = Subject::factory()->create(['department_id' => $department->id, 'code' => 'SUBA']);
        $b = Subject::factory()->create(['department_id' => $department->id, 'code' => 'SUBB']);
        $c = Subject::factory()->create(['department_id' => $department->id, 'code' => 'SUBC']);

        $validator = app(PrerequisiteValidatorService::class);
        $validator->attachPrerequisite($b, $a);
        $validator->attachPrerequisite($c, $b);

        $this->assertTrue($validator->wouldCreateCycle($a, $c));
        $this->assertTrue($validator->wouldCreateCycle($a, $a));

        $this->expectException(ValidationException::class);
        $validator->attachPrerequisite($a, $c);
    }
}
