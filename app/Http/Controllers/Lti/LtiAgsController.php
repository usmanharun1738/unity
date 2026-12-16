<?php

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\LtiLineItem;
use App\Models\LtiTool;
use App\Services\Grading\GradeCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LtiAgsController extends Controller
{
    public function index(Course $course): JsonResponse
    {
        $items = LtiLineItem::query()
            ->where('course_id', $course->id)
            ->orderBy('id')
            ->get()
            ->map(fn (LtiLineItem $item): array => $this->formatLineItem($course, $item))
            ->values()
            ->all();

        return response()
            ->json($items)
            ->header('Content-Type', 'application/vnd.ims.lis.v2.lineitemcontainer+json');
    }

    public function store(Request $request, Course $course): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'scoreMaximum' => ['required', 'numeric', 'min:1', 'max:9999.99'],
            'resourceId' => ['nullable', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:255'],
            'assignmentId' => ['nullable', 'integer', 'exists:assignments,id'],
        ]);

        /** @var LtiTool $tool */
        $tool = $request->attributes->get('lti_tool');

        $item = LtiLineItem::query()->create([
            'course_id' => $course->id,
            'lti_tool_id' => $tool->id,
            'assignment_id' => $validated['assignmentId'] ?? null,
            'label' => $validated['label'],
            'score_maximum' => round((float) $validated['scoreMaximum'], 2),
            'resource_id' => $validated['resourceId'] ?? null,
            'tag' => $validated['tag'] ?? null,
        ]);

        return response()
            ->json($this->formatLineItem($course, $item), 201)
            ->header('Content-Type', 'application/vnd.ims.lis.v2.lineitem+json');
    }

    public function storeScore(
        Request $request,
        Course $course,
        LtiLineItem $lineItem,
        GradeCalculatorService $gradeCalculator,
    ): JsonResponse {
        abort_if($lineItem->course_id !== $course->id, 404);

        $validated = $request->validate([
            'userId' => ['required'],
            'scoreGiven' => ['required', 'numeric', 'min:0'],
            'scoreMaximum' => ['required', 'numeric', 'min:0.01'],
            'activityProgress' => ['required', 'string'],
            'gradingProgress' => ['required', 'string'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'timestamp' => ['nullable', 'date'],
        ]);

        $studentId = (int) $validated['userId'];
        $isEnrolled = Enrollment::query()
            ->where('course_id', $course->id)
            ->where('user_id', $studentId)
            ->whereIn('status', ['active', 'enrolled'])
            ->exists();

        abort_unless($isEnrolled, 404, 'Student is not enrolled in this course.');

        $normalizedPercent = min(100.0, max(0.0, round(((float) $validated['scoreGiven'] / (float) $validated['scoreMaximum']) * 100.0, 2)));

        DB::transaction(function () use ($lineItem, $course, $studentId, $normalizedPercent, $validated, $gradeCalculator): void {
            if ($lineItem->assignment_id) {
                $assignmentMax = (float) ($lineItem->assignment?->max_score ?? 100);
                $scaledScore = round(($normalizedPercent / 100.0) * $assignmentMax, 2);

                AssignmentSubmission::query()->updateOrCreate(
                    [
                        'assignment_id' => $lineItem->assignment_id,
                        'user_id' => $studentId,
                    ],
                    [
                        'file_path' => 'lti-external-submission',
                        'submission_date' => now(),
                        'score' => $scaledScore,
                        'feedback' => $validated['comment'] ?? null,
                        'graded_at' => now(),
                    ],
                );
            }

            $grade = Grade::query()->firstOrCreate([
                'user_id' => $studentId,
                'course_id' => $course->id,
            ]);

            $grade->assignment_score = $normalizedPercent;
            $gradeCalculator->recalculate(
                $grade,
                invalidateApproval: true,
                reason: "LTI AGS score sync ({$lineItem->label})",
            );
        });

        return response()->json([
            'status' => 'synced',
            'userId' => (string) $studentId,
            'normalizedScore' => $normalizedPercent,
        ]);
    }

    public function results(Course $course, LtiLineItem $lineItem): JsonResponse
    {
        abort_if($lineItem->course_id !== $course->id, 404);

        $results = Grade::query()
            ->where('course_id', $course->id)
            ->get()
            ->map(fn (Grade $grade): array => [
                'id' => route('lti.ags.results.index', ['course' => $course->id, 'lineItem' => $lineItem->id]).'/'.$grade->id,
                'scoreOf' => route('lti.ags.lineitems.index', ['course' => $course->id]).'/'.$lineItem->id,
                'userId' => (string) $grade->user_id,
                'resultScore' => round(((float) ($grade->assignment_score ?? 0) / 100.0) * (float) $lineItem->score_maximum, 2),
                'resultMaximum' => (float) $lineItem->score_maximum,
                'comment' => null,
            ])
            ->values()
            ->all();

        return response()
            ->json($results)
            ->header('Content-Type', 'application/vnd.ims.lis.v2.resultcontainer+json');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLineItem(Course $course, LtiLineItem $item): array
    {
        return [
            'id' => route('lti.ags.lineitems.index', ['course' => $course->id]).'/'.$item->id,
            'scoreMaximum' => (float) $item->score_maximum,
            'label' => $item->label,
            'resourceId' => $item->resource_id,
            'tag' => $item->tag,
        ];
    }
}
