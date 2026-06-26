import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, BookCheck, FileQuestion } from 'lucide-react';
import { LmsStatusBadge } from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    index as gradebookIndex,
    update as gradebookUpdate,
} from '@/routes/lms/classrooms/gradebook';
import type {
    ClassroomGradebookRow,
    ClassroomQuizReviewAnswer,
    ClassroomQuizReviewAttempt,
    ClassroomRubric,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent } from 'react';

type Props = {
    classroom: Pick<ClassroomSummary, 'id' | 'name' | 'code' | 'status'>;
    grade: ClassroomGradebookRow;
    attempt: ClassroomQuizReviewAttempt;
    answers: ClassroomQuizReviewAnswer[];
    rubrics: ClassroomRubric[];
};

export default function ClassroomQuizReview({
    answers,
    attempt,
    classroom,
    grade,
    rubrics,
}: Props) {
    const { t } = useTranslation();
    const form = useForm({
        score: grade.score ?? '',
        max_score: grade.maxScore ?? attempt.maxScore ?? '',
        feedback_md: grade.feedbackMd ?? '',
        rubric_id: '',
        criterion_scores_json: '',
    });

    function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            rubric_id: data.rubric_id === '' ? null : data.rubric_id,
            criterion_scores_json:
                data.criterion_scores_json.trim() === ''
                    ? null
                    : JSON.parse(data.criterion_scores_json),
        }));
        form.patch(gradebookUpdate([classroom.id, grade.id]).url, {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head
                title={t('quiz_review.head', {
                    learner: grade.learnerName ?? t('values.empty'),
                })}
            />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('quiz_review.badge')}
                            </Badge>
                            <LmsStatusBadge status={grade.status} />
                            <LmsStatusBadge status={attempt.status} />
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {grade.assignmentTitle ?? t('values.empty')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('quiz_review.description', {
                                learner: grade.learnerName ?? t('values.empty'),
                                attempt: attempt.attemptNo,
                            })}
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={gradebookIndex(classroom.id)}>
                            <ArrowLeft className="size-4" />
                            {t('actions.back_gradebook')}
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <section className="space-y-4">
                        {answers.map((answer, index) => (
                            <article
                                key={answer.id}
                                className="rounded-lg border bg-card p-5 shadow-sm"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge
                                                variant="outline"
                                                className="rounded-md"
                                            >
                                                {t('quiz_review.question', {
                                                    number: index + 1,
                                                })}
                                            </Badge>
                                            <Badge variant="secondary">
                                                {answer.questionType}
                                            </Badge>
                                            <Badge variant="secondary">
                                                {answer.gradingMethod}
                                            </Badge>
                                        </div>
                                        <p className="text-base font-medium">
                                            {answer.prompt ?? t('values.empty')}
                                        </p>
                                    </div>
                                    <div className="text-right text-sm text-muted-foreground">
                                        <div>
                                            {answer.score ?? '-'} /{' '}
                                            {answer.maxScore ?? '-'}
                                        </div>
                                        <div>{answer.answeredAt ?? '-'}</div>
                                    </div>
                                </div>

                                <dl className="mt-4 grid gap-3 text-sm">
                                    <ReviewRow
                                        label={t('quiz_review.answer')}
                                        value={answer.answer}
                                    />
                                    <ReviewRow
                                        label={t('quiz_review.feedback')}
                                        value={answer.feedbackMd}
                                    />
                                </dl>
                            </article>
                        ))}
                    </section>

                    <aside className="space-y-4 xl:sticky xl:top-24 xl:h-fit">
                        <div className="rounded-lg border bg-card p-5 shadow-sm">
                            <div className="flex items-center gap-2">
                                <FileQuestion className="size-5 text-muted-foreground" />
                                <h2 className="text-base font-semibold">
                                    {t('quiz_review.grade_title')}
                                </h2>
                            </div>
                            <dl className="mt-4 grid gap-2 text-sm">
                                <MetaRow
                                    label={t('table.learner')}
                                    value={
                                        grade.learnerName ?? t('values.empty')
                                    }
                                />
                                <MetaRow
                                    label={t('table.score')}
                                    value={`${attempt.score ?? '-'} / ${attempt.maxScore ?? '-'}`}
                                />
                                <MetaRow
                                    label={t('quiz_review.submitted_at')}
                                    value={attempt.submittedAt ?? '-'}
                                />
                            </dl>

                            <form onSubmit={save} className="mt-5 grid gap-3">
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
                                                    event.target.value,
                                                )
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
                                            value={form.data.max_score}
                                            onChange={(event) =>
                                                form.setData(
                                                    'max_score',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </label>
                                </div>
                                <label className="grid gap-1 text-sm">
                                    <span className="font-medium">
                                        {t('forms.rubric')}
                                    </span>
                                    <select
                                        value={form.data.rubric_id}
                                        onChange={(event) =>
                                            form.setData(
                                                'rubric_id',
                                                event.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border bg-background px-2 text-sm"
                                    >
                                        <option value="">
                                            {t('rubric.none')}
                                        </option>
                                        {rubrics.map((rubric) => (
                                            <option
                                                key={rubric.id}
                                                value={rubric.id}
                                            >
                                                {rubric.title}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className="grid gap-1 text-sm">
                                    <span className="font-medium">
                                        {t('forms.feedback')}
                                    </span>
                                    <Textarea
                                        value={
                                            form.data.rubric_id
                                                ? form.data
                                                      .criterion_scores_json
                                                : form.data.feedback_md
                                        }
                                        onChange={(event) =>
                                            form.data.rubric_id
                                                ? form.setData(
                                                      'criterion_scores_json',
                                                      event.target.value,
                                                  )
                                                : form.setData(
                                                      'feedback_md',
                                                      event.target.value,
                                                  )
                                        }
                                        className="min-h-28"
                                        placeholder={
                                            form.data.rubric_id
                                                ? t('rubric.placeholder')
                                                : undefined
                                        }
                                    />
                                </label>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="w-full"
                                >
                                    <BookCheck className="size-4" />
                                    {t('actions.save')}
                                </Button>
                            </form>
                        </div>
                    </aside>
                </div>
            </div>
        </>
    );
}

function ReviewRow({ label, value }: { label: string; value: unknown }) {
    return (
        <div className="rounded-md border bg-muted/30 p-3">
            <dt className="font-medium text-muted-foreground">{label}</dt>
            <dd className="mt-1 break-words whitespace-pre-wrap">
                {formatValue(value)}
            </dd>
        </div>
    );
}

function MetaRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-center justify-between gap-3">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

function formatValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    if (typeof value === 'string') {
        return value;
    }

    return JSON.stringify(value, null, 2);
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
];

ClassroomQuizReview.layout = {
    breadcrumbs,
};
