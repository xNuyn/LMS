import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BookCheck,
    ClipboardCheck,
    FileText,
    GraduationCap,
    Paperclip,
    RotateCcw,
    Send,
} from 'lucide-react';
import { LmsStatusBadge } from '@/modules/lms/components/common';
import {
    Avatar,
    AvatarFallback,
    AvatarImage,
} from '@/shared/components/ui/avatar';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import { Input } from '@/shared/components/ui/input';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    index as gradebookIndex,
    requestRevision as gradebookRequestRevision,
    returnReview as gradebookReturnReview,
    update as gradebookUpdate,
} from '@/routes/lms/classrooms/gradebook';
import type {
    ClassroomGradebookRow,
    ClassroomRubric,
    ClassroomSubmissionReview,
    ClassroomSubmissionReviewAssignment,
    ClassroomSubmissionReviewFile,
    ClassroomSubmissionReviewHistoryRow,
    ClassroomSubmissionReviewLearner,
    ClassroomSubmissionReviewSubmission,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { LucideIcon } from 'lucide-react';
import type { FormEvent } from 'react';

type CriterionScoreInput = {
    comment: string;
    criterion_id: string;
    score: string;
};

type Props = {
    assignment: ClassroomSubmissionReviewAssignment;
    can: {
        requestRevision: boolean;
        returnFeedback: boolean;
        saveGrade: boolean;
    };
    classroom: Pick<ClassroomSummary, 'id' | 'name' | 'code' | 'status'>;
    grade: ClassroomGradebookRow | null;
    history: ClassroomSubmissionReviewHistoryRow[];
    learner: ClassroomSubmissionReviewLearner;
    review: ClassroomSubmissionReview | null;
    rubrics: ClassroomRubric[];
    submission: ClassroomSubmissionReviewSubmission;
};

export default function ClassroomSubmissionReview({
    assignment,
    can,
    classroom,
    grade,
    history,
    learner,
    review,
    rubrics,
    submission,
}: Props) {
    const { locale, t } = useTranslation();
    const initialRubricId = review?.rubricId ?? '';
    const initialRubric =
        rubrics.find((rubric) => rubric.id === initialRubricId) ?? null;
    const form = useForm({
        score: grade?.score ?? review?.totalScore ?? '',
        max_score: grade?.maxScore ?? assignment.maxScore ?? '',
        feedback_md: grade?.feedbackMd ?? review?.reviewMd ?? '',
        rubric_id: initialRubricId,
        criterion_scores_json: criterionInputs(initialRubric, review),
    });
    const selectedRubric =
        rubrics.find((rubric) => rubric.id === form.data.rubric_id) ?? null;

    function transformData() {
        form.transform((data) => ({
            ...data,
            rubric_id: data.rubric_id === '' ? null : data.rubric_id,
            criterion_scores_json:
                data.rubric_id === '' ? null : data.criterion_scores_json,
        }));
    }

    function saveGrade(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!grade) {
            return;
        }

        transformData();
        form.patch(gradebookUpdate([classroom.id, grade.id]).url, {
            preserveScroll: true,
        });
    }

    function returnFeedback() {
        if (!grade) {
            return;
        }

        transformData();
        form.post(gradebookReturnReview([classroom.id, grade.id]).url, {
            preserveScroll: true,
        });
    }

    function requestRevision() {
        if (!grade) {
            return;
        }

        transformData();
        form.post(gradebookRequestRevision([classroom.id, grade.id]).url, {
            preserveScroll: true,
        });
    }

    function updateRubric(rubricId: string) {
        const rubric = rubrics.find((item) => item.id === rubricId) ?? null;
        form.setData((data) => ({
            ...data,
            rubric_id: rubricId,
            criterion_scores_json: criterionInputs(rubric, null),
        }));
    }

    function updateCriterion(
        index: number,
        field: keyof CriterionScoreInput,
        value: string,
    ) {
        form.setData(
            'criterion_scores_json',
            form.data.criterion_scores_json.map((criterion, criterionIndex) =>
                criterionIndex === index
                    ? { ...criterion, [field]: value }
                    : criterion,
            ),
        );
    }

    return (
        <>
            <Head
                title={t('submission_review.head', {
                    learner: learner.name ?? t('values.empty'),
                })}
            />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-start lg:justify-between">
                    <div className="max-w-4xl space-y-4">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('submission_review.badge')}
                            </Badge>
                            <LmsStatusBadge status={submission.status} />
                            {grade ? (
                                <LmsStatusBadge status={grade.status} />
                            ) : null}
                        </div>
                        <div className="flex items-center gap-3">
                            <Avatar className="size-12">
                                <AvatarImage
                                    src={learner.avatarPath ?? undefined}
                                    alt={learner.name ?? ''}
                                />
                                <AvatarFallback>
                                    {initials(learner.name)}
                                </AvatarFallback>
                            </Avatar>
                            <div className="min-w-0">
                                <h1 className="text-2xl font-semibold tracking-normal text-balance">
                                    {learner.name ?? t('values.empty')}
                                </h1>
                                <p className="text-sm text-muted-foreground">
                                    {t('submission_review.description', {
                                        assignment:
                                            assignment.title ??
                                            t('values.empty'),
                                        attempt: submission.attemptNo,
                                    })}
                                </p>
                            </div>
                        </div>
                        <div className="grid gap-3 text-sm sm:grid-cols-2 xl:grid-cols-4">
                            <Meta
                                label={t('submission_review.fields.classroom')}
                                value={classroom.name}
                            />
                            <Meta
                                label={t('submission_review.fields.assignment')}
                                value={assignment.title ?? t('values.empty')}
                            />
                            <Meta
                                label={t(
                                    'submission_review.fields.submitted_at',
                                )}
                                value={formatNullableDate(
                                    submission.submittedAt,
                                    locale,
                                    t,
                                )}
                            />
                            <Meta
                                label={t('submission_review.fields.attempt')}
                                value={String(submission.attemptNo)}
                            />
                        </div>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={gradebookIndex(classroom.id)}>
                            <ArrowLeft className="size-4" />
                            {t('actions.back_gradebook')}
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_24rem]">
                    <section className="space-y-5">
                        <Card className="rounded-lg">
                            <CardHeader>
                                <SectionTitle
                                    icon={FileText}
                                    title={t(
                                        'submission_review.sections.submission',
                                    )}
                                    description={t(
                                        'submission_review.helpers.submission',
                                    )}
                                />
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="rounded-md border bg-muted/20 p-4">
                                    <div className="text-sm font-medium text-muted-foreground">
                                        {t('submission_review.fields.body')}
                                    </div>
                                    <div className="mt-2 min-h-24 rounded-md bg-background p-3 text-sm leading-6 whitespace-pre-wrap">
                                        {submission.bodyMd?.trim()
                                            ? submission.bodyMd
                                            : t('submission_review.empty.body')}
                                    </div>
                                </div>
                                {submission.files.length > 0 ? (
                                    <AttachmentList
                                        files={submission.files}
                                        t={t}
                                    />
                                ) : (
                                    <p className="rounded-md border border-dashed px-3 py-2 text-sm text-muted-foreground">
                                        {t(
                                            'submission_review.empty.attachments',
                                        )}
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card className="rounded-lg">
                            <CardHeader>
                                <SectionTitle
                                    icon={ClipboardCheck}
                                    title={t(
                                        'submission_review.sections.history',
                                    )}
                                    description={t(
                                        'submission_review.helpers.history',
                                    )}
                                />
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                {history.length > 0 ? (
                                    history.map((item) => (
                                        <div
                                            key={item.id}
                                            className="grid gap-2 rounded-md border px-3 py-2 text-sm sm:grid-cols-[1fr_auto]"
                                        >
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Badge variant="secondary">
                                                    {t(
                                                        'submission_review.fields.attempt',
                                                    )}{' '}
                                                    {item.attemptNo}
                                                </Badge>
                                                <LmsStatusBadge
                                                    status={item.status}
                                                />
                                                {item.isCurrent ? (
                                                    <Badge variant="outline">
                                                        {t(
                                                            'submission_review.values.current',
                                                        )}
                                                    </Badge>
                                                ) : null}
                                            </div>
                                            <span className="text-muted-foreground">
                                                {formatNullableDate(
                                                    item.submittedAt,
                                                    locale,
                                                    t,
                                                )}
                                            </span>
                                        </div>
                                    ))
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        {t('submission_review.empty.history')}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    </section>

                    <aside className="space-y-4 xl:sticky xl:top-24 xl:h-fit">
                        <Card className="rounded-lg">
                            <CardHeader>
                                <SectionTitle
                                    icon={GraduationCap}
                                    title={t(
                                        'submission_review.sections.review',
                                    )}
                                    description={t(
                                        'submission_review.helpers.review',
                                    )}
                                />
                            </CardHeader>
                            <CardContent>
                                {grade ? (
                                    <form
                                        onSubmit={saveGrade}
                                        className="grid gap-5"
                                    >
                                        <fieldset className="grid gap-3">
                                            <legend className="text-sm font-semibold">
                                                {t(
                                                    'submission_review.sections.score',
                                                )}
                                            </legend>
                                            <p className="text-xs leading-5 text-muted-foreground">
                                                {t(
                                                    'submission_review.helpers.score_optional',
                                                )}
                                            </p>
                                            <div className="grid grid-cols-2 gap-3">
                                                <label className="grid gap-1 text-sm">
                                                    <span className="font-medium">
                                                        {t('forms.score')}
                                                    </span>
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        value={form.data.score}
                                                        onChange={(event) =>
                                                            form.setData(
                                                                'score',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    />
                                                    <FieldError
                                                        message={
                                                            form.errors.score
                                                        }
                                                    />
                                                </label>
                                                <label className="grid gap-1 text-sm">
                                                    <span className="font-medium">
                                                        {t('forms.max_score')}
                                                    </span>
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        value={
                                                            form.data.max_score
                                                        }
                                                        onChange={(event) =>
                                                            form.setData(
                                                                'max_score',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    />
                                                    <FieldError
                                                        message={
                                                            form.errors
                                                                .max_score
                                                        }
                                                    />
                                                </label>
                                            </div>
                                        </fieldset>

                                        <fieldset className="grid gap-2">
                                            <legend className="text-sm font-semibold">
                                                {t(
                                                    'submission_review.sections.feedback',
                                                )}
                                            </legend>
                                            <p className="text-xs leading-5 text-muted-foreground">
                                                {t(
                                                    'submission_review.helpers.feedback',
                                                )}
                                            </p>
                                            <Textarea
                                                value={form.data.feedback_md}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'feedback_md',
                                                        event.target.value,
                                                    )
                                                }
                                                className="min-h-36"
                                                placeholder={t(
                                                    'submission_review.placeholders.feedback',
                                                )}
                                            />
                                            <FieldError
                                                message={
                                                    form.errors.feedback_md
                                                }
                                            />
                                        </fieldset>

                                        {rubrics.length > 0 ? (
                                            <fieldset className="grid gap-3">
                                                <legend className="text-sm font-semibold">
                                                    {t(
                                                        'submission_review.sections.rubric',
                                                    )}
                                                </legend>
                                                <label className="grid gap-1 text-sm">
                                                    <span className="font-medium">
                                                        {t('forms.rubric')}
                                                    </span>
                                                    <select
                                                        value={
                                                            form.data.rubric_id
                                                        }
                                                        onChange={(event) =>
                                                            updateRubric(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-9 rounded-md border bg-background px-2 text-sm"
                                                    >
                                                        <option value="">
                                                            {t('rubric.none')}
                                                        </option>
                                                        {rubrics.map(
                                                            (rubric) => (
                                                                <option
                                                                    key={
                                                                        rubric.id
                                                                    }
                                                                    value={
                                                                        rubric.id
                                                                    }
                                                                >
                                                                    {
                                                                        rubric.title
                                                                    }
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                    <FieldError
                                                        message={
                                                            form.errors
                                                                .rubric_id
                                                        }
                                                    />
                                                </label>
                                                {selectedRubric ? (
                                                    <div className="grid gap-3">
                                                        {selectedRubric.criteria.map(
                                                            (
                                                                criterion,
                                                                index,
                                                            ) => (
                                                                <div
                                                                    key={
                                                                        criterion.id
                                                                    }
                                                                    className="grid gap-2 rounded-md border p-3"
                                                                >
                                                                    <div className="flex items-center justify-between gap-3 text-sm">
                                                                        <span className="font-medium">
                                                                            {
                                                                                criterion.title
                                                                            }
                                                                        </span>
                                                                        <span className="text-muted-foreground">
                                                                            /{' '}
                                                                            {
                                                                                criterion.maxScore
                                                                            }
                                                                        </span>
                                                                    </div>
                                                                    <Input
                                                                        type="number"
                                                                        min="0"
                                                                        value={
                                                                            form
                                                                                .data
                                                                                .criterion_scores_json[
                                                                                index
                                                                            ]
                                                                                ?.score ??
                                                                            ''
                                                                        }
                                                                        onChange={(
                                                                            event,
                                                                        ) =>
                                                                            updateCriterion(
                                                                                index,
                                                                                'score',
                                                                                event
                                                                                    .target
                                                                                    .value,
                                                                            )
                                                                        }
                                                                    />
                                                                    <Textarea
                                                                        value={
                                                                            form
                                                                                .data
                                                                                .criterion_scores_json[
                                                                                index
                                                                            ]
                                                                                ?.comment ??
                                                                            ''
                                                                        }
                                                                        onChange={(
                                                                            event,
                                                                        ) =>
                                                                            updateCriterion(
                                                                                index,
                                                                                'comment',
                                                                                event
                                                                                    .target
                                                                                    .value,
                                                                            )
                                                                        }
                                                                        placeholder={t(
                                                                            'submission_review.placeholders.criterion_comment',
                                                                        )}
                                                                    />
                                                                </div>
                                                            ),
                                                        )}
                                                    </div>
                                                ) : null}
                                            </fieldset>
                                        ) : null}

                                        <div className="grid gap-3 rounded-md border bg-muted/20 p-3">
                                            <ActionHint
                                                icon={Send}
                                                title={t(
                                                    'submission_review.actions.return_title',
                                                )}
                                                description={t(
                                                    'submission_review.actions.return_description',
                                                )}
                                            />
                                            <ActionHint
                                                icon={RotateCcw}
                                                title={t(
                                                    'submission_review.actions.revision_title',
                                                )}
                                                description={t(
                                                    'submission_review.actions.revision_description',
                                                )}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            {can.saveGrade ? (
                                                <Button
                                                    type="submit"
                                                    variant="outline"
                                                    disabled={form.processing}
                                                >
                                                    <BookCheck className="size-4" />
                                                    {t('actions.save')}
                                                </Button>
                                            ) : null}
                                            {can.returnFeedback ? (
                                                <Button
                                                    type="button"
                                                    disabled={form.processing}
                                                    onClick={returnFeedback}
                                                >
                                                    <Send className="size-4" />
                                                    {t('actions.return')}
                                                </Button>
                                            ) : null}
                                            {can.requestRevision ? (
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    disabled={form.processing}
                                                    onClick={requestRevision}
                                                >
                                                    <RotateCcw className="size-4" />
                                                    {t(
                                                        'actions.request_revision',
                                                    )}
                                                </Button>
                                            ) : null}
                                        </div>
                                    </form>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        {t('submission_review.empty.grade')}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    </aside>
                </div>
            </div>
        </>
    );
}

function SectionTitle({
    description,
    icon: Icon,
    title,
}: {
    description: string;
    icon: LucideIcon;
    title: string;
}) {
    return (
        <div className="space-y-1">
            <CardTitle className="flex items-center gap-2 text-base">
                <Icon className="size-4" />
                {title}
            </CardTitle>
            <p className="text-sm text-muted-foreground">{description}</p>
        </div>
    );
}

function ActionHint({
    description,
    icon: Icon,
    title,
}: {
    description: string;
    icon: LucideIcon;
    title: string;
}) {
    return (
        <div className="flex items-start gap-2">
            <Icon className="mt-0.5 size-4 text-muted-foreground" />
            <div className="space-y-1 text-sm">
                <div className="font-medium">{title}</div>
                <p className="text-muted-foreground">{description}</p>
            </div>
        </div>
    );
}

function FieldError({ message }: { message?: string }) {
    return message ? (
        <span className="text-xs text-destructive">{message}</span>
    ) : null;
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-md bg-muted/40 px-3 py-2">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="truncate text-sm font-medium">{value}</div>
        </div>
    );
}

function AttachmentList({
    files,
    t,
}: {
    files: ClassroomSubmissionReviewFile[];
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <div className="grid gap-2">
            <div className="text-sm font-medium">
                {t('submission_review.sections.attachments')}
            </div>
            {files.map((file) => (
                <div
                    key={file.id}
                    className="flex flex-wrap items-center justify-between gap-3 rounded-md border px-3 py-2 text-sm"
                >
                    <div className="flex min-w-0 items-center gap-2">
                        <Paperclip className="size-4 shrink-0 text-muted-foreground" />
                        <div className="min-w-0">
                            <div className="truncate font-medium">
                                {file.name}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {[file.mimeType, formatFileSize(file.size)]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </div>
                        </div>
                    </div>
                    <div className="flex gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a
                                href={file.previewUrl}
                                target="_blank"
                                rel="noreferrer"
                            >
                                {t('submission_review.actions.view_file')}
                            </a>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <a href={file.downloadUrl}>
                                {t('submission_review.actions.download_file')}
                            </a>
                        </Button>
                    </div>
                </div>
            ))}
        </div>
    );
}

function criterionInputs(
    rubric: ClassroomRubric | null,
    review: ClassroomSubmissionReview | null,
): CriterionScoreInput[] {
    if (!rubric) {
        return [];
    }

    return rubric.criteria.map((criterion) => {
        const existing = Array.isArray(review?.criterionScores)
            ? review?.criterionScores.find(
                  (score) =>
                      typeof score === 'object' &&
                      score !== null &&
                      'criterion_id' in score &&
                      score.criterion_id === criterion.id,
              )
            : null;

        return {
            criterion_id: criterion.id,
            score:
                typeof existing === 'object' &&
                existing !== null &&
                'score' in existing
                    ? String(existing.score ?? '')
                    : '',
            comment:
                typeof existing === 'object' &&
                existing !== null &&
                'comment' in existing
                    ? String(existing.comment ?? '')
                    : '',
        };
    });
}

function formatNullableDate(
    value: string | null,
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
) {
    return value ? formatDateTime(value, locale) : t('values.empty');
}

function formatFileSize(size: number | null): string | null {
    if (size === null) {
        return null;
    }

    if (size < 1024) {
        return `${size} B`;
    }

    if (size < 1024 * 1024) {
        return `${(size / 1024).toFixed(1)} KB`;
    }

    return `${(size / 1024 / 1024).toFixed(1)} MB`;
}

function initials(name: string | null): string {
    return (name ?? '?')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
];

ClassroomSubmissionReview.layout = {
    breadcrumbs,
};
