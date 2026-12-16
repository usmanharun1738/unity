<?php

namespace App\Services\Grading;

use App\Models\AssessmentLedger;
use App\Models\Grade;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GradeCalculatorService
{
    public const float WEIGHT_CA = 0.25;

    public const float WEIGHT_TEST = 0.15;

    public const float WEIGHT_QUIZ = 0.10;

    public const float WEIGHT_ASSIGNMENT = 0.10;

    public const float WEIGHT_PROJECT = 0.10;

    public const float WEIGHT_EXAM = 0.30;

    /**
     * Recalculate final grade and letter for a given Grade model,
     * persisting an immutable AssessmentLedger audit entry.
     */
    public function recalculate(
        Grade $grade,
        bool $invalidateApproval = true,
        ?int $actorId = null,
        ?string $reason = null,
    ): Grade {
        $wasRecentlyCreated = ! $grade->exists;
        $previousScores = $wasRecentlyCreated ? null : $this->extractScoreSnapshot($grade, original: true);
        $previousFinal = $wasRecentlyCreated ? null : $grade->getOriginal('final_grade');
        $previousLetter = $wasRecentlyCreated ? null : $grade->getOriginal('grade_letter');
        $wasApproved = (bool) $grade->getOriginal('is_approved_by_admin');

        $final = ((float) ($grade->ca_score ?? 0) * self::WEIGHT_CA)
            + ((float) ($grade->test_score ?? 0) * self::WEIGHT_TEST)
            + ((float) ($grade->quiz_score ?? 0) * self::WEIGHT_QUIZ)
            + ((float) ($grade->assignment_score ?? 0) * self::WEIGHT_ASSIGNMENT)
            + ((float) ($grade->project_score ?? 0) * self::WEIGHT_PROJECT)
            + ((float) ($grade->exam_score ?? 0) * self::WEIGHT_EXAM);

        $grade->final_grade = round($final, 2);
        $grade->grade_letter = $this->determineLetter($grade->final_grade);

        if ($invalidateApproval) {
            $grade->is_approved_by_admin = false;
            $grade->approved_by = null;
            $grade->approved_at = null;
        }

        return DB::transaction(function () use (
            $grade,
            $wasRecentlyCreated,
            $previousScores,
            $previousFinal,
            $previousLetter,
            $wasApproved,
            $invalidateApproval,
            $actorId,
            $reason,
        ): Grade {
            $grade->save();

            $action = match (true) {
                $wasRecentlyCreated => 'created',
                $invalidateApproval && $wasApproved => 'approval_invalidated',
                default => 'score_updated',
            };

            AssessmentLedger::query()->create([
                'grade_id' => $grade->id,
                'user_id' => $grade->user_id,
                'course_id' => $grade->course_id,
                'actor_id' => $actorId ?? Auth::id(),
                'action' => $action,
                'previous_scores' => $previousScores,
                'new_scores' => $this->extractScoreSnapshot($grade, original: false),
                'previous_final_grade' => $previousFinal,
                'new_final_grade' => $grade->final_grade,
                'previous_grade_letter' => $previousLetter,
                'new_grade_letter' => $grade->grade_letter,
                'reason' => $reason,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);

            return $grade;
        });
    }

    /**
     * Extract a normalized component score snapshot from a Grade model.
     *
     * @return array<string, float|null>
     */
    private function extractScoreSnapshot(Grade $grade, bool $original): array
    {
        $fields = [
            'ca_score',
            'test_score',
            'quiz_score',
            'assignment_score',
            'project_score',
            'exam_score',
        ];

        $snapshot = [];
        foreach ($fields as $field) {
            $value = $original ? $grade->getOriginal($field) : $grade->getAttribute($field);
            $snapshot[$field] = $value !== null ? round((float) $value, 2) : null;
        }

        return $snapshot;
    }

    /**
     * Calculate score and letter from raw array without persisting to database.
     *
     * @param  array{ca?: float|int|string|null, test?: float|int|string|null, quiz?: float|int|string|null, assignment?: float|int|string|null, project?: float|int|string|null, exam?: float|int|string|null}  $scores
     * @return array{final_grade: float, grade_letter: string}
     */
    public function calculate(array $scores): array
    {
        $final = ((float) ($scores['ca'] ?? 0) * self::WEIGHT_CA)
            + ((float) ($scores['test'] ?? 0) * self::WEIGHT_TEST)
            + ((float) ($scores['quiz'] ?? 0) * self::WEIGHT_QUIZ)
            + ((float) ($scores['assignment'] ?? 0) * self::WEIGHT_ASSIGNMENT)
            + ((float) ($scores['project'] ?? 0) * self::WEIGHT_PROJECT)
            + ((float) ($scores['exam'] ?? 0) * self::WEIGHT_EXAM);

        $rounded = round($final, 2);

        return [
            'final_grade' => $rounded,
            'grade_letter' => $this->determineLetter($rounded),
        ];
    }

    /**
     * Determine letter grade according to institutional scale.
     */
    public function determineLetter(float $score): string
    {
        return match (true) {
            $score >= 80.0 => 'A',
            $score >= 70.0 => 'B',
            $score >= 60.0 => 'C',
            $score >= 50.0 => 'D',
            default => 'F',
        };
    }
}
