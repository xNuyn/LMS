import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, EyeOff, MessageSquareText, XCircle } from 'lucide-react';
import {
    StudentPageHeader,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import type { BreadcrumbItem } from '@/shared/types';

type QuizResultProps = {
    attemptId: string;
    status: string;
    resultVisible: boolean;
    score?: string | number | null;
    maxScore?: string | number | null;
    passed?: boolean | null;
    teacherFeedback?: string | null;
    reviewPolicy: {
        showCorrectAnswers: boolean;
        showExplanations: boolean;
        showTeacherFeedback: boolean;
    };
    canRetake: boolean;
    backUrl: string;
    retakeUrl?: string | null;
    answers: Array<{
        itemId?: string | null;
        questionType: string;
        prompt?: string | null;
        choices?: QuizChoice[];
        answer?: unknown;
        isCorrect?: boolean | null;
        score?: string | number | null;
        maxScore?: string | number | null;
        correctAnswer?: unknown;
        explanation?: string | null;
        teacherFeedback?: string | null;
    }>;
};

type QuizChoice = {
    key: string;
    text: string;
};

export default function StudentQuizResult({
    answers,
    maxScore,
    passed,
    resultVisible,
    reviewPolicy,
    score,
    status,
    teacherFeedback,
    canRetake,
    backUrl,
    retakeUrl,
}: QuizResultProps) {
    const { t } = useTranslation();
    const policyShown = t('review_policy.shown');
    const policyHidden = t('review_policy.hidden');

    return (
        <>
            <Head title={t('head')} />
            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-start 2xl:gap-8">
                <section className="space-y-5">
                    <StudentPageHeader
                        eyebrow={t('eyebrow')}
                        title={
                            resultVisible
                                ? t('available_title')
                                : t('hidden_title')
                        }
                        badge={
                            <Badge variant="outline">
                                {studentLabel(t, 'status', status)}
                            </Badge>
                        }
                        description={
                            resultVisible
                                ? t('available_description')
                                : t('hidden_description')
                        }
                    />

                    {resultVisible ? (
                        <div className="rounded-lg border border-[var(--student-border)] bg-card p-6 shadow-sm">
                            <p className="text-sm font-medium text-muted-foreground">
                                {t('score')}
                            </p>
                            <div className="mt-2 flex flex-wrap items-end gap-3">
                                <span className="text-4xl font-semibold">
                                    {score ?? '-'}
                                </span>
                                <span className="pb-1 text-muted-foreground">
                                    / {maxScore ?? '-'}
                                </span>
                                {passed !== null ? (
                                    <Badge
                                        variant={
                                            passed ? 'default' : 'destructive'
                                        }
                                    >
                                        {passed
                                            ? t('passed')
                                            : t('needs_review')}
                                    </Badge>
                                ) : null}
                            </div>
                        </div>
                    ) : (
                        <div className="rounded-lg border border-[var(--student-border)] bg-card p-6 shadow-sm">
                            <div className="flex items-center gap-3 text-muted-foreground">
                                <EyeOff className="size-5" />
                                <p>{t('hidden_notice')}</p>
                            </div>
                        </div>
                    )}

                    {resultVisible &&
                    reviewPolicy.showTeacherFeedback &&
                    teacherFeedback ? (
                        <div className="rounded-lg border border-[var(--student-border)] bg-card p-6 shadow-sm">
                            <p className="text-sm font-medium text-muted-foreground">
                                {t('teacher_feedback')}
                            </p>
                            <p className="mt-2 text-sm leading-6 whitespace-pre-line">
                                {teacherFeedback}
                            </p>
                        </div>
                    ) : null}

                    {resultVisible ? (
                        <div className="space-y-4">
                            {answers.map((answer, index) => (
                                <article
                                    key={answer.itemId ?? index}
                                    className="rounded-lg border border-[var(--student-border)] bg-card p-5 shadow-sm"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-medium text-muted-foreground">
                                                {t('question', {
                                                    number: index + 1,
                                                })}
                                            </p>
                                            {answer.prompt ? (
                                                <h2 className="mt-1 text-base leading-7 font-semibold text-foreground">
                                                    {answer.prompt}
                                                </h2>
                                            ) : null}
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {studentLabel(
                                                    t,
                                                    'question_type',
                                                    answer.questionType,
                                                )}
                                            </p>
                                        </div>
                                        {answer.isCorrect !== null ? (
                                            <Badge
                                                variant={
                                                    answer.isCorrect
                                                        ? 'default'
                                                        : 'destructive'
                                                }
                                            >
                                                {answer.isCorrect ? (
                                                    <CheckCircle2 className="size-3.5" />
                                                ) : (
                                                    <XCircle className="size-3.5" />
                                                )}
                                                {answer.score ?? '-'} /{' '}
                                                {answer.maxScore ?? '-'}
                                            </Badge>
                                        ) : null}
                                    </div>

                                    <dl className="mt-4 grid gap-3 text-sm">
                                        <ResultRow
                                            label={t('your_answer')}
                                            value={answer.answer}
                                            choices={answer.choices ?? []}
                                        />
                                        {reviewPolicy.showCorrectAnswers ? (
                                            <ResultRow
                                                label={t('correct_answer')}
                                                value={answer.correctAnswer}
                                                choices={answer.choices ?? []}
                                            />
                                        ) : null}
                                        {reviewPolicy.showExplanations &&
                                        answer.explanation ? (
                                            <ResultRow
                                                label={t('explanation')}
                                                value={answer.explanation}
                                            />
                                        ) : null}
                                        {reviewPolicy.showTeacherFeedback &&
                                        answer.teacherFeedback ? (
                                            <ResultRow
                                                label={t('teacher_feedback')}
                                                value={answer.teacherFeedback}
                                            />
                                        ) : null}
                                    </dl>
                                </article>
                            ))}
                        </div>
                    ) : null}
                </section>

                <aside className="space-y-6 xl:sticky xl:top-24 xl:h-fit">
                    <StudentSidePanel
                        icon={<MessageSquareText className="size-5" />}
                        title={t('review_policy.title')}
                        description={
                            resultVisible
                                ? t('review_policy.released')
                                : t('review_policy.restricted')
                        }
                    >
                        <div className="grid gap-2 text-sm text-muted-foreground">
                            <p>
                                {t('review_policy.correct_answers', {
                                    state: reviewPolicy.showCorrectAnswers
                                        ? policyShown
                                        : policyHidden,
                                })}
                            </p>
                            <p>
                                {t('review_policy.explanations', {
                                    state: reviewPolicy.showExplanations
                                        ? policyShown
                                        : policyHidden,
                                })}
                            </p>
                            <p>
                                {t('review_policy.teacher_feedback', {
                                    state: reviewPolicy.showTeacherFeedback
                                        ? policyShown
                                        : policyHidden,
                                })}
                            </p>
                        </div>
                    </StudentSidePanel>
                    <div className="flex flex-col gap-3">
                        {backUrl ? (
                            <Button asChild variant="outline">
                                <Link href={backUrl}>{t('actions.back')}</Link>
                            </Button>
                        ) : null}
                        {canRetake && retakeUrl ? (
                            <Button asChild variant="default">
                                <Link href={retakeUrl}>
                                    {t('actions.retake')}
                                </Link>
                            </Button>
                        ) : null}
                    </div>
                </aside>
            </div>
        </>
    );
}

function ResultRow({
    choices,
    label,
    value,
}: {
    choices?: QuizChoice[];
    label: string;
    value: unknown;
}) {
    return (
        <div className="rounded-lg bg-muted/50 p-3">
            <dt className="font-medium">{label}</dt>
            <dd className="mt-1 break-words text-muted-foreground">
                {formatValue(value, choices ?? [])}
            </dd>
        </div>
    );
}

function formatValue(value: unknown, choices: QuizChoice[] = []): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    if (
        typeof value === 'string' ||
        typeof value === 'number' ||
        typeof value === 'boolean'
    ) {
        const choice = choiceText(String(value), choices);

        if (choice) {
            return choice;
        }

        return String(value);
    }

    if (Array.isArray(value)) {
        return formatList(value, choices);
    }

    if (isRecord(value)) {
        if (typeof value.key === 'string') {
            return choiceText(value.key, choices) ?? value.key;
        }

        if (Array.isArray(value.keys)) {
            return formatList(value.keys, choices);
        }

        if (typeof value.text === 'string') {
            return value.text === '' ? '-' : value.text;
        }

        if (Array.isArray(value.accepted)) {
            return formatList(value.accepted, choices);
        }

        if (Array.isArray(value.order)) {
            return formatList(value.order, choices);
        }

        if (typeof value.value === 'boolean') {
            return (
                choiceText(String(value.value), choices) ?? String(value.value)
            );
        }

        if (Array.isArray(value.pairs)) {
            const pairs = value.pairs
                .filter(Array.isArray)
                .map((pair) =>
                    pair.map((item) => formatValue(item, choices)).join(' -> '),
                )
                .filter((pair) => pair !== '');

            return pairs.length > 0 ? pairs.join(', ') : '-';
        }
    }

    return JSON.stringify(value);
}

function formatList(values: unknown[], choices: QuizChoice[]): string {
    const formatted = values
        .map((item) => formatValue(item, choices))
        .filter((item) => item !== '-');

    return formatted.length > 0 ? formatted.join(', ') : '-';
}

function choiceText(key: string, choices: QuizChoice[]): string | undefined {
    return choices.find((choice) => choice.key === key)?.text;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Quiz result', href: '#' }];

StudentQuizResult.layout = { breadcrumbs };
