<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Services\Storage\AcademicStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseMaterialDownloadController extends Controller
{
    public function __invoke(Course $course, CourseMaterial $material, AcademicStorageService $storage): RedirectResponse|StreamedResponse
    {
        Gate::authorize('view', $course);

        if (! auth()->user()->can('materials.download')) {
            abort(403);
        }

        abort_if($material->course_id !== $course->id, 404);
        Gate::authorize('download', $material);

        if (! $storage->exists($material->file_path)) {
            abort(404, __('Course material file not found.'));
        }

        return $storage->downloadResponse($material->file_path, $material->original_name);
    }
}
