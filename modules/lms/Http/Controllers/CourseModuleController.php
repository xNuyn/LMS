<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\LMS\Http\Requests\Courses\ReorderCourseModulesRequest;
use Modules\LMS\Http\Requests\Courses\StoreCourseModuleRequest;
use Modules\LMS\Http\Requests\Courses\UpdateCourseModuleRequest;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Services\Content\CourseAuthoringService;

class CourseModuleController extends Controller
{
    public function store(
        StoreCourseModuleRequest $request,
        Course $course,
        CourseAuthoringService $authoring,
    ): RedirectResponse {
        $module = $authoring->createModule($course, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Module {$module->title} was created.",
        ]);

        return to_route('lms.courses.show', $course);
    }

    public function update(
        UpdateCourseModuleRequest $request,
        Course $course,
        CourseModule $module,
        CourseAuthoringService $authoring,
    ): RedirectResponse {
        $module = $authoring->updateModule($course, $module, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Module {$module->title} was updated.",
        ]);

        return to_route('lms.courses.show', $course);
    }

    public function reorder(
        ReorderCourseModulesRequest $request,
        Course $course,
        CourseAuthoringService $authoring,
    ): RedirectResponse {
        $authoring->reorderModules($course, $request->validated('modules'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Course modules were reordered.',
        ]);

        return to_route('lms.courses.show', $course);
    }
}
