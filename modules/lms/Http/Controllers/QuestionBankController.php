<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Assessments\CompareQuestionVersionsRequest;
use Modules\LMS\Http\Requests\Assessments\CreateQuestionBankQuestionRequest;
use Modules\LMS\Http\Requests\Assessments\EditQuestionBankQuestionRequest;
use Modules\LMS\Http\Requests\Assessments\ImportQuestionBankRequest;
use Modules\LMS\Http\Requests\Assessments\IndexQuestionBankRequest;
use Modules\LMS\Http\Requests\Assessments\PublishQuestionBankQuestionRequest;
use Modules\LMS\Http\Requests\Assessments\ShowQuestionBankQuestionRequest;
use Modules\LMS\Http\Requests\Assessments\StoreQuestionBankQuestionRequest;
use Modules\LMS\Http\Requests\Assessments\StoreQuestionTaxonomyRequest;
use Modules\LMS\Http\Requests\Assessments\UpdateQuestionBankQuestionRequest;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Services\Assessment\QuestionBankMutationService;
use Modules\LMS\Services\Assessment\QuestionBankPageService;

class QuestionBankController extends Controller
{
    public function index(IndexQuestionBankRequest $request, QuestionBankPageService $questions): Response
    {
        return Inertia::render('lms/question-bank/index', $questions->indexPage(
            actor: $this->user($request->user()),
            filters: $request->filters(),
        ));
    }

    public function create(CreateQuestionBankQuestionRequest $request, QuestionBankPageService $questions): Response
    {
        return Inertia::render('lms/question-bank/create', $questions->createPage(
            actor: $this->user($request->user()),
        ));
    }

    public function importForm(CreateQuestionBankQuestionRequest $request, QuestionBankPageService $questions): Response
    {
        return Inertia::render('lms/question-bank/import', $questions->importPage(
            actor: $this->user($request->user()),
        ));
    }

    public function storeImport(
        ImportQuestionBankRequest $request,
        QuestionBankMutationService $questions,
    ): RedirectResponse {
        $result = $questions->import($this->user($request->user()), $request->file('file'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Imported {$result['created']} questions.",
        ]);

        return to_route('lms.question-bank.index');
    }

    public function taxonomy(IndexQuestionBankRequest $request, QuestionBankPageService $questions): Response
    {
        return Inertia::render('lms/question-bank/taxonomy', $questions->taxonomyPage(
            actor: $this->user($request->user()),
        ));
    }

    public function storeTaxonomy(
        StoreQuestionTaxonomyRequest $request,
        QuestionBankMutationService $questions,
    ): RedirectResponse {
        /** @var array{type: string, name: string, code?: string|null, description?: string|null, display_order?: int|null, subject_id?: string|null} $attributes */
        $attributes = $request->validated();
        $questions->createTaxonomy($attributes);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Question taxonomy was created.',
        ]);

        return to_route('lms.question-bank.taxonomy');
    }

    public function store(
        StoreQuestionBankQuestionRequest $request,
        QuestionBankMutationService $questions,
    ): RedirectResponse {
        $question = $questions->create($this->user($request->user()), $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Question was created.',
        ]);

        return to_route('lms.question-bank.show', $question);
    }

    public function show(
        ShowQuestionBankQuestionRequest $request,
        QuestionBankQuestion $question,
        QuestionBankPageService $questions,
    ): Response {
        return Inertia::render('lms/question-bank/show', $questions->showPage(
            actor: $this->user($request->user()),
            question: $question,
        ));
    }

    public function compare(
        CompareQuestionVersionsRequest $request,
        QuestionBankQuestion $question,
        QuestionBankPageService $questions,
    ): Response {
        return Inertia::render('lms/question-bank/compare', $questions->comparePage(
            actor: $this->user($request->user()),
            question: $question,
            filters: $request->validated(),
        ));
    }

    public function edit(
        EditQuestionBankQuestionRequest $request,
        QuestionBankQuestion $question,
        QuestionBankPageService $questions,
    ): Response {
        return Inertia::render('lms/question-bank/edit', $questions->editPage(
            actor: $this->user($request->user()),
            question: $question,
        ));
    }

    public function update(
        UpdateQuestionBankQuestionRequest $request,
        QuestionBankQuestion $question,
        QuestionBankMutationService $questions,
    ): RedirectResponse {
        $question = $questions->update($question, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Question was updated.',
        ]);

        return to_route('lms.question-bank.show', $question);
    }

    public function publish(
        PublishQuestionBankQuestionRequest $request,
        QuestionBankQuestion $question,
        QuestionBankMutationService $questions,
    ): RedirectResponse {
        $version = $questions->publish($question, $this->user($request->user()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Question version v{$version->version_no} was published.",
        ]);

        return to_route('lms.question-bank.show', $question);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
