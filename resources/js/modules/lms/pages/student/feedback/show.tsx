import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    CheckCircle2,
    ClipboardList,
    FileText,
    Hash,
    MessageSquareText,
    Paperclip,
    RefreshCw,
} from 'lucide-react';
import {
    StudentCallout,
    StudentPageHeader,
    StudentProgressBar,
    StudentProgressRing,
    StudentReadingPanel,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { show as studentAssignmentShow } from '@/routes/lms/student/assignments';
import {
    index as feedbackIndex,
    read as feedbackRead,
} from '@/routes/lms/student/feedback';
import { result as quizAttemptResult } from '@/routes/lms/student/quiz-attempts';
import type { BreadcrumbItem } from '@/shared/types';

type FeedbackShowProps = {
    grade: {
        id: string;
        assignmentId: string;
        assignmentTitle?: string | null;
        classroomName?: string | null;
        courseTitle?: string | null;
        itemType?: 'assignment' | 'quiz';
        lessonTitle?: string | null;
        quizAttemptId?: string | null;
        score?: number | null;
        submissionId?: string | null;
        maxScore?: number | null;
        status: string;
        feedbackMd?: string | null;
        returnedAt?: string | null;
        feedbackReadAt?: string | null;
        reviewerName?: string | null;
    };
    teacherCommentMd?: string | null;
    teacherCommentSource?: 'grade' | 'review' | null;
    submission?: {
        id: string;
        attemptNo?: number | null;
        bodyMd?: string | null;
        status: string;
        submittedAt?: string | null;
        returnedAt?: string | null;
        files?: Array<{
            downloadUrl?: string;
            id: string;
            name: string;
            size: number;
        }>;
    };
    revisionRequest?: {
        required: boolean;
        dueAt?: string | null;
        message?: string | null;
    };
    rubric?: {
        title?: string | null;
        totalScore?: string | number | null;
        criteria?: Array<{
            id: string;
            title: string;
            maxScore?: number | string;
        }>;
        scores: Array<{
            criterion_id?: string;
            id?: string;
            title: string;
            score: number | string;
            max_score?: number | string;
            maxScore?: number | string;
            comment?: string | null;
        }>;
    } | null;
    can: {
        markRead: boolean;
        startRevision: boolean;
    };
};

export default function FeedbackShow({
    can,
    grade,
    revisionRequest,
    rubric,
    submission,
    teacherCommentMd,
}: FeedbackShowProps) {
    const { locale, t } = useTranslation();
    const scorePercent =
        typeof grade.score === 'number' &&
        typeof grade.maxScore === 'number' &&
        grade.maxScore > 0
            ? Math.round((grade.score / grade.maxScore) * 100)
            : null;
    const hasScore = scorePercent !== null;
    const isQuizResult = grade.itemType === 'quiz';
    const hasTeacherComment = Boolean(teacherCommentMd?.trim());
    const visibleRubric = rubric && rubric.scores.length > 0 ? rubric : null;

    return (
        <>
            <Head title={grade.assignmentTitle ?? t('head')} />
            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start xl:gap-8">
                <section className="space-y-5">
                    <StudentPageHeader
                        eyebrow={
                            isQuizResult ? t('quiz.eyebrow') : t('eyebrow')
                        }
                        title={grade.assignmentTitle ?? t('head')}
                        description={
                            grade.returnedAt
                                ? t(
                                      isQuizResult
                                          ? 'quiz.result_at'
                                          : 'returned_at',
                                      {
                                          date: formatDateTime(
                                              grade.returnedAt,
                                              locale,
                                          ),
                                      },
                                  )
                                : t(
                                      isQuizResult
                                          ? 'quiz.result_pending'
                                          : 'returned_pending',
                                  )
                        }
                        badge={
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge
                                    className="bg-[var(--student-feedback)] text-white"
                                    variant="default"
                                >
                                    {studentLabel(t, 'status', grade.status)}
                                </Badge>
                                {grade.feedbackReadAt ? (
                                    <Badge variant="outline">
                                        {t('badges.read')}
                                    </Badge>
                                ) : (
                                    <Badge variant="secondary">
                                        {t('badges.unread')}
                                    </Badge>
                                )}
                            </div>
                        }
                    />

                    {submission && !isQuizResult ? (
                        <StudentReadingPanel>
                            <div className="mb-4 flex items-center gap-3">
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

                            <div className="mb-4 flex flex-wrap gap-2">
                                <Badge variant="outline">
                                    {studentLabel(
                                        t,
                                        'status',
                                        submission.status,
                                    )}
                                </Badge>
                                {submission.attemptNo ? (
                                    <Badge variant="outline">
                                        <Hash className="size-3.5" />
                                        {t('submission.attempt', {
                                            attempt: submission.attemptNo,
                                        })}
                                    </Badge>
                                ) : null}
                                {submission.submittedAt ? (
                                    <Badge variant="outline">
                                        <CalendarClock className="size-3.5" />
                                        {t('submission.submitted_at', {
                                            date: formatDateTime(
                                                submission.submittedAt,
                                                locale,
                                            ),
                                        })}
                                    </Badge>
                                ) : null}
                            </div>

                            {submission.bodyMd ? (
                                <div className="rounded-2xl border bg-[var(--student-surface)] p-4 text-sm leading-7 whitespace-pre-line">
                                    {submission.bodyMd}
                                </div>
                            ) : (
                                <p className="rounded-2xl border border-dashed bg-[var(--student-surface)] p-4 text-sm text-muted-foreground">
                                    {t('submission.no_text')}
                                </p>
                            )}

                            {submission.files && submission.files.length > 0 ? (
                                <div className="mt-4 space-y-2">
                                    <p className="text-sm font-semibold">
                                        {t('submission.attachments')}
                                    </p>
                                    <ul className="space-y-2">
                                        {submission.files.map((file) => (
                                            <li
                                                className="flex items-center gap-3 rounded-2xl border bg-[var(--student-surface)] px-3 py-2.5"
                                                key={file.id}
                                            >
                                                <Paperclip className="size-4 shrink-0 text-muted-foreground" />
                                                <div className="min-w-0 flex-1">
                                                    {file.downloadUrl ? (
                                                        <a
                                                            className="block truncate text-sm font-medium underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                                            href={
                                                                file.downloadUrl
                                                            }
                                                        >
                                                            {file.name}
                                                        </a>
                                                    ) : (
                                                        <p className="truncate text-sm font-medium">
                                                            {file.name}
                                                        </p>
                                                    )}
                                                    <p className="text-xs text-muted-foreground">
                                                        {formatFileSize(
                                                            file.size,
                                                        )}
                                                    </p>
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ) : null}
                        </StudentReadingPanel>
                    ) : null}

                    <StudentReadingPanel>
                        <div className="mb-4 flex items-center gap-3">
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-feedback)]/10 text-[var(--student-feedback)]">
                                <MessageSquareText className="size-5" />
                            </span>
                            <div>
                                <h2 className="text-base font-semibold">
                                    {isQuizResult
                                        ? hasTeacherComment
                                            ? t('quiz.teacher_comments_title')
                                            : t('quiz.title')
                                        : t('feedback.title')}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {isQuizResult
                                        ? t('quiz.description')
                                        : t('feedback.description')}
                                </p>
                            </div>
                        </div>
                        <p className="text-sm leading-6 whitespace-pre-line">
                            {teacherCommentMd ??
                                (isQuizResult
                                    ? t('quiz.empty_comments')
                                    : t('feedback.empty'))}
                        </p>
                    </StudentReadingPanel>

                    {revisionRequest?.required ? (
                        <StudentCallout
                            icon={RefreshCw}
                            title={t('revision.title')}
                            description={
                                <>
                                    {revisionRequest.message ??
                                        t('revision.required')}
                                    {revisionRequest.dueAt ? (
                                        <span className="mt-2 block text-sm">
                                            {t('revision.due_at', {
                                                date: formatDateTime(
                                                    revisionRequest.dueAt,
                                                    locale,
                                                ),
                                            })}
                                        </span>
                                    ) : null}
                                </>
                            }
                            tone="warning"
                        />
                    ) : null}

                    {visibleRubric ? (
                        <div className="student-card space-y-4 rounded-3xl border p-5">
                            <div className="flex items-center gap-3">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                                    <ClipboardList className="size-5" />
                                </span>
                                <div>
                                    <h2 className="text-base font-semibold">
                                        {visibleRubric.title ??
                                            t('rubric.title')}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {t('rubric.total', {
                                            score:
                                                visibleRubric.totalScore ?? '-',
                                        })}
                                    </p>
                                </div>
                            </div>
                            <div className="grid gap-4 md:grid-cols-2">
                                {visibleRubric.scores.map((score, index) => {
                                    const maxScore =
                                        score.maxScore ?? score.max_score ?? 0;

                                    return (
                                        <div
                                            key={
                                                score.id ??
                                                score.criterion_id ??
                                                index
                                            }
                                            className="rounded-2xl border bg-[var(--student-surface)] p-5"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <h3 className="text-sm font-semibold">
                                                        {score.title}
                                                    </h3>
                                                    {score.comment ? (
                                                        <p className="mt-2 text-sm leading-6 whitespace-pre-line text-muted-foreground">
                                                            {score.comment}
                                                        </p>
                                                    ) : null}
                                                </div>
                                                <Badge variant="outline">
                                                    {t('rubric.score', {
                                                        score: score.score,
                                                        max: maxScore,
                                                    })}
                                                </Badge>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    ) : null}
                </section>

                <aside className="space-y-6 lg:sticky lg:top-24 lg:h-fit">
                    <StudentSidePanel
                        icon={<CheckCircle2 className="size-5" />}
                        title={t('score_title')}
                        description={
                            hasScore
                                ? t('score', {
                                      max: grade.maxScore ?? '-',
                                      score: grade.score ?? '-',
                                  })
                                : t(
                                      isQuizResult
                                          ? 'quiz.score_missing'
                                          : 'score_missing',
                                  )
                        }
                    >
                        <div className="space-y-3">
                            {hasScore ? (
                                <div className="space-y-4">
                                    <div className="flex justify-center">
                                        <StudentProgressRing
                                            value={scorePercent}
                                            label={t('score_title')}
                                        />
                                    </div>
                                    <StudentProgressBar
                                        value={scorePercent}
                                        label={t('score_percent', {
                                            percent: scorePercent,
                                        })}
                                    />
                                </div>
                            ) : (
                                <div className="rounded-2xl border border-dashed bg-[var(--student-surface)] px-4 py-5 text-center text-sm font-semibold text-muted-foreground">
                                    {t(
                                        isQuizResult
                                            ? 'quiz.score_missing'
                                            : 'score_missing',
                                    )}
                                </div>
                            )}
                            <div className="rounded-2xl border bg-[var(--student-surface)] p-3 text-sm leading-6">
                                <div className="space-y-2">
                                    <ContextRow
                                        label={t('context.assignment')}
                                        value={
                                            grade.assignmentTitle ?? t('head')
                                        }
                                    />
                                    <ContextRow
                                        label={t('context.classroom')}
                                        value={
                                            grade.classroomName ??
                                            t('context.no_classroom')
                                        }
                                    />
                                    {grade.courseTitle || grade.lessonTitle ? (
                                        <ContextRow
                                            label={t('context.course')}
                                            value={[
                                                grade.courseTitle,
                                                grade.lessonTitle,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        />
                                    ) : null}
                                    <ContextRow
                                        label={t('context.reviewer')}
                                        value={
                                            grade.reviewerName ??
                                            t('context.no_reviewer')
                                        }
                                    />
                                </div>
                            </div>
                            <div className="rounded-2xl border bg-[var(--student-surface)] p-3 text-sm leading-6">
                                <p className="font-semibold">
                                    {t('context.state')}
                                </p>
                                <p className="text-muted-foreground">
                                    {grade.feedbackReadAt
                                        ? t('badges.read')
                                        : t('badges.unread')}
                                </p>
                            </div>
                            {!grade.feedbackReadAt && can.markRead ? (
                                <Button
                                    className="w-full"
                                    onClick={() =>
                                        router.post(
                                            feedbackRead(grade.id).url,
                                            {},
                                            {
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                >
                                    {t('actions.mark_read')}
                                </Button>
                            ) : null}
                            {isQuizResult && grade.quizAttemptId ? (
                                <Button
                                    asChild
                                    className="w-full"
                                    variant="outline"
                                >
                                    <Link
                                        href={quizAttemptResult(
                                            grade.quizAttemptId,
                                        )}
                                    >
                                        {t('actions.open_quiz_result')}
                                    </Link>
                                </Button>
                            ) : grade.assignmentId ? (
                                <Button
                                    asChild
                                    className="w-full"
                                    variant="outline"
                                >
                                    <Link
                                        href={studentAssignmentShow(
                                            grade.assignmentId,
                                        )}
                                    >
                                        {revisionRequest?.required
                                            ? t('actions.review_and_resubmit')
                                            : t('actions.open_assignment')}
                                    </Link>
                                </Button>
                            ) : !grade.assignmentId ? (
                                <Button
                                    asChild
                                    className="w-full"
                                    variant="outline"
                                >
                                    <Link href={feedbackIndex()}>
                                        <ArrowLeft className="size-4" />
                                        {t('actions.back_to_feedback')}
                                    </Link>
                                </Button>
                            ) : null}
                        </div>
                    </StudentSidePanel>
                </aside>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Feedback', href: '#' }];

FeedbackShow.layout = { breadcrumbs };

function ContextRow({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                {label}
            </p>
            <p className="font-semibold">{value}</p>
        </div>
    );
}

function formatFileSize(bytes: number): string {
    if (bytes === 0) {
        return '0 B';
    }

    const units = ['B', 'KB', 'MB', 'GB'];
    const exponent = Math.min(
        Math.floor(Math.log(bytes) / Math.log(1024)),
        units.length - 1,
    );
    const size = bytes / Math.pow(1024, exponent);

    return `${size.toFixed(exponent === 0 ? 0 : 1)} ${units[exponent]}`;
}
