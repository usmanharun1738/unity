<?php

namespace Tests\Feature\Pedagogical;

use App\Enums\RoleName;
use App\Livewire\Components\NotificationDrawer;
use App\Livewire\Pages\Calendar\Index as AcademicCalendar;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\FacultyProfile;
use App\Models\Quiz;
use App\Models\RubricCriterion;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AssignmentGradedNotification;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SprintBlockBTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_b1_faculty_can_build_rubric_criteria_and_grade_submission_by_criterion(): void
    {
        $department = Department::factory()->create();
        $instructor = User::factory()->create();
        $instructor->assignRole(RoleName::Faculty->value);
        $facultyProfile = FacultyProfile::factory()->create([
            'user_id' => $instructor->id,
            'department_id' => $department->id,
        ]);

        $course = Course::factory()->create([
            'department_id' => $department->id,
            'faculty_profile_id' => $facultyProfile->id,
        ]);

        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        StudentProfile::factory()->create(['user_id' => $student->id]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'max_score' => 100,
        ]);

        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);

        $this->actingAs($instructor);

        $component = Livewire::test('pages::courses.home', ['course' => $course])
            ->call('openRubricBuilder', $assignment->id)
            ->set('rubric_criterion_title', 'Correctness')
            ->set('rubric_criterion_max_points', '60')
            ->call('addRubricCriterion')
            ->set('rubric_criterion_title', 'Clarity & Style')
            ->set('rubric_criterion_max_points', '40')
            ->call('addRubricCriterion');

        $criteria = RubricCriterion::query()->where('assignment_id', $assignment->id)->orderBy('id')->get();
        $this->assertCount(2, $criteria);

        $component
            ->set("submissionRubricPoints.{$submission->id}.{$criteria[0]->id}", '52')
            ->set("submissionRubricComments.{$submission->id}.{$criteria[0]->id}", 'Solid proofs')
            ->set("submissionRubricPoints.{$submission->id}.{$criteria[1]->id}", '35')
            ->set("submissionRubricComments.{$submission->id}.{$criteria[1]->id}", 'Well formatted')
            ->set("submissionFeedbacks.{$submission->id}", 'Great work overall')
            ->call('gradeAssignmentSubmission', $submission->id)
            ->assertHasNoErrors();

        $submission->refresh();
        $this->assertSame('87.00', (string) $submission->score);
        $this->assertDatabaseHas('submission_rubric_scores', [
            'assignment_submission_id' => $submission->id,
            'rubric_criterion_id' => $criteria[0]->id,
            'points_awarded' => 52.00,
        ]);
    }

    public function test_b2_submission_supports_inline_pdf_preview_and_saved_annotations(): void
    {
        Storage::fake('local');

        $department = Department::factory()->create();
        $instructor = User::factory()->create();
        $instructor->assignRole(RoleName::Faculty->value);
        $facultyProfile = FacultyProfile::factory()->create([
            'user_id' => $instructor->id,
            'department_id' => $department->id,
        ]);

        $course = Course::factory()->create([
            'department_id' => $department->id,
            'faculty_profile_id' => $facultyProfile->id,
        ]);

        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);

        $assignment = Assignment::factory()->create(['course_id' => $course->id]);
        $filePath = "assignment-submissions/{$course->id}/{$assignment->id}/paper.pdf";
        Storage::disk('local')->put($filePath, '%PDF-1.4 mock pdf content');

        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'file_path' => $filePath,
        ]);

        $response = $this->actingAs($instructor)
            ->get(route('courses.assignments.submissions.download', [
                'course' => $course->id,
                'submission' => $submission->id,
                'inline' => 1,
            ]));

        $response->assertOk();
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));

        $this->actingAs($instructor);
        Livewire::test('pages::courses.home', ['course' => $course])
            ->call('openSubmissionAnnotator', $submission->id)
            ->assertDispatched('open-pdf-annotator')
            ->call('saveSubmissionAnnotations', $submission->id, [
                [
                    'id' => 'pin_1',
                    'page' => 1,
                    'x' => 42.5,
                    'y' => 18.0,
                    'comment' => 'Check boundary condition on line 4.',
                ],
            ]);

        $submission->refresh();
        $this->assertCount(1, $submission->annotations);
        $this->assertSame('Check boundary condition on line 4.', $submission->annotations[0]['comment']);
    }

    public function test_b3_global_academic_calendar_renders_scoped_assignments_and_quizzes(): void
    {
        $department = Department::factory()->create();
        $enrolledCourse = Course::factory()->create([
            'department_id' => $department->id,
            'code' => 'MATH101',
            'is_active' => true,
        ]);
        $otherCourse = Course::factory()->create([
            'department_id' => $department->id,
            'code' => 'PHY999',
            'is_active' => true,
        ]);

        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        StudentProfile::factory()->create(['user_id' => $student->id]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $enrolledCourse->id,
            'status' => 'enrolled',
        ]);

        Assignment::factory()->create([
            'course_id' => $enrolledCourse->id,
            'title' => 'Integrals Worksheet',
            'due_date' => now()->addDays(2),
        ]);
        Assignment::factory()->create([
            'course_id' => $otherCourse->id,
            'title' => 'Hidden Physics Lab',
            'due_date' => now()->addDays(2),
        ]);
        Quiz::factory()->create([
            'course_id' => $enrolledCourse->id,
            'title' => 'Derivatives Quiz',
        ]);

        $this->actingAs($student)
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee('Integrals Worksheet')
            ->assertSee('Derivatives Quiz')
            ->assertDontSee('Hidden Physics Lab');

        Livewire::actingAs($student)
            ->test(AcademicCalendar::class)
            ->set('filterType', 'assignments')
            ->assertSee('Integrals Worksheet')
            ->assertDontSee('Derivatives Quiz');
    }

    public function test_b4_notification_drawer_displays_unread_badges_and_marks_notifications_read(): void
    {
        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);

        $course = Course::factory()->create();
        $assignment = Assignment::factory()->create(['course_id' => $course->id, 'title' => 'Lab 1']);
        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'score' => 94,
        ]);

        $student->notifyNow(new AssignmentGradedNotification($submission));

        $this->actingAs($student);

        $component = Livewire::test(NotificationDrawer::class)
            ->assertSee('1 new')
            ->assertSee('Lab 1');

        $notificationId = (string) $student->notifications()->firstOrFail()->id;

        $component->call('markAsRead', $notificationId);
        $this->assertSame(0, $student->unreadNotifications()->count());

        $student->notifyNow(new AssignmentGradedNotification($submission));
        $component->call('refreshNotifications');
        $this->assertSame(1, $student->unreadNotifications()->count());

        $component->call('markAllAsRead');
        $this->assertSame(0, $student->unreadNotifications()->count());
    }
}
