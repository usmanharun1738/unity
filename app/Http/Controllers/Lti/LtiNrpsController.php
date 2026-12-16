<?php

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LtiNrpsController extends Controller
{
    private const string ROLE_INSTRUCTOR = 'http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor';

    private const string ROLE_LEARNER = 'http://purl.imsglobal.org/vocab/lis/v2/membership#Learner';

    public function memberships(Request $request, Course $course): JsonResponse
    {
        $roleFilter = $request->query('role');
        $members = collect();

        $course->loadMissing('facultyProfile.user');
        $instructor = $course->facultyProfile?->user;

        if ($instructor) {
            $members->push([
                'status' => 'Active',
                'name' => $instructor->name,
                'email' => $instructor->email,
                'user_id' => (string) $instructor->id,
                'roles' => [self::ROLE_INSTRUCTOR],
            ]);
        }

        $enrollments = Enrollment::query()
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'enrolled'])
            ->with('student:id,name,email')
            ->get();

        foreach ($enrollments as $enrollment) {
            if (! $enrollment->student) {
                continue;
            }

            $members->push([
                'status' => 'Active',
                'name' => $enrollment->student->name,
                'email' => $enrollment->student->email,
                'user_id' => (string) $enrollment->student->id,
                'roles' => [self::ROLE_LEARNER],
            ]);
        }

        if (is_string($roleFilter) && $roleFilter !== '') {
            $members = $members->filter(
                fn (array $member): bool => in_array($roleFilter, $member['roles'], true)
            )->values();
        }

        return response()
            ->json([
                'id' => route('lti.nrps.memberships', ['course' => $course->id]),
                'context' => [
                    'id' => (string) $course->id,
                    'label' => $course->code,
                    'title' => $course->title,
                ],
                'members' => $members->values()->all(),
            ])
            ->header('Content-Type', 'application/vnd.ims.lti-nrps.v2.membershipcontainer+json');
    }
}
