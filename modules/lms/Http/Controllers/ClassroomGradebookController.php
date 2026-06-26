<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\ClassroomGradebook\IndexClassroomGradebookRequest;
use Modules\LMS\Http\Requests\ClassroomGradebook\RequestSubmissionRevisionRequest;
use Modules\LMS\Http\Requests\ClassroomGradebook\ReturnAssignmentGradeRequest;
use Modules\LMS\Http\Requests\ClassroomGradebook\ReturnSubmissionReviewRequest;
use Modules\LMS\Http\Requests\ClassroomGradebook\ShowQuizGradeReviewRequest;
use Modules\LMS\Http\Requests\ClassroomGradebook\ShowSubmissionReviewRequest;
use Modules\LMS\Http\Requests\ClassroomGradebook\UpdateAssignmentGradeRequest;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\Submission;
use Modules\LMS\Services\Classroom\ClassroomGradebookService;

class ClassroomGradebookController extends Controller
{
    public function index(IndexClassroomGradebookRequest $request, Classroom $classroom, ClassroomGradebookService $gradebook): Response
    {
        return Inertia::render('lms/classrooms/gradebook', $gradebook->page($classroom, $request->validated()));
    }

    public function quizReview(ShowQuizGradeReviewRequest $request, Classroom $classroom, AssignmentGrade $grade, ClassroomGradebookService $gradebook): Response
    {
        return Inertia::render('lms/classrooms/quiz-review', $gradebook->quizReviewPage($classroom, $grade));
    }

    public function submissionReview(ShowSubmissionReviewRequest $request, Classroom $classroom, Submission $submission, ClassroomGradebookService $gradebook): Response
    {
        return Inertia::render('lms/classrooms/submission-review', $gradebook->submissionReviewPage($classroom, $submission));
    }

    public function update(UpdateAssignmentGradeRequest $request, Classroom $classroom, AssignmentGrade $grade, ClassroomGradebookService $gradebook): RedirectResponse
    {
        $gradebook->update($grade, $this->user($request->user()), $request->validated());

        return to_route('lms.classrooms.gradebook.index', $classroom);
    }

    public function return(ReturnAssignmentGradeRequest $request, Classroom $classroom, AssignmentGrade $grade, ClassroomGradebookService $gradebook): RedirectResponse
    {
        $gradebook->returnFeedback($grade, $this->user($request->user()));

        return to_route('lms.classrooms.gradebook.index', $classroom);
    }

    public function returnReview(ReturnSubmissionReviewRequest $request, Classroom $classroom, AssignmentGrade $grade, ClassroomGradebookService $gradebook): RedirectResponse
    {
        $gradebook->returnReview($grade, $this->user($request->user()), $request->validated());

        return to_route('lms.classrooms.gradebook.submissions.show', [$classroom, $grade->submission_id]);
    }

    public function requestRevision(RequestSubmissionRevisionRequest $request, Classroom $classroom, AssignmentGrade $grade, ClassroomGradebookService $gradebook): RedirectResponse
    {
        $gradebook->requestRevision($grade, $this->user($request->user()), $request->validated());

        return to_route('lms.classrooms.gradebook.submissions.show', [$classroom, $grade->submission_id]);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
