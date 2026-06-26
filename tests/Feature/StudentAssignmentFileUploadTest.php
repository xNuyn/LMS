<?php

// TODO: Currently, only AssignmentSourceType::Manual is allowed to pass the canSubmit() check for assignments.
// The empty submit check in StudentAssignmentService explicitly skips AssignmentSourceType::Manual.
// If a new AssignmentSourceType (e.g. Upload, Text) is added in the future that allows submissions
// and is subject to the empty submit check, a test case MUST be added here to verify that empty
// submissions are properly rejected for that source type.

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionFile;

beforeEach(function () {
    Storage::fake(config('filesystems.default', 'local'));
});

test('student can submit assignment with PDF file', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdf = UploadedFile::fake()->create('homework.pdf', 512, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'My submission content.',
            'action' => 'submit',
            'files' => [$pdf],
        ])
        ->assertRedirect(route('lms.student.assignments.show', $assignment));

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    expect($submission->body_md)->toBe('My submission content.')
        ->and($submission->status)->toBe(SubmissionStatus::Submitted);

    $submissionFile = SubmissionFile::query()
        ->where('submission_id', $submission->id)
        ->firstOrFail();

    $asset = MediaAsset::query()->findOrFail($submissionFile->media_asset_id);

    expect($asset->original_name)->toBe('homework.pdf')
        ->and($asset->mime_type)->toBe('application/pdf')
        ->and($asset->asset_type)->toBe('document')
        ->and($asset->uploaded_by)->toBe($student->id);

    Storage::disk(config('filesystems.default', 'local'))->assertExists($asset->path);
});

test('student can submit assignment with DOCX file', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $docx = UploadedFile::fake()->create(
        'essay.docx',
        1024,
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    );

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'DOCX submission.',
            'action' => 'submit',
            'files' => [$docx],
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();
    $file = SubmissionFile::query()->where('submission_id', $submission->id)->firstOrFail();
    $asset = MediaAsset::query()->findOrFail($file->media_asset_id);

    expect($asset->original_name)->toBe('essay.docx')
        ->and($asset->asset_type)->toBe('document');
});

test('student can submit assignment with multiple files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $files = [
        UploadedFile::fake()->create('part1.pdf', 256, 'application/pdf'),
        UploadedFile::fake()->create('part2.pdf', 512, 'application/pdf'),
        UploadedFile::fake()->create(
            'report.docx',
            100,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ),
    ];

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Multi-file submission.',
            'action' => 'submit',
            'files' => $files,
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();
    $submissionFiles = SubmissionFile::query()->where('submission_id', $submission->id)->get();

    expect($submissionFiles)->toHaveCount(3);
});

test('student cannot submit disallowed file types', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $php = UploadedFile::fake()->create('malicious.php', 64, 'application/x-httpd-php');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Hack attempt.',
            'action' => 'submit',
            'files' => [$php],
        ])
        ->assertSessionHasErrors('files.0');
});

test('student cannot submit files exceeding 10MB', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $large = UploadedFile::fake()->create('huge.pdf', 11_000, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Big file.',
            'action' => 'submit',
            'files' => [$large],
        ])
        ->assertSessionHasErrors('files.0');
});

test('student cannot submit more than 10 files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $files = [];
    for ($i = 0; $i < 11; $i++) {
        $files[] = UploadedFile::fake()->create("file{$i}.pdf", 64, 'application/pdf');
    }

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Too many files.',
            'action' => 'submit',
            'files' => $files,
        ])
        ->assertSessionHasErrors('files');
});

test('student can save draft with files then submit retaining files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdf = UploadedFile::fake()->create('draft.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.draft', $assignment), [
            'body_md' => 'Draft content.',
            'action' => 'save_draft',
            'files' => [$pdf],
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    expect($submission->status)->toBe(SubmissionStatus::Draft);

    $existingFileId = SubmissionFile::query()
        ->where('submission_id', $submission->id)
        ->firstOrFail()
        ->media_asset_id;

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Final content.',
            'action' => 'submit',
            'existing_file_ids' => [$existingFileId],
        ])
        ->assertRedirect();

    $submission->refresh();

    expect($submission->status)->toBe(SubmissionStatus::Submitted);

    $remainingFiles = SubmissionFile::query()->where('submission_id', $submission->id)->get();

    expect($remainingFiles)->toHaveCount(1)
        ->and($remainingFiles->first()->media_asset_id)->toBe($existingFileId);
});

test('student can submit without any files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Text only submission.',
            'action' => 'submit',
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    expect($submission->body_md)->toBe('Text only submission.')
        ->and($submission->status)->toBe(SubmissionStatus::Submitted);

    $fileCount = SubmissionFile::query()->where('submission_id', $submission->id)->count();

    expect($fileCount)->toBe(0);
});

test('assignment show page returns existing files in submission', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdf = UploadedFile::fake()->create('report.pdf', 512, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.draft', $assignment), [
            'body_md' => 'Draft with file.',
            'action' => 'save_draft',
            'files' => [$pdf],
        ])
        ->assertRedirect();

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('submission.files', 1)
            ->where('submission.files.0.name', 'report.pdf')
            ->where('submission.files.0.downloadUrl', fn (string $url): bool => str_contains($url, '/lms/media/'))
            ->missing('submission.files.0.path')
        );
});

test('student cannot attach arbitrary media asset id through file_ids', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $otherUser = User::factory()->create(['company_id' => $classroom->company_id]);
    $otherAsset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'uploaded_by' => $otherUser->id,
    ]);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Manual file id attach attempt.',
            'action' => 'submit',
            'file_ids' => [$otherAsset->id],
        ])
        ->assertSessionHasErrors('file_ids');

    expect(SubmissionFile::query()->where('media_asset_id', $otherAsset->id)->exists())->toBeFalse();
});

test('student cannot retain another learners existing submission file', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $otherStudent = User::factory()->create(['company_id' => null]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'company_id' => $classroom->company_id,
        'user_id' => $otherStudent->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $otherSubmission = Submission::factory()->forAssignment($assignment, $otherStudent)->create();
    $otherAsset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'uploaded_by' => $otherStudent->id,
    ]);
    SubmissionFile::factory()->create([
        'company_id' => $classroom->company_id,
        'submission_id' => $otherSubmission->id,
        'media_asset_id' => $otherAsset->id,
    ]);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => '',
            'action' => 'submit',
            'existing_file_ids' => [$otherAsset->id],
        ])
        ->assertSessionHasErrors('body_md');

    expect(SubmissionFile::query()
        ->where('media_asset_id', $otherAsset->id)
        ->count())->toBe(1)
        ->and(Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('learner_id', $student->id)
            ->exists())->toBeFalse();
});

test('student can download own submission file but another learner cannot', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);
    $otherStudent = User::factory()->create(['company_id' => null]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'company_id' => $classroom->company_id,
        'user_id' => $otherStudent->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $disk = config('filesystems.default', 'local');
    $path = 'lms/submissions/'.Str::uuid().'/report.pdf';
    Storage::disk($disk)->put($path, 'PDF contents');
    $submission = Submission::factory()->forAssignment($assignment, $student)->create();
    $asset = MediaAsset::factory()->create([
        'company_id' => $classroom->company_id,
        'disk' => $disk,
        'path' => $path,
        'original_name' => 'report.pdf',
        'mime_type' => 'application/pdf',
        'uploaded_by' => $student->id,
    ]);
    SubmissionFile::factory()->create([
        'company_id' => $classroom->company_id,
        'submission_id' => $submission->id,
        'media_asset_id' => $asset->id,
    ]);

    $this->actingAs($student)
        ->get(route('lms.media.download', $asset))
        ->assertSuccessful()
        ->assertDownload('report.pdf');

    $this->actingAs($otherStudent)
        ->get(route('lms.media.download', $asset))
        ->assertForbidden();
});

test('invalid existing ID with valid new file succeeds and ignores invalid ID', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdf = UploadedFile::fake()->create('homework.pdf', 512, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => '',
            'action' => 'submit',
            'files' => [$pdf],
            'existing_file_ids' => ['00000000-0000-0000-0000-000000000000'],
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $submissionFiles = SubmissionFile::query()->where('submission_id', $submission->id)->get();

    expect($submissionFiles)->toHaveCount(1);

    $asset = MediaAsset::query()->findOrFail($submissionFiles->first()->media_asset_id);
    expect($asset->original_name)->toBe('homework.pdf');
});

test('valid existing ID and new file both retained', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdf1 = UploadedFile::fake()->create('draft.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.draft', $assignment), [
            'body_md' => '',
            'action' => 'save_draft',
            'files' => [$pdf1],
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $existingFileId = SubmissionFile::query()
        ->where('submission_id', $submission->id)
        ->firstOrFail()
        ->media_asset_id;

    $pdf2 = UploadedFile::fake()->create('final.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => '',
            'action' => 'submit',
            'files' => [$pdf2],
            'existing_file_ids' => [$existingFileId],
        ])
        ->assertRedirect();

    $remainingFiles = SubmissionFile::query()->where('submission_id', $submission->id)->get();

    expect($remainingFiles)->toHaveCount(2);
});

test('empty existing_file_ids removes all existing files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdf = UploadedFile::fake()->create('draft.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.draft', $assignment), [
            'body_md' => 'Text',
            'action' => 'save_draft',
            'files' => [$pdf],
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    expect(SubmissionFile::query()->where('submission_id', $submission->id)->count())->toBe(1);

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Text',
            'action' => 'submit',
            'existing_file_ids' => [],
        ])
        ->assertRedirect();

    expect(SubmissionFile::query()->where('submission_id', $submission->id)->count())->toBe(0);
});

test('missing existing_file_ids key does not remove existing files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdf1 = UploadedFile::fake()->create('draft.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.draft', $assignment), [
            'body_md' => 'Text',
            'action' => 'save_draft',
            'files' => [$pdf1],
        ])
        ->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $pdf2 = UploadedFile::fake()->create('final.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'Text',
            'action' => 'submit',
            'files' => [$pdf2],
        ])
        ->assertRedirect();

    expect(SubmissionFile::query()->where('submission_id', $submission->id)->count())->toBe(2);
});

test('resubmit removing all old files uses sync_existing_files to clear attachments', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdfA = UploadedFile::fake()->create('fileA.pdf', 256, 'application/pdf');
    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'First try',
            'action' => 'submit',
            'files' => [$pdfA],
        ])->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $submission->update(['status' => SubmissionStatus::Returned, 'returned_at' => now()]);

    // Resubmit and remove all files using sync_existing_files
    $this->actingAs($student)
        ->post(route('lms.student.assignments.resubmit', $assignment), [
            'body_md' => 'Second try',
            'action' => 'resubmit',
            'sync_existing_files' => true,
            'existing_file_ids' => [],
        ])->assertRedirect();

    $newSubmission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->where('is_current', true)
        ->firstOrFail();

    $finalFiles = SubmissionFile::query()->where('submission_id', $newSubmission->id)->get();
    expect($finalFiles)->toHaveCount(0);
});

test('resubmit keeping one old file and removing another uses sync_existing_files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdfA = UploadedFile::fake()->create('fileA.pdf', 256, 'application/pdf');
    $pdfB = UploadedFile::fake()->create('fileB.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'First try',
            'action' => 'submit',
            'files' => [$pdfA, $pdfB],
        ])->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $submission->update(['status' => SubmissionStatus::Returned, 'returned_at' => now()]);

    $files = SubmissionFile::query()->where('submission_id', $submission->id)->get();
    $keptFileId = $files->first()->media_asset_id;

    // Resubmit and only keep file A
    $this->actingAs($student)
        ->post(route('lms.student.assignments.resubmit', $assignment), [
            'body_md' => 'Second try',
            'action' => 'resubmit',
            'sync_existing_files' => true,
            'existing_file_ids' => [$keptFileId],
        ])->assertRedirect();

    $newSubmission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->where('is_current', true)
        ->firstOrFail();

    $finalFiles = SubmissionFile::query()->where('submission_id', $newSubmission->id)->get();
    expect($finalFiles)->toHaveCount(1)
        ->and($finalFiles->first()->media_asset_id)->toBe($keptFileId);
});

test('resubmit only uploading new file keeps old files without sync_existing_files', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdfA = UploadedFile::fake()->create('fileA.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'First try',
            'action' => 'submit',
            'files' => [$pdfA],
        ])->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $submission->update(['status' => SubmissionStatus::Returned, 'returned_at' => now()]);

    $pdfB = UploadedFile::fake()->create('fileB.pdf', 256, 'application/pdf');

    // Resubmit missing sync_existing_files and existing_file_ids entirely
    $this->actingAs($student)
        ->post(route('lms.student.assignments.resubmit', $assignment), [
            'body_md' => 'Second try',
            'action' => 'resubmit',
            'files' => [$pdfB],
        ])->assertRedirect();

    $newSubmission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->where('is_current', true)
        ->firstOrFail();

    $finalFiles = SubmissionFile::query()->where('submission_id', $newSubmission->id)->get();
    expect($finalFiles)->toHaveCount(2);
});

test('invalid existing ID is ignored and new file is saved', function () {
    [$student, $classroom] = createStudentRuntimeFixture();
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $pdfB = UploadedFile::fake()->create('fileB.pdf', 256, 'application/pdf');

    $this->actingAs($student)
        ->post(route('lms.student.assignments.submit', $assignment), [
            'body_md' => 'First try',
            'action' => 'submit',
            'sync_existing_files' => true,
            'existing_file_ids' => [(string) Str::uuid()],
            'files' => [$pdfB],
        ])->assertRedirect();

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    $finalFiles = SubmissionFile::query()->where('submission_id', $submission->id)->get();
    expect($finalFiles)->toHaveCount(1);

    $asset = MediaAsset::query()->findOrFail($finalFiles->first()->media_asset_id);
    expect($asset->original_name)->toBe('fileB.pdf');
});
