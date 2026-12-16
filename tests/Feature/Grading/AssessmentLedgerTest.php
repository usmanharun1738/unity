<?php

namespace Tests\Feature\Grading;

use App\Models\AssessmentLedger;
use App\Models\Course;
use App\Models\Grade;
use App\Models\User;
use App\Services\Grading\GradeCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AssessmentLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_recalculating_grade_appends_immutable_assessment_ledger_entries(): void
    {
        $student = User::factory()->create();
        $faculty = User::factory()->create();
        $course = Course::factory()->create();

        $grade = Grade::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'ca_score' => 70,
            'test_score' => 70,
            'quiz_score' => 70,
            'assignment_score' => 70,
            'project_score' => 70,
            'exam_score' => 70,
            'final_grade' => 70,
            'grade_letter' => 'B',
            'is_approved_by_admin' => true,
        ]);

        $grade->exam_score = 90;

        app(GradeCalculatorService::class)->recalculate(
            $grade,
            invalidateApproval: true,
            actorId: $faculty->id,
            reason: 'Updated final exam after script re-mark',
        );

        $ledger = AssessmentLedger::query()->where('grade_id', $grade->id)->firstOrFail();

        $this->assertSame('approval_invalidated', $ledger->action);
        $this->assertSame($faculty->id, $ledger->actor_id);
        $this->assertSame('70.00', $ledger->previous_final_grade);
        $this->assertSame('76.00', $ledger->new_final_grade);
        $this->assertSame('B', $ledger->previous_grade_letter);
        $this->assertSame('B', $ledger->new_grade_letter);
        $this->assertSame(70.0, (float) $ledger->previous_scores['exam_score']);
        $this->assertSame(90.0, (float) $ledger->new_scores['exam_score']);
        $this->assertSame('Updated final exam after script re-mark', $ledger->reason);
    }

    public function test_assessment_ledger_cannot_be_updated_or_deleted(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create();
        $grade = Grade::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'ca_score' => 80,
            'test_score' => 80,
            'quiz_score' => 80,
            'assignment_score' => 80,
            'project_score' => 80,
            'exam_score' => 80,
        ]);

        app(GradeCalculatorService::class)->recalculate($grade);

        $ledger = AssessmentLedger::query()->where('grade_id', $grade->id)->firstOrFail();

        try {
            $ledger->update(['reason' => 'Tampered reason']);
            $this->fail('Expected LogicException when updating an AssessmentLedger.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->expectException(LogicException::class);
        $ledger->delete();
    }
}
