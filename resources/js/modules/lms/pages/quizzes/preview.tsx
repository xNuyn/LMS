import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    ListChecks,
    Pencil,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { QuestionStimulusMedia } from '@/modules/lms/components/assessment/question-stimulus-media';
import { LmsEmptyState, LmsStatusBadge } from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Checkbox } from '@/shared/components/ui/checkbox';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { edit as quizzesEdit, show as quizzesShow } from '@/routes/lms/quizzes';
import type {
    QuizDetail,
    QuizPageCan,
    QuizPreviewItem,
    QuizPreviewRuntime,
    QuizPreviewState,
} from '@/modules/lms/types';
import type { ReactNode } from 'react';

type AnswerPayload = Record<string, unknown>;

type Props = {
    quiz: QuizDetail;
    previewQuiz: QuizPreviewRuntime;
    previewState: QuizPreviewState;
    can: QuizPageCan;
    preview: boolean;
};

export default function QuizPreview({
    can,
    previewQuiz,
    previewState,
    quiz,
}: Props) {
    const { t } = useTranslation();
    const orderedItems = useMemo(
        () => sortPreviewItems(previewQuiz.items, previewQuiz.sections),
        [previewQuiz.items, previewQuiz.sections],
    );
    const [drafts, setDrafts] = useState<Record<string, AnswerPayload>>({});
    const answeredCount = orderedItems.filter((item) =>
        hasAnswer(drafts[item.id]),
    ).length;

    const updateDraft = (itemId: string, answer: AnswerPayload) => {
        setDrafts((current) => ({ ...current, [itemId]: answer }));
    };

    return (
        <>
            <Head title={`${quiz.title} ${t('head_suffix')}`} />
            <div className="grid gap-6 p-4 md:p-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <section className="space-y-5">
                    <Header can={can} quiz={quiz} />
                    <PreviewStatePanel state={previewState} />

                    {orderedItems.length === 0 ? (
                        <LmsEmptyState title={t('empty.items')} />
                    ) : (
                        <div className="space-y-4">
                            {orderedItems.map((item, index) => (
                                <article
                                    key={item.id}
                                    className="rounded-lg border bg-background p-5"
                                >
                                    <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
                                        <div className="space-y-1">
                                            <p className="text-sm font-medium text-muted-foreground">
                                                {t('question', {
                                                    number: index + 1,
                                                })}
                                            </p>
                                            <h2 className="text-base leading-7 font-semibold">
                                                {item.question_snapshot
                                                    .prompt_md ??
                                                    t('untitled_question')}
                                            </h2>
                                            <QuestionStimulusMedia
                                                stimulus={
                                                    item.question_snapshot
                                                        .stimulus_json
                                                }
                                            />
                                        </div>
                                        <Badge variant="secondary">
                                            {t('points', {
                                                points: item.points ?? 1,
                                            })}
                                        </Badge>
                                    </div>
                                    <AnswerPreviewInput
                                        item={item}
                                        value={drafts[item.id] ?? {}}
                                        onChange={(answer) =>
                                            updateDraft(item.id, answer)
                                        }
                                    />
                                </article>
                            ))}
                        </div>
                    )}
                </section>

                <aside className="space-y-4 xl:sticky xl:top-24 xl:h-fit">
                    <SidePanel
                        icon={<ListChecks className="size-5" />}
                        title={t('progress.title')}
                    >
                        <div className="space-y-3">
                            <p className="text-sm text-muted-foreground">
                                {t('progress.description', {
                                    answered: answeredCount,
                                    total: orderedItems.length,
                                })}
                            </p>
                            <div className="h-2 overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full bg-primary"
                                    style={{
                                        width: `${orderedItems.length === 0 ? 0 : (answeredCount / orderedItems.length) * 100}%`,
                                    }}
                                />
                            </div>
                        </div>
                    </SidePanel>

                    <SidePanel title={t('settings.title')}>
                        <dl className="grid gap-3 text-sm">
                            <Meta
                                label={t('labels.time_limit')}
                                value={String(
                                    previewQuiz.settings?.time_limit_minutes ??
                                        t('values.empty'),
                                )}
                            />
                            <Meta
                                label={t('labels.attempt_limit')}
                                value={String(
                                    previewQuiz.settings?.attempt_limit ??
                                        t('values.empty'),
                                )}
                            />
                            <Meta
                                label={t('labels.pass_score')}
                                value={String(
                                    previewQuiz.settings?.pass_score ??
                                        t('values.empty'),
                                )}
                            />
                        </dl>
                    </SidePanel>
                </aside>
            </div>
        </>
    );
}

function sortPreviewItems(
    items: QuizPreviewItem[],
    sections: QuizPreviewRuntime['sections'],
) {
    const sectionOrder = new Map(
        sections.map((section) => [section.id, section.display_order]),
    );

    return [...items].sort((left, right) => {
        const leftSectionOrder =
            left.section_id === null
                ? Number.MAX_SAFE_INTEGER
                : (sectionOrder.get(left.section_id) ??
                  Number.MAX_SAFE_INTEGER);
        const rightSectionOrder =
            right.section_id === null
                ? Number.MAX_SAFE_INTEGER
                : (sectionOrder.get(right.section_id) ??
                  Number.MAX_SAFE_INTEGER);

        if (leftSectionOrder !== rightSectionOrder) {
            return leftSectionOrder - rightSectionOrder;
        }

        if (left.display_order !== right.display_order) {
            return left.display_order - right.display_order;
        }

        return left.id.localeCompare(right.id);
    });
}

function Header({ can, quiz }: { can: QuizPageCan; quiz: QuizDetail }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div className="max-w-3xl space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant="outline" className="rounded-md">
                        {t('badge')}
                    </Badge>
                    <LmsStatusBadge status={quiz.status} />
                </div>
                <h1 className="text-2xl font-semibold tracking-normal">
                    {quiz.title}
                </h1>
                <p className="text-sm leading-6 text-muted-foreground">
                    {quiz.description ?? t('fallback_description')}
                </p>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button asChild variant="outline">
                    <Link href={quizzesShow(quiz.id)}>
                        <ArrowLeft className="size-4" />
                        {t('actions.back')}
                    </Link>
                </Button>
                {can.updateThisQuiz ? (
                    <Button asChild variant="outline">
                        <Link href={quizzesEdit(quiz.id)}>
                            <Pencil className="size-4" />
                            {t('actions.edit')}
                        </Link>
                    </Button>
                ) : null}
            </div>
        </div>
    );
}

function PreviewStatePanel({ state }: { state: QuizPreviewState }) {
    const { t } = useTranslation();
    const issues = [
        state.missingSections ? t('state.missing_sections') : null,
        state.missingItems ? t('state.missing_items') : null,
        state.missingQuestionSnapshots
            ? t('state.missing_question_snapshots')
            : null,
    ].filter((issue): issue is string => issue !== null);

    return (
        <div className="rounded-lg border bg-background p-4">
            <div className="flex items-start gap-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                    {state.isReady ? (
                        <CheckCircle2 className="size-5" />
                    ) : (
                        <AlertTriangle className="size-5" />
                    )}
                </span>
                <div className="space-y-2">
                    <h2 className="text-base font-semibold">
                        {state.isReady
                            ? t('state.ready_title')
                            : t('state.blocked_title')}
                    </h2>
                    <div className="flex flex-wrap gap-2">
                        {(issues.length > 0 ? issues : [t('state.ready')]).map(
                            (issue) => (
                                <Badge key={issue} variant="secondary">
                                    {issue}
                                </Badge>
                            ),
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

function AnswerPreviewInput({
    item,
    onChange,
    value,
}: {
    item: QuizPreviewItem;
    value: AnswerPayload;
    onChange: (answer: AnswerPayload) => void;
}) {
    const { t } = useTranslation();
    const questionType = item.question_snapshot.question_type ?? 'short_answer';
    const choices = item.question_snapshot.choices_json ?? [];

    if (Object.keys(item.question_snapshot).length === 0) {
        return <LmsEmptyState size="compact" title={t('empty.snapshot')} />;
    }

    if (questionType === 'single_choice' || questionType === 'listening') {
        return (
            <div className="grid gap-2">
                {choices.map((choice) => (
                    <Button
                        key={choice.key}
                        type="button"
                        variant={
                            value.key === choice.key ? 'default' : 'outline'
                        }
                        className="justify-start"
                        onClick={() => onChange({ key: choice.key })}
                    >
                        {choice.text}
                    </Button>
                ))}
            </div>
        );
    }

    if (questionType === 'multiple_choice') {
        const selected = Array.isArray(value.keys) ? value.keys : [];

        return (
            <div className="grid gap-3">
                {choices.map((choice) => (
                    <label
                        key={choice.key}
                        className="flex items-center gap-3 rounded-lg border border-border p-3"
                    >
                        <Checkbox
                            checked={selected.includes(choice.key)}
                            onCheckedChange={(checked) => {
                                const next = checked
                                    ? [...selected, choice.key]
                                    : selected.filter(
                                          (key) => key !== choice.key,
                                      );

                                onChange({ keys: next });
                            }}
                        />
                        <span>{choice.text}</span>
                    </label>
                ))}
            </div>
        );
    }

    return (
        <Textarea
            value={(value.text as string | undefined) ?? ''}
            onChange={(event) => onChange({ text: event.target.value })}
            rows={5}
        />
    );
}

function SidePanel({
    children,
    icon,
    title,
}: {
    children: ReactNode;
    icon?: ReactNode;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background p-4">
            <div className="mb-3 flex items-center gap-2 font-medium">
                {icon}
                {title}
            </div>
            {children}
        </section>
    );
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-1">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="break-words">{value}</dd>
        </div>
    );
}

function hasAnswer(answer: AnswerPayload | undefined): boolean {
    if (!answer) {
        return false;
    }

    return Object.values(answer).some((value) => {
        if (Array.isArray(value)) {
            return value.length > 0;
        }

        return value !== null && value !== undefined && value !== '';
    });
}
