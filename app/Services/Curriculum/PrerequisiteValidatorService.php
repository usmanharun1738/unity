<?php

namespace App\Services\Curriculum;

use App\Models\Course;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrerequisiteValidatorService
{
    /**
     * Numeric rank mapping for institutional letter grades.
     *
     * @var array<string, int>
     */
    private const array GRADE_RANKS = [
        'A' => 5,
        'B' => 4,
        'C' => 3,
        'D' => 2,
        'F' => 1,
    ];

    /**
     * Validate that a student satisfies all subject prerequisites for a course.
     *
     * @throws ValidationException
     */
    public function validateEnrollmentEligibility(User $student, Course $course): bool
    {
        $missing = $this->missingPrerequisites($student, $course);

        if ($missing->isNotEmpty()) {
            $codes = $missing->map(fn (Subject $subject): string => "{$subject->code} ({$subject->title})")->join(', ');

            throw ValidationException::withMessages([
                'enrollment' => __('Missing required prerequisite(s): :subjects.', ['subjects' => $codes]),
            ]);
        }

        return true;
    }

    /**
     * Return any prerequisite subjects that the student has not yet passed at the required grade.
     *
     * @return Collection<int, Subject>
     */
    public function missingPrerequisites(User $student, Course $course): Collection
    {
        $subject = $course->subject;

        if (! $subject) {
            return collect();
        }

        $prerequisites = $subject->prerequisites()->get();

        if ($prerequisites->isEmpty()) {
            return collect();
        }

        $prerequisiteIds = $prerequisites->pluck('id');

        $bestGradesBySubject = Grade::query()
            ->where('user_id', $student->id)
            ->whereNotNull('grade_letter')
            ->whereHas('course', fn ($query) => $query->whereIn('subject_id', $prerequisiteIds))
            ->with('course:id,subject_id')
            ->get()
            ->groupBy(fn (Grade $grade): int => (int) $grade->course?->subject_id)
            ->map(function (Collection $grades): int {
                return $grades->max(
                    fn (Grade $grade): int => self::GRADE_RANKS[strtoupper((string) $grade->grade_letter)] ?? 0
                ) ?? 0;
            });

        return $prerequisites->filter(function (Subject $prerequisite) use ($bestGradesBySubject): bool {
            $requiredLetter = strtoupper((string) ($prerequisite->pivot?->minimum_grade_letter ?? 'C'));
            $requiredRank = self::GRADE_RANKS[$requiredLetter] ?? self::GRADE_RANKS['C'];
            $studentBestRank = (int) ($bestGradesBySubject->get($prerequisite->id) ?? 0);

            return $studentBestRank < $requiredRank;
        })->values();
    }

    /**
     * Attach a prerequisite to a subject after verifying the DAG remains acyclic.
     *
     * @throws ValidationException
     */
    public function attachPrerequisite(Subject $subject, Subject $prerequisite, string $minimumGradeLetter = 'C'): void
    {
        $normalizedLetter = strtoupper(trim($minimumGradeLetter));

        if (! array_key_exists($normalizedLetter, self::GRADE_RANKS)) {
            throw ValidationException::withMessages([
                'minimum_grade_letter' => __('Minimum grade letter must be one of A, B, C, D, or F.'),
            ]);
        }

        if ($subject->id === $prerequisite->id || $this->wouldCreateCycle($subject, $prerequisite)) {
            throw ValidationException::withMessages([
                'prerequisite_subject_id' => __('Adding this prerequisite would create a circular dependency.'),
            ]);
        }

        $subject->prerequisites()->syncWithoutDetaching([
            $prerequisite->id => ['minimum_grade_letter' => $normalizedLetter],
        ]);
    }

    /**
     * Determine whether adding `prerequisite` to `subject` would introduce a cycle in the DAG.
     */
    public function wouldCreateCycle(Subject $subject, Subject $prerequisite): bool
    {
        if ($subject->id === $prerequisite->id) {
            return true;
        }

        // Walk prerequisites starting from $prerequisite; if we reach $subject->id, adding the edge creates a cycle.
        $visited = [];
        $queue = [$prerequisite->id];

        while ($queue !== []) {
            $currentId = array_shift($queue);

            if ($currentId === $subject->id) {
                return true;
            }

            if (isset($visited[$currentId])) {
                continue;
            }

            $visited[$currentId] = true;

            $nextIds = DB::table('prerequisites')
                ->where('subject_id', $currentId)
                ->pluck('prerequisite_subject_id');

            foreach ($nextIds as $nextId) {
                if (! isset($visited[(int) $nextId])) {
                    $queue[] = (int) $nextId;
                }
            }
        }

        return false;
    }
}
