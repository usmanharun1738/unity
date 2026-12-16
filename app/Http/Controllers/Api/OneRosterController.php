<?php

namespace App\Http\Controllers\Api;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OneRosterController extends Controller
{
    public function orgs(Request $request): JsonResponse
    {
        [$limit, $offset] = $this->pagination($request);

        $orgs = Department::query()
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(fn (Department $department): array => [
                'sourcedId' => 'dept-'.$department->id,
                'status' => $department->is_active ? 'active' : 'tobedeleted',
                'dateLastModified' => $department->updated_at?->toIso8601String(),
                'name' => $department->name,
                'type' => 'department',
                'identifier' => $department->code,
            ])
            ->values()
            ->all();

        return response()->json(['orgs' => $orgs]);
    }

    public function courses(Request $request): JsonResponse
    {
        [$limit, $offset] = $this->pagination($request);

        $courses = Subject::query()
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(fn (Subject $subject): array => [
                'sourcedId' => 'subject-'.$subject->id,
                'status' => 'active',
                'dateLastModified' => $subject->updated_at?->toIso8601String(),
                'title' => $subject->title,
                'courseCode' => $subject->code,
                'org' => [
                    'href' => route('oneroster.orgs'),
                    'sourcedId' => 'dept-'.$subject->department_id,
                    'type' => 'org',
                ],
            ])
            ->values()
            ->all();

        return response()->json(['courses' => $courses]);
    }

    public function classes(Request $request): JsonResponse
    {
        [$limit, $offset] = $this->pagination($request);

        $classes = Course::query()
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(fn (Course $course): array => [
                'sourcedId' => 'class-'.$course->id,
                'status' => $course->is_active ? 'active' : 'tobedeleted',
                'dateLastModified' => $course->updated_at?->toIso8601String(),
                'title' => $course->title,
                'classCode' => $course->code.($course->section_code ? ' ('.$course->section_code.')' : ''),
                'classType' => 'scheduled',
                'course' => [
                    'href' => route('oneroster.courses'),
                    'sourcedId' => 'subject-'.($course->subject_id ?? $course->id),
                    'type' => 'course',
                ],
                'school' => [
                    'href' => route('oneroster.orgs'),
                    'sourcedId' => 'dept-'.$course->department_id,
                    'type' => 'org',
                ],
                'terms' => [
                    [
                        'sourcedId' => trim(($course->academic_year ?? '2026-2027').'-'.($course->semester ?? 'Fall')),
                        'type' => 'academicSession',
                    ],
                ],
            ])
            ->values()
            ->all();

        return response()->json(['classes' => $classes]);
    }

    public function users(Request $request): JsonResponse
    {
        [$limit, $offset] = $this->pagination($request);

        $users = User::query()
            ->with(['roles', 'studentProfile', 'facultyProfile'])
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(function (User $user): array {
                $role = match (true) {
                    $user->hasAnyRole([RoleName::Admin->value, RoleName::DepartmentStaff->value]) => 'administrator',
                    $user->hasRole(RoleName::Faculty->value) => 'teacher',
                    default => 'student',
                };

                return [
                    'sourcedId' => 'user-'.$user->id,
                    'status' => 'active',
                    'dateLastModified' => $user->updated_at?->toIso8601String(),
                    'enabledUser' => true,
                    'username' => $user->email,
                    'givenName' => str($user->name)->before(' ')->value() ?: $user->name,
                    'familyName' => str($user->name)->after(' ')->value() ?: $user->name,
                    'role' => $role,
                    'identifier' => $user->studentProfile?->student_number
                        ?? $user->facultyProfile?->employee_code
                        ?? (string) $user->id,
                    'email' => $user->email,
                ];
            })
            ->values()
            ->all();

        return response()->json(['users' => $users]);
    }

    public function enrollments(Request $request): JsonResponse
    {
        [$limit, $offset] = $this->pagination($request);

        $enrollments = Enrollment::query()
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(fn (Enrollment $enrollment): array => [
                'sourcedId' => 'enrollment-'.$enrollment->id,
                'status' => in_array($enrollment->status, ['active', 'enrolled'], true) ? 'active' : 'tobedeleted',
                'dateLastModified' => $enrollment->updated_at?->toIso8601String(),
                'role' => 'student',
                'primary' => true,
                'user' => [
                    'href' => route('oneroster.users'),
                    'sourcedId' => 'user-'.$enrollment->user_id,
                    'type' => 'user',
                ],
                'class' => [
                    'href' => route('oneroster.classes'),
                    'sourcedId' => 'class-'.$enrollment->course_id,
                    'type' => 'class',
                ],
            ])
            ->values()
            ->all();

        return response()->json(['enrollments' => $enrollments]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function pagination(Request $request): array
    {
        $limit = max(1, min(200, (int) $request->query('limit', 100)));
        $offset = max(0, (int) $request->query('offset', 0));

        return [$limit, $offset];
    }
}
