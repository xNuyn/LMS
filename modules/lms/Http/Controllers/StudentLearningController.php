<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\LessonCompleteRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Services\Student\StudentLearningService;

class StudentLearningController extends Controller
{
    public function course(Classroom $classroom, Course $course, StudentLearningService $learning): Response|RedirectResponse
    {
        $props = $learning->course($this->user(), $classroom, $course);

        return to_route('lms.student.classes.curriculum.show', [$classroom, data_get($props, 'classroomCourse.id')]);
    }

    public function curriculumCourse(Classroom $classroom, ClassroomCourse $classroomCourse, StudentLearningService $learning): Response
    {
        return Inertia::render('lms/student/learning/course', $learning->classroomCourse($this->user(), $classroom, $classroomCourse));
    }

    public function lesson(Classroom $classroom, Lesson $lesson, StudentLearningService $learning): Response|RedirectResponse
    {
        $props = $learning->lesson($this->user(), $classroom, $lesson);

        return to_route('lms.student.classes.curriculum.lessons.show', [$classroom, data_get($props, 'classroomCourse.id'), $lesson->id]);
    }

    public function curriculumLesson(Classroom $classroom, ClassroomCourse $classroomCourse, string $lessonId, StudentLearningService $learning): Response
    {
        return Inertia::render('lms/student/learning/lesson', $learning->classroomCourseLesson($this->user(), $classroom, $classroomCourse, $lessonId));
    }

    public function complete(LessonCompleteRequest $request, Classroom $classroom, Lesson $lesson, StudentLearningService $learning): RedirectResponse
    {
        $learning->completeLesson($this->user(), $classroom, $lesson, $request->validated());

        return to_route('lms.student.classes.lessons.show', [$classroom, $lesson]);
    }

    public function completeCurriculumLesson(LessonCompleteRequest $request, Classroom $classroom, ClassroomCourse $classroomCourse, string $lessonId, StudentLearningService $learning): RedirectResponse
    {
        $learning->completeClassroomCourseLesson($this->user(), $classroom, $classroomCourse, $lessonId, $request->validated());

        return to_route('lms.student.classes.curriculum.lessons.show', [$classroom, $classroomCourse, $lessonId]);
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
