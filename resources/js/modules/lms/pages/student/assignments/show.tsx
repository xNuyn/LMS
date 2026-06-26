import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    CalendarClock,
    ClipboardCheck,
    FileQuestion,
    FileText,
    History,
    Send,
} from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import {
    LmsDeadlinePassedState,
    LmsEmptyState,
    LmsErrorState,
    LmsProcessingState,
    LmsSuccessState,
} from '@/modules/lms/components/common';
import {
    FileUploadZone,
    StudentCallout,
    StudentPageHeader,
    StudentSidePanel,
    StudentTimeline,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import {
    draft as assignmentDraft,
    resubmit as assignmentResubmit,
    submit as assignmentSubmit,
} from '@/routes/lms/student/assignments';
import { attempt as assignmentQuizAttempt } from '@/routes/lms/student/assignments/quiz';
import { result as quizAttemptResult } from '@/routes/lms/student/quiz-attempts';
import type { ExistingFile } from '@/modules/lms/components/student';
import type { BreadcrumbItem } from '@/shared/types';

type AssignmentShowProps = {
    assignment: {
        id: string;
        title: string;
        description?: string | null;
        status: string;
        submissionStatus: string;
        dueAt?: string | null;
        isClosed: boolean;
        maxScore?: number | null;
        passScore?: number | null;
        sourceType?: string | null;
        quiz?: {
            id: string;
            versionId?: string | null;
            title?: string | null;
            description?: string | null;
            quizType?: string | null;
            timeLimitMinutes?: number | null;
            attemptLimit?: number | null;
            questionCount: number;
        } | null;
    };
    submission?: {
        id: string;
        attemptNo?: number | null;
        bodyMd?: string | null;
        status: string;
        quizAttemptId?: string | null;
        submittedAt?: string | null;
        returnedAt?: string | null;
        files?: Array<{
            downloadUrl?: string;
            id: string;
            name: string;
            size: number;
        }>;
    } | null;
    history: Array<{
        id: string;
        attemptNo: number;
        status: string;
        quizAttemptId?: string | null;
        submittedAt?: string | null;
        returnedAt?: string | null;
    }>;
    can: {
        saveDraft: boolean;
        submit: boolean;
        resubmit: boolean;
        startQuiz: boolean;
    };
};

export default function AssignmentShow({
    assignment,
    can,
    history,
    submission,
}: AssignmentShowProps) {
    const { errors } = usePage().props;

    useEffect(() => {
        if (errors?.attempt) {
            toast.error(errors.attempt);
        }
    }, [errors?.attempt]);
    const { locale, t } = useTranslation();
    const [existingFiles, setExistingFiles] = useState<ExistingFile[]>(
        () => submission?.files ?? [],
    );
    const form = useForm({
        body_md: submission?.bodyMd ?? '',
        action: 'save_draft',
        files: [] as File[],
        sync_existing_files: '0',
        existing_file_ids: (submission?.files ?? []).map((f) => f.id),
    });
    const [hasClientFileErrors, setHasClientFileErrors] = useState(false);
    const canEditSubmission = can.saveDraft || can.submit || can.resubmit;

    const handleFilesChange = useCallback(
        (files: File[]) => {
            form.setData('files', files);
        },
        [form],
    );

    const handleExistingFileRemove = useCallback(
        (fileId: string) => {
            setExistingFiles((prev) => prev.filter((f) => f.id !== fileId));
            form.setData((data) => ({
                ...data,
                sync_existing_files: '1',
                existing_file_ids: data.existing_file_ids.filter(
                    (id) => id !== fileId,
                ),
            }));
        },
        [form],
    );

    const isEmptySubmission =
        !form.data.body_md?.trim() &&
        form.data.files.length === 0 &&
        form.data.existing_file_ids.length === 0;

    const normalizeErrorMessage = (message: unknown): string[] => {
        if (Array.isArray(message)) {
            return message.filter(Boolean).map(String);
        }

        return message ? [String(message)] : [];
    };

    const fileErrors = Object.entries(form.errors)
        .filter(([key]) => key === 'files' || key.startsWith('files.'))
        .flatMap(([, message]) => normalizeErrorMessage(message));

    const existingFileErrors = Object.entries(form.errors)
        .filter(
            ([key]) =>
                key === 'existing_file_ids' ||
                key.startsWith('existing_file_ids.'),
        )
        .flatMap(([, message]) => normalizeErrorMessage(message))
        .filter(Boolean);

    const send = (action: 'save_draft' | 'submit' | 'resubmit') => {
        if (hasClientFileErrors) {
            return;
        }

        if (
            (action === 'submit' || action === 'resubmit') &&
            isEmptySubmission
        ) {
            return;
        }

        const route =
            action === 'resubmit'
                ? assignmentResubmit(assignment.id)
                : action === 'submit'
                  ? assignmentSubmit(assignment.id)
                  : assignmentDraft(assignment.id);

        form.transform((data) => ({
            ...data,
            action,
        }));

        form.post(route.url, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: (page) => {
                const nextSubmission = (
                    page.props as unknown as AssignmentShowProps
                ).submission;
                const nextFiles = nextSubmission?.files ?? [];

                setExistingFiles(nextFiles);
                setHasClientFileErrors(false);
                form.setData((data) => ({
                    ...data,
                    files: [],
                    sync_existing_files: '0',
                    existing_file_ids: nextFiles.map((file) => file.id),
                }));
            },
            onFinish: () => form.transform((data) => data),
        });
    };

    return (
        <>
            <Head title={assignment.title} />
            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start xl:gap-8">
                <section className="space-y-5">
                    <StudentPageHeader
                        eyebrow={
                            assignment.sourceType
                                ? studentLabel(
                                      t,
                                      'assignment_source',
                                      assignment.sourceType,
                                  )
                                : t('detail.eyebrow')
                        }
                        title={assignment.title}
                        description={
                            assignment.description ?? t('detail.no_description')
                        }
                        badge={
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge variant="outline">
                                    {studentLabel(
                                        t,
                                        'status',
                                        assignment.status,
                                    )}
                                </Badge>
                                <Badge
                                    className={
                                        assignment.isClosed
                                            ? ''
                                            : 'bg-[var(--student-learning)] text-white'
                                    }
                                    variant={
                                        assignment.isClosed
                                            ? 'destructive'
                                            : 'default'
                                    }
                                >
                                    {assignment.isClosed
                                        ? t('submission.closed_badge')
                                        : studentLabel(
                                              t,
                                              'status',
                                              assignment.submissionStatus,
                                          )}
                                </Badge>
                            </div>
                        }
                    />

                    {assignment.isClosed ? (
                        <LmsDeadlinePassedState
                            size="compact"
                            title={t('submission.closed_title')}
                            description={t('submission.closed')}
                        />
                    ) : null}

                    {assignment.sourceType === 'quiz' && assignment.quiz ? (
                        <StudentCallout
                            icon={FileQuestion}
                            title={assignment.quiz.title ?? assignment.title}
                            description={
                                <div className="space-y-2">
                                    <p>
                                        {assignment.quiz.description ??
                                            t('quiz.description')}
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        {assignment.quiz.quizType ? (
                                            <Badge variant="outline">
                                                {studentLabel(
                                                    t,
                                                    'quiz_type',
                                                    assignment.quiz.quizType,
                                                )}
                                            </Badge>
                                        ) : null}
                                        <Badge variant="outline">
                                            {t('quiz.question_count', {
                                                count: assignment.quiz
                                                    .questionCount,
                                            })}
                                        </Badge>
                                        {assignment.quiz.timeLimitMinutes ? (
                                            <Badge variant="outline">
                                                {t('quiz.time_limit', {
                                                    minutes:
                                                        assignment.quiz
                                                            .timeLimitMinutes,
                                                })}
                                            </Badge>
                                        ) : null}
                                        {assignment.quiz.attemptLimit ? (
                                            <Badge variant="outline">
                                                {t('quiz.attempt_limit', {
                                                    count: assignment.quiz
                                                        .attemptLimit,
                                                })}
                                            </Badge>
                                        ) : null}
                                    </div>
                                </div>
                            }
                            action={
                                <div className="flex flex-wrap gap-2">
                                    {submission?.quizAttemptId ? (
                                        <Button asChild variant="secondary">
                                            <Link
                                                href={quizAttemptResult(
                                                    submission.quizAttemptId,
                                                )}
                                            >
                                                {t('actions.review_quiz')}
                                            </Link>
                                        </Button>
                                    ) : null}
                                    {can.startQuiz ? (
                                        <Button asChild>
                                            <Link
                                                href={assignmentQuizAttempt(
                                                    assignment.id,
                                                )}
                                            >
                                                {t('actions.start_quiz')}
                                            </Link>
                                        </Button>
                                    ) : (
                                        <Button disabled>
                                            {t('actions.start_quiz')}
                                        </Button>
                                    )}
                                </div>
                            }
                            tone="feedback"
                        />
                    ) : null}

                    {assignment.sourceType !== 'quiz' && !canEditSubmission ? (
                        <SubmissionPreview submission={submission} t={t} />
                    ) : null}

                    {assignment.sourceType !== 'quiz' && canEditSubmission ? (
                        <div className="student-reading-panel space-y-5 rounded-3xl border p-5 md:p-6">
                            <div className="flex items-center gap-3">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                                    <FileText className="size-5" />
                                </span>
                                <div>
                                    <h2 className="text-base font-semibold">
                                        {t('submission.title')}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {t('submission.description')}
                                    </p>
                                </div>
                            </div>

                            <div className="space-y-4">
                                <Textarea
                                    className="min-h-64 resize-y rounded-2xl text-base leading-7"
                                    disabled={
                                        (!can.saveDraft &&
                                            !can.submit &&
                                            !can.resubmit) ||
                                        form.processing
                                    }
                                    value={form.data.body_md}
                                    onChange={(event) =>
                                        form.setData(
                                            'body_md',
                                            event.target.value,
                                        )
                                    }
                                    placeholder={t('submission.placeholder')}
                                    rows={10}
                                />
                                {form.errors.body_md || form.errors.action ? (
                                    <p className="text-sm text-destructive">
                                        {form.errors.body_md ??
                                            form.errors.action}
                                    </p>
                                ) : null}

                                <div className="space-y-2">
                                    <div className="flex items-center gap-2 text-sm font-medium">
                                        <FileText className="size-4 text-muted-foreground" />
                                        {t('files.title', {
                                            fallback: 'Attachments',
                                        })}
                                    </div>
                                    <FileUploadZone
                                        disabled={
                                            (!can.saveDraft &&
                                                !can.submit &&
                                                !can.resubmit) ||
                                            form.processing
                                        }
                                        existingFiles={existingFiles}
                                        files={form.data.files}
                                        onExistingFileRemove={
                                            handleExistingFileRemove
                                        }
                                        onFilesChange={handleFilesChange}
                                        onErrorsChange={setHasClientFileErrors}
                                    />
                                    {[...fileErrors, ...existingFileErrors].map(
                                        (message, index) => (
                                            <p
                                                key={`${message}-${index}`}
                                                className="text-sm text-destructive"
                                            >
                                                {message}
                                            </p>
                                        ),
                                    )}
                                </div>
                                {form.processing ? (
                                    <div className="space-y-3">
                                        {form.progress ? (
                                            <div className="rounded-2xl border bg-muted/30 p-3">
                                                <div className="mb-2 flex items-center justify-between text-xs font-medium text-muted-foreground">
                                                    <span>
                                                        {t(
                                                            'states.processing.title',
                                                        )}
                                                    </span>
                                                    <span>
                                                        {
                                                            form.progress
                                                                .percentage
                                                        }
                                                        %
                                                    </span>
                                                </div>
                                                <progress
                                                    aria-label={t(
                                                        'states.processing.title',
                                                    )}
                                                    className="h-2 w-full overflow-hidden rounded-full"
                                                    max="100"
                                                    value={
                                                        form.progress.percentage
                                                    }
                                                />
                                            </div>
                                        ) : null}
                                        <LmsProcessingState
                                            size="compact"
                                            title={t('states.processing.title')}
                                            description={t(
                                                'states.processing.description',
                                            )}
                                        />
                                    </div>
                                ) : null}
                                {form.recentlySuccessful ? (
                                    <LmsSuccessState
                                        size="compact"
                                        title={t('states.success.title')}
                                        description={t(
                                            'states.success.description',
                                        )}
                                    />
                                ) : null}
                                {Object.keys(form.errors).length > 0 ? (
                                    <LmsErrorState
                                        size="compact"
                                        title={t('states.failure.title')}
                                        description={t(
                                            'states.failure.description',
                                        )}
                                    />
                                ) : null}
                                <div className="flex flex-wrap gap-2 rounded-2xl border bg-muted/30 p-3">
                                    {can.saveDraft ? (
                                        <Button
                                            variant="secondary"
                                            disabled={
                                                form.processing ||
                                                hasClientFileErrors
                                            }
                                            onClick={() => send('save_draft')}
                                        >
                                            {t('actions.save_draft')}
                                        </Button>
                                    ) : null}
                                    {can.submit ? (
                                        <Button
                                            disabled={
                                                form.processing ||
                                                hasClientFileErrors ||
                                                isEmptySubmission
                                            }
                                            onClick={() => send('submit')}
                                        >
                                            <Send className="size-4" />
                                            {t('actions.submit')}
                                        </Button>
                                    ) : null}
                                    {can.resubmit ? (
                                        <Button
                                            disabled={
                                                form.processing ||
                                                hasClientFileErrors ||
                                                isEmptySubmission
                                            }
                                            onClick={() => send('resubmit')}
                                        >
                                            {t('actions.resubmit')}
                                        </Button>
                                    ) : null}
                                </div>
                            </div>
                        </div>
                    ) : null}
                </section>

                <aside className="space-y-6 lg:sticky lg:top-24 lg:h-fit">
                    <StudentSidePanel
                        icon={<CalendarClock className="size-5" />}
                        title={t('detail.deadline')}
                        description={
                            assignment.dueAt
                                ? formatDateTime(assignment.dueAt, locale)
                                : t('detail.no_deadline')
                        }
                    >
                        <div className="grid grid-cols-2 gap-3 text-sm">
                            <div className="rounded-2xl border p-3">
                                <div className="text-muted-foreground">
                                    {t('detail.max_score')}
                                </div>
                                <div className="mt-1 font-semibold">
                                    {assignment.maxScore ?? '-'}
                                </div>
                            </div>
                            <div className="rounded-2xl border p-3">
                                <div className="text-muted-foreground">
                                    {t('detail.pass_score')}
                                </div>
                                <div className="mt-1 font-semibold">
                                    {assignment.passScore ?? '-'}
                                </div>
                            </div>
                        </div>
                        {submission?.submittedAt ? (
                            <StudentCallout
                                icon={ClipboardCheck}
                                title={t('submission.latest')}
                                description={formatDateTime(
                                    submission.submittedAt,
                                    locale,
                                )}
                                tone="success"
                            />
                        ) : null}
                    </StudentSidePanel>

                    <StudentSidePanel
                        icon={<History className="size-5" />}
                        title={t('history.title')}
                        description={t('history.description')}
                    >
                        {history.length === 0 ? (
                            <LmsEmptyState
                                size="compact"
                                title={t('history.empty_title')}
                                description={t('history.empty')}
                            />
                        ) : (
                            <StudentTimeline
                                items={history.map((item) => ({
                                    id: item.id,
                                    title: t('history.attempt', {
                                        attempt: item.attemptNo,
                                    }),
                                    description: studentLabel(
                                        t,
                                        'status',
                                        item.status,
                                    ),
                                    meta: item.submittedAt
                                        ? formatDateTime(
                                              item.submittedAt,
                                              locale,
                                          )
                                        : t('history.not_submitted'),
                                }))}
                            />
                        )}
                    </StudentSidePanel>
                </aside>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Assignment', href: '#' }];

AssignmentShow.layout = { breadcrumbs };

function SubmissionPreview({
    submission,
    t,
}: {
    submission?: AssignmentShowProps['submission'];
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <div className="student-reading-panel space-y-5 rounded-3xl border p-5 md:p-6">
            <div className="flex items-center gap-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                    <ClipboardCheck className="size-5" />
                </span>
                <div>
                    <h2 className="text-base font-semibold">
                        {t('submission.preview_title')}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {t('submission.waiting_review')}
                    </p>
                </div>
            </div>

            {submission?.bodyMd ? (
                <div className="rounded-2xl border bg-[var(--student-surface)] p-4 text-sm leading-7 whitespace-pre-line">
                    {submission.bodyMd}
                </div>
            ) : (
                <LmsEmptyState
                    size="compact"
                    title={t('submission.no_text_title')}
                    description={t('submission.no_text_description')}
                />
            )}

            {submission?.files?.length ? (
                <div className="space-y-2">
                    <p className="text-sm font-medium">{t('files.title')}</p>
                    <div className="grid gap-2">
                        {submission.files.map((file) => (
                            <div
                                key={file.id}
                                className="rounded-2xl border bg-[var(--student-surface)] p-3 text-sm"
                            >
                                {file.downloadUrl ? (
                                    <a
                                        className="underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                        href={file.downloadUrl}
                                    >
                                        {file.name}
                                    </a>
                                ) : (
                                    file.name
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            ) : null}
        </div>
    );
}
