<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\StudentNoteRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\Note;
use Modules\LMS\Services\Student\StudentLearningService;

class StudentNoteController extends Controller
{
    public function store(StudentNoteRequest $request, Classroom $classroom, Lesson $lesson, StudentLearningService $learning): RedirectResponse
    {
        $learning->createNote($this->user(), $classroom, $lesson, $request->validated());

        return to_route('lms.student.classes.lessons.show', [$classroom, $lesson]);
    }

    public function update(StudentNoteRequest $request, Note $note, StudentLearningService $learning): RedirectResponse
    {
        $learning->updateNote($this->user(), $note, $request->validated());

        return back();
    }

    public function destroy(Note $note, StudentLearningService $learning): RedirectResponse
    {
        $learning->deleteNote($this->user(), $note);

        return back();
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
