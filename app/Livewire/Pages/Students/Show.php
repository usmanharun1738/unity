<?php

namespace App\Livewire\Pages\Students;

use App\Models\Grade;
use App\Models\User;
use App\Services\Grading\GradeCalculatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Student Profile')]
class Show extends Component
{
    use AuthorizesRequests;

    public User $user;

    public string $activeTab = 'grades';

    public bool $show_assessment_form = false;

    public ?int $selected_course_id = null;

    public ?string $ca_score = null;

    public ?string $test_score = null;

    public ?string $assignment_score = null;

    public ?string $quiz_score = null;

    public ?string $project_score = null;

    public ?string $exam_score = null;

    public ?string $assessment_message = null;

    public ?string $approval_message = null;

    public function mount(User $user): void
    {
        $this->user = $user;

        $this->authorize('viewAcademicRecords', $this->user);
        abort_unless(auth()->user()->can('students.view-profile'), 403);
    }

    #[Computed]
    public function studentProfile()
    {
        return $this->user->studentProfile;
    }

    #[Computed]
    public function enrolledCourses()
    {
        return $this->user
            ->enrollments()
            ->with(['course.department', 'course.facultyProfile.user'])
            ->whereIn('status', ['active', 'enrolled'])
            ->get()
            ->pluck('course')
            ->filter()
            ->sortBy('title')
            ->values();
    }

    #[Computed]
    public function studentGrades()
    {
        return Grade::where('user_id', $this->user->id)
            ->with('course.department')
            ->get()
            ->groupBy('course_id');
    }

    /**
     * @return array{gpa: string, average: string, approvedCount: int, pendingCount: int, totalCredits: int, gradedCount: int}
     */
    #[Computed]
    public function gradeStats(): array
    {
        $grades = $this->studentGrades->map->first()->filter();
        $gradedCount = $grades->count();
        $approvedCount = $grades->where('is_approved_by_admin', true)->count();
        $pendingCount = $gradedCount - $approvedCount;

        $average = $gradedCount > 0 ? round((float) $grades->avg('final_grade'), 2) : 0.0;

        $gpaPoints = $grades->map(function (Grade $grade): float {
            return match (strtoupper((string) $grade->grade_letter)) {
                'A' => 4.0,
                'B' => 3.0,
                'C' => 2.0,
                'D' => 1.0,
                default => 0.0,
            };
        });
        $gpa = $gradedCount > 0 ? round((float) $gpaPoints->avg(), 2) : 0.0;

        $totalCredits = (int) $this->enrolledCourses->sum(fn ($course): int => (int) ($course->credits ?? 3));

        return [
            'gpa' => number_format($gpa, 2),
            'average' => number_format($average, 2),
            'approvedCount' => $approvedCount,
            'pendingCount' => $pendingCount,
            'totalCredits' => $totalCredits,
            'gradedCount' => $gradedCount,
        ];
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['overview', 'grades', 'attendance'], true)) {
            $this->activeTab = $tab;
        }
    }

    #[Computed]
    public function attendanceRecords()
    {
        return $this->user
            ->attendanceRecords()
            ->with('course')
            ->latest('attendance_date')
            ->get()
            ->groupBy('course_id');
    }

    public function openAssessmentForm(?int $courseId = null): void
    {
        abort_unless(
            auth()->user()->can('students.manage-assessments') && auth()->user()->can('grades.manage'),
            403,
        );

        $this->selected_course_id = $courseId;
        $this->show_assessment_form = true;
        $this->resetAssessmentForm();
    }

    public function closeAssessmentForm(): void
    {
        $this->show_assessment_form = false;
        $this->resetAssessmentForm();
    }

    public function resetAssessmentForm(): void
    {
        $this->ca_score = null;
        $this->test_score = null;
        $this->assignment_score = null;
        $this->quiz_score = null;
        $this->project_score = null;
        $this->exam_score = null;
        $this->assessment_message = null;
    }

    #[Computed]
    public function canApproveGrades(): bool
    {
        return auth()->user()->can('grades.approve');
    }

    public function saveAssessmentScores(): void
    {
        abort_unless(
            auth()->user()->can('students.manage-assessments') && auth()->user()->can('grades.manage'),
            403,
        );

        $enrolledCourseIds = $this->enrolledCourses->pluck('id')->all();

        $validated = $this->validate([
            'selected_course_id' => ['required', 'integer', Rule::in($enrolledCourseIds)],
            'ca_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'test_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'assignment_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'quiz_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'project_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'exam_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $this->authorize('manageCourseAssessments', [$this->user, (int) $validated['selected_course_id']]);

        $grade = Grade::firstOrCreate(
            [
                'user_id' => $this->user->id,
                'course_id' => $validated['selected_course_id'],
            ]
        );

        $this->authorize('update', $grade);

        // Update individual scores
        if ($this->ca_score !== null) {
            $grade->ca_score = (float) $this->ca_score;
        }
        if ($this->test_score !== null) {
            $grade->test_score = (float) $this->test_score;
        }
        if ($this->assignment_score !== null) {
            $grade->assignment_score = (float) $this->assignment_score;
        }
        if ($this->quiz_score !== null) {
            $grade->quiz_score = (float) $this->quiz_score;
        }
        if ($this->project_score !== null) {
            $grade->project_score = (float) $this->project_score;
        }
        if ($this->exam_score !== null) {
            $grade->exam_score = (float) $this->exam_score;
        }

        $scoresChanged = $grade->isDirty(['ca_score', 'test_score', 'assignment_score', 'quiz_score', 'project_score', 'exam_score']);

        app(GradeCalculatorService::class)->recalculate($grade, $scoresChanged);

        $this->closeAssessmentForm();
        $this->assessment_message = 'Assessment scores saved successfully!';

        // Refresh data
        $this->dispatch('refresh');
    }

    public function approveGrade(int $gradeId): void
    {
        abort_unless(auth()->user()->can('grades.approve'), 403);

        $grade = Grade::query()
            ->where('id', $gradeId)
            ->where('user_id', $this->user->id)
            ->firstOrFail();

        $this->authorize('approve', $grade);

        $grade->is_approved_by_admin = true;
        $grade->approved_by = auth()->id();
        $grade->approved_at = now();
        $grade->save();

        $this->approval_message = 'Grade approved successfully.';
        $this->dispatch('refresh');
    }

    public function revokeGradeApproval(int $gradeId): void
    {
        abort_unless(auth()->user()->can('grades.approve'), 403);

        $grade = Grade::query()
            ->where('id', $gradeId)
            ->where('user_id', $this->user->id)
            ->firstOrFail();

        $this->authorize('approve', $grade);

        $grade->is_approved_by_admin = false;
        $grade->approved_by = null;
        $grade->approved_at = null;
        $grade->save();

        $this->approval_message = 'Grade approval was reset.';
        $this->dispatch('refresh');
    }

    public function render()
    {
        return view('pages.students.show');
    }
}
