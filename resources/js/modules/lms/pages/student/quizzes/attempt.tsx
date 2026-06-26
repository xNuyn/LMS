import { Head, router } from '@inertiajs/react';
import { Clock3, ListChecks, Map, Save, Send } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
import { QuestionStimulusMedia } from '@/modules/lms/components/assessment/question-stimulus-media';
import {
    StudentPageHeader,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Checkbox } from '@/shared/components/ui/checkbox';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { cn } from '@/shared/lib/utils';
import { submit as submitAttempt } from '@/routes/lms/student/quiz-attempts';
import { update as saveAnswers } from '@/routes/lms/student/quiz-attempts/answers';
import type { BreadcrumbItem } from '@/shared/types';

type AnswerPayload = Record<string, unknown>;

type AttemptProps = {
    attempt: {
        id: string;
        attemptNo: number;
        status: string;
        expiresAt?: string | null;
        lastSavedAt?: string | null;
        questionOrder?: string[];
    };
    settings: {
        timeLimitMinutes?: number | null;
        attemptLimit?: number | null;
    };
    quiz: {
        quiz?: { title?: string; description?: string | null };
        items?: QuizItem[];
    };
    answers: Record<
        string,
        {
            answer?: AnswerPayload | null;
            isAnswered?: boolean;
            saveSequence?: number;
        }
    >;
};

type QuizItem = {
    id: string;
    display_order?: number;
    points?: number;
    question_snapshot?: {
        question_type?: string;
        prompt_md?: string;
        choices_json?: Array<{ key: string; text: string }>;
        stimulus_json?: unknown;
    };
};

export default function StudentQuizAttempt({
    answers,
    attempt,
    quiz,
    settings,
}: AttemptProps) {
    const { locale, t } = useTranslation();
    const { remainingSeconds, isExpired } = useCountdown(attempt.expiresAt);
    const timingStage = getTimingStage(
        remainingSeconds,
        settings.timeLimitMinutes,
        isExpired,
    );
    const isSubmittingRef = useRef(false);
    const [hasFinalized, setHasFinalized] = useState(false);
    const hasFinalizedRef = useRef(false);
    const isAutoSubmittingRef = useRef(false);
    const pendingAutoSubmitRef = useRef(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const isSavingRef = useRef(false);
    const isExpiredRef = useRef(isExpired);

    // Answers are locked when expired, finalizing, or submitting.
    // isSaving (manual save) does NOT lock answers — user is just persisting current state.
    const isAnswerEditingLocked = isExpired || isSubmitting || hasFinalized;
    const isSubmitDisabled = isSaving || isSubmitting || hasFinalized;

    const orderedItems = useMemo(() => {
        const items = quiz.items ?? [];
        const order = attempt.questionOrder ?? [];

        return [...items].sort((left, right) => {
            const leftIndex = order.indexOf(left.id);
            const rightIndex = order.indexOf(right.id);

            if (leftIndex !== -1 && rightIndex !== -1) {
                return leftIndex - rightIndex;
            }

            return (left.display_order ?? 0) - (right.display_order ?? 0);
        });
    }, [attempt.questionOrder, quiz.items]);
    const [drafts, setDrafts] = useState<Record<string, AnswerPayload>>(() =>
        Object.fromEntries(
            Object.entries(answers).map(([itemId, value]) => [
                itemId,
                (value.answer ?? {}) as AnswerPayload,
            ]),
        ),
    );
    const [saveSequence, setSaveSequence] = useState(
        Math.max(
            0,
            ...Object.values(answers).map((answer) => answer.saveSequence ?? 0),
        ),
    );
    const draftsRef = useRef(drafts);
    const saveSequenceRef = useRef(saveSequence);
    const hasUnsavedChangesRef = useRef(false);
    const [savedAnswers, setSavedAnswers] = useState<Record<string, boolean>>(
        () =>
            Object.fromEntries(
                Object.entries(answers).map(([itemId, value]) => [
                    itemId,
                    value.isAnswered === true,
                ]),
            ),
    );
    const [hasUnsavedChanges, setHasUnsavedChanges] = useState(false);
    const [activeQuestionId, setActiveQuestionId] = useState<string | null>(
        null,
    );

    const isSaveDisabled =
        isSaving ||
        isExpired ||
        isSubmitting ||
        hasFinalized ||
        !hasUnsavedChanges;

    const answeredCount = orderedItems.filter((item) =>
        hasAnswer(drafts[item.id]),
    ).length;

    useEffect(() => {
        isExpiredRef.current = isExpired;
    }, [isExpired]);

    const updateDraft = (itemId: string, answer: AnswerPayload) => {
        if (isAnswerEditingLocked) {
            return;
        }

        setDrafts((current) => {
            const next = { ...current, [itemId]: answer };

            draftsRef.current = next;

            return next;
        });
        hasUnsavedChangesRef.current = true;
        setHasUnsavedChanges(true);
        setSavedAnswers((current) => ({
            ...current,
            [itemId]: false,
        }));
    };

    const saveDrafts = async (options?: { isAutoSubmit?: boolean }) => {
        // During auto-submit, bypass expired check (backend enforces grace period).
        // During manual submit, only block if already finalized.
        if (
            !options?.isAutoSubmit &&
            (isExpiredRef.current || hasFinalizedRef.current)
        ) {
            return false;
        }

        if (!hasUnsavedChangesRef.current) {
            return true;
        }

        const draftSnapshot = draftsRef.current;
        const nextSequence = saveSequenceRef.current + 1;
        const payload = {
            answers: draftSnapshot,
            save_sequence: nextSequence,
        };

        const response = await fetch(saveAnswers(attempt.id).url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN':
                    document.head
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content') || '',
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            const message = await extractSaveDraftErrorMessage(response);

            throw new Error(message);
        }

        saveSequenceRef.current = Math.max(
            saveSequenceRef.current,
            nextSequence,
        );
        setSaveSequence((current) => Math.max(current, nextSequence));
        setSavedAnswers((prev) => {
            const next = { ...prev };
            const currentDrafts = draftsRef.current;

            for (const [id, answer] of Object.entries(draftSnapshot)) {
                if (answersEqual(currentDrafts[id], answer)) {
                    next[id] = hasAnswer(answer);
                }
            }

            return next;
        });

        if (answerDraftsEqual(draftsRef.current, draftSnapshot)) {
            hasUnsavedChangesRef.current = false;
            setHasUnsavedChanges(false);
        }

        return true;
    };

    const handleManualSave = async () => {
        if (isSaving || isSubmitting || hasFinalized || isExpired) {
            return;
        }

        isSavingRef.current = true;
        setIsSaving(true);

        try {
            await saveDrafts();
        } catch (err) {
            toast.error(
                err instanceof Error
                    ? err.message
                    : t('errors.save_drafts_failed', {
                          fallback: 'Failed to save drafts. Please try again.',
                      }),
            );
        } finally {
            isSavingRef.current = false;
            setIsSaving(false);
            flushPendingAutoSubmit();
        }
    };

    const submit = async (options?: { isAutoSubmit?: boolean }) => {
        if (isSubmittingRef.current || hasFinalizedRef.current) {
            return;
        }

        isSubmittingRef.current = true;
        setIsSubmitting(true);

        try {
            if (hasUnsavedChangesRef.current) {
                await saveDrafts({ isAutoSubmit: options?.isAutoSubmit });
            }
        } catch (err) {
            const isManualBeforeExpiry =
                !options?.isAutoSubmit && !isExpiredRef.current;

            if (isManualBeforeExpiry) {
                // Save failed before expiry — do NOT submit to avoid losing unsaved answers.
                // Show the exact backend error so the user knows what went wrong.
                isSubmittingRef.current = false;
                setIsSubmitting(false);
                toast.error(
                    err instanceof Error
                        ? err.message
                        : t('errors.save_drafts_failed', {
                              fallback:
                                  'Failed to save drafts. Please try again.',
                          }),
                );

                return;
            }

            // Expired / auto-submit: save failure is tolerated — proceed to finalize.
        }

        router.post(
            submitAttempt(attempt.id).url,
            { time_spent_seconds: null },
            {
                preserveScroll: true,
                replace: true,
                onSuccess: () => {
                    hasFinalizedRef.current = true;
                    setHasFinalized(true);
                },
                onFinish: () => {
                    isSubmittingRef.current = false;
                    setIsSubmitting(false);

                    if (options?.isAutoSubmit) {
                        isAutoSubmittingRef.current = false;
                    }

                    flushPendingAutoSubmit();
                },
            },
        );
    };

    const requestAutoSubmit = () => {
        if (
            !isExpiredRef.current ||
            hasFinalizedRef.current ||
            isAutoSubmittingRef.current
        ) {
            pendingAutoSubmitRef.current = false;

            return;
        }

        if (isSubmittingRef.current || isSavingRef.current) {
            pendingAutoSubmitRef.current = true;

            return;
        }

        pendingAutoSubmitRef.current = false;
        isAutoSubmittingRef.current = true;
        void submit({ isAutoSubmit: true });
    };

    const flushPendingAutoSubmit = () => {
        if (!pendingAutoSubmitRef.current) {
            return;
        }

        requestAutoSubmit();
    };

    // Auto-submit when time expires
    useEffect(() => {
        if (!isExpired) {
            return;
        }

        requestAutoSubmit();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isExpired, attempt.id]);

    return (
        <>
            <Head title={quiz.quiz?.title ?? t('head')} />
            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-start 2xl:gap-8">
                <section className="space-y-5">
                    <StudentPageHeader
                        eyebrow={t('eyebrow')}
                        title={quiz.quiz?.title ?? t('fallback_title')}
                        badge={
                            <Badge variant="outline">
                                {studentLabel(t, 'status', attempt.status)}
                            </Badge>
                        }
                        description={
                            quiz.quiz?.description ?? t('fallback_description')
                        }
                        actions={
                            <Button
                                onClick={handleManualSave}
                                disabled={isSaveDisabled}
                            >
                                <Save className="size-4" />
                                {t('actions.save')}
                            </Button>
                        }
                    />

                    <div className="space-y-4">
                        {orderedItems.map((item, index) => (
                            <article
                                key={item.id}
                                id={`question-${item.id}`}
                                className={cn(
                                    'scroll-mt-24 rounded-lg border border-[var(--student-border)] bg-card p-5 shadow-sm transition-[border-color,box-shadow]',
                                    activeQuestionId === item.id &&
                                        'border-[var(--student-focus)] ring-2 ring-[var(--student-focus)]/20',
                                )}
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
                                                ?.prompt_md ??
                                                t('untitled_question')}
                                        </h2>
                                        <QuestionStimulusMedia
                                            stimulus={
                                                item.question_snapshot
                                                    ?.stimulus_json
                                            }
                                        />
                                    </div>
                                    <Badge variant="secondary">
                                        {t('points', {
                                            points: item.points ?? 1,
                                        })}
                                    </Badge>
                                </div>
                                <AnswerInput
                                    item={item}
                                    value={drafts[item.id] ?? {}}
                                    disabled={isAnswerEditingLocked}
                                    onChange={(answer) =>
                                        updateDraft(item.id, answer)
                                    }
                                />
                            </article>
                        ))}
                    </div>
                </section>

                <aside className="space-y-6 xl:sticky xl:top-24 xl:h-fit">
                    <StudentSidePanel
                        icon={
                            <Clock3
                                className={cn('size-5', timingStage.iconClass)}
                            />
                        }
                        title={t('timing.title')}
                        description={
                            attempt.expiresAt
                                ? t('timing.ends_at', {
                                      time: formatDateTime(
                                          attempt.expiresAt,
                                          locale,
                                      ),
                                  })
                                : t('timing.no_limit')
                        }
                    >
                        <div className="space-y-3">
                            {attempt.expiresAt ? (
                                <div className="space-y-3">
                                    <div
                                        className={cn(
                                            'rounded-md border px-3 py-2',
                                            timingStage.surfaceClass,
                                            timingStage.shouldPulse &&
                                                'motion-safe:animate-pulse',
                                        )}
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <span
                                                className={cn(
                                                    'text-[0.68rem] font-medium uppercase opacity-75',
                                                    timingStage.textClass,
                                                )}
                                            >
                                                {t(timingStage.labelKey, {
                                                    fallback:
                                                        timingStage.labelFallback,
                                                })}
                                            </span>
                                            <span
                                                className={cn(
                                                    'rounded-full px-1.5 py-0.5 text-[0.68rem] font-medium opacity-80',
                                                    timingStage.badgeClass,
                                                )}
                                            >
                                                {Math.round(
                                                    timingStage.remainingRatio *
                                                        100,
                                                )}
                                                %
                                            </span>
                                        </div>
                                        <div
                                            className={cn(
                                                'mt-2 h-1.5 overflow-hidden rounded-full',
                                                timingStage.trackClass,
                                            )}
                                        >
                                            <div
                                                className={cn(
                                                    'h-full rounded-full transition-all duration-500',
                                                    timingStage.barClass,
                                                )}
                                                style={{
                                                    width: `${timingStage.remainingRatio * 100}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                    <div
                                        className={cn(
                                            'text-center text-3xl font-bold tabular-nums',
                                            timingStage.textClass,
                                        )}
                                    >
                                        {formatCountdown(remainingSeconds)}
                                    </div>
                                </div>
                            ) : null}

                            {isExpired && isSubmitting ? (
                                <p className="text-center text-sm font-medium text-red-500">
                                    {t('countdown.submitting', {
                                        fallback: 'Auto-submitting...',
                                    })}
                                </p>
                            ) : null}

                            {isExpired && !isSubmitting ? (
                                <p className="text-center text-sm font-medium text-red-500">
                                    {t('countdown.expired', {
                                        fallback: 'Time expired',
                                    })}
                                </p>
                            ) : null}

                            <div className="space-y-2 text-sm text-muted-foreground">
                                <p>
                                    {settings.timeLimitMinutes
                                        ? t('timing.time_limit', {
                                              minutes:
                                                  settings.timeLimitMinutes,
                                          })
                                        : t('timing.no_limit')}
                                </p>
                                <p>
                                    {settings.attemptLimit
                                        ? t('timing.attempt_limit', {
                                              attempt: attempt.attemptNo,
                                              limit: settings.attemptLimit,
                                          })
                                        : t('timing.attempt_unlimited', {
                                              attempt: attempt.attemptNo,
                                          })}
                                </p>
                                <p>
                                    {t('timing.last_saved', {
                                        time:
                                            attempt.lastSavedAt !== null &&
                                            attempt.lastSavedAt !== undefined
                                                ? formatDateTime(
                                                      attempt.lastSavedAt,
                                                      locale,
                                                  )
                                                : t('timing.not_saved'),
                                    })}
                                </p>
                            </div>
                        </div>
                    </StudentSidePanel>

                    <StudentSidePanel
                        icon={<ListChecks className="size-5" />}
                        title={t('progress.title')}
                        description={t('progress.description', {
                            answered: answeredCount,
                            total: orderedItems.length,
                        })}
                    >
                        <div className="space-y-3">
                            <div className="h-2 overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full bg-[var(--student-learning)]"
                                    style={{
                                        width: `${orderedItems.length === 0 ? 0 : (answeredCount / orderedItems.length) * 100}%`,
                                    }}
                                />
                            </div>
                            <div className="mt-2 space-y-2">
                                <Button
                                    variant="outline"
                                    className="w-full"
                                    onClick={handleManualSave}
                                    disabled={isSaveDisabled}
                                >
                                    <Save className="size-4" />
                                    {t('actions.save')}
                                </Button>
                                <Button
                                    className="w-full"
                                    onClick={() => submit()}
                                    disabled={isSubmitDisabled}
                                >
                                    <Send className="size-4" />
                                    {isSubmitting
                                        ? t('actions.submitting', {
                                              fallback: 'Submitting...',
                                          })
                                        : t('actions.submit')}
                                </Button>
                            </div>
                        </div>
                    </StudentSidePanel>

                    <StudentSidePanel
                        icon={<Map className="size-5" />}
                        title={t('navigation.title', {
                            fallback: 'Question Map',
                        })}
                        description={t('navigation.description', {
                            fallback: 'Click to jump to a question',
                        })}
                    >
                        <div className="space-y-3">
                            <div className="flex flex-wrap content-start gap-1.5">
                                {orderedItems.map((item, index) => {
                                    const answered = hasAnswer(drafts[item.id]);
                                    const isSaved =
                                        savedAnswers[item.id] === true;

                                    return (
                                        <button
                                            key={item.id}
                                            type="button"
                                            aria-current={
                                                activeQuestionId === item.id
                                                    ? 'true'
                                                    : undefined
                                            }
                                            onClick={() => {
                                                setActiveQuestionId(item.id);

                                                document
                                                    .getElementById(
                                                        `question-${item.id}`,
                                                    )
                                                    ?.scrollIntoView({
                                                        behavior: 'smooth',
                                                        block: 'center',
                                                    });
                                            }}
                                            className={cn(
                                                'flex size-7 shrink-0 items-center justify-center rounded-md border text-xs font-medium tabular-nums transition-[background-color,border-color,box-shadow,color,transform] hover:scale-105 hover:ring-2 hover:ring-[var(--student-focus)]/20 focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none active:scale-95',
                                                answered &&
                                                    isSaved &&
                                                    'border-emerald-500/50 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
                                                answered &&
                                                    !isSaved &&
                                                    'border-amber-500/50 bg-amber-500/10 text-amber-700 dark:text-amber-400',
                                                !answered &&
                                                    'border-border bg-muted/50 text-muted-foreground',
                                                activeQuestionId === item.id &&
                                                    'border-[var(--student-focus)] ring-2 ring-[var(--student-focus)]/30',
                                            )}
                                        >
                                            {index + 1}
                                        </button>
                                    );
                                })}
                            </div>
                            <div className="flex flex-wrap gap-x-3 gap-y-1.5 text-xs text-muted-foreground">
                                <span className="flex items-center gap-1.5">
                                    <span className="size-2.5 rounded-sm bg-emerald-500/30" />
                                    {t('navigation.saved', {
                                        fallback: 'Saved',
                                    })}
                                </span>
                                <span className="flex items-center gap-1.5">
                                    <span className="size-2.5 rounded-sm bg-amber-500/30" />
                                    {t('navigation.unsaved', {
                                        fallback: 'Unsaved',
                                    })}
                                </span>
                                <span className="flex items-center gap-1.5">
                                    <span className="size-2.5 rounded-sm bg-muted" />
                                    {t('navigation.unanswered', {
                                        fallback: 'Unanswered',
                                    })}
                                </span>
                            </div>
                        </div>
                    </StudentSidePanel>
                </aside>
            </div>
        </>
    );
}

function AnswerInput({
    disabled,
    item,
    onChange,
    value,
}: {
    disabled?: boolean;
    item: QuizItem;
    value: AnswerPayload;
    onChange: (answer: AnswerPayload) => void;
}) {
    const questionType =
        item.question_snapshot?.question_type ?? 'short_answer';
    const choices = item.question_snapshot?.choices_json ?? [];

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
                        disabled={disabled}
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
                        className={cn(
                            'flex items-center gap-3 rounded-lg border border-border p-3',
                            disabled && 'pointer-events-none opacity-60',
                        )}
                    >
                        <Checkbox
                            checked={selected.includes(choice.key)}
                            disabled={disabled}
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
            disabled={disabled}
            onChange={(event) => onChange({ text: event.target.value })}
            rows={5}
        />
    );
}

function useCountdown(expiresAt: string | null | undefined) {
    const [remainingSeconds, setRemainingSeconds] = useState<number>(() => {
        if (!expiresAt) {
            return Infinity;
        }

        const targetTime = new Date(expiresAt).getTime();

        if (Number.isNaN(targetTime)) {
            return Infinity;
        }

        return Math.max(0, Math.floor((targetTime - Date.now()) / 1000));
    });

    useEffect(() => {
        if (!expiresAt) {
            return;
        }

        const targetTime = new Date(expiresAt).getTime();

        if (Number.isNaN(targetTime)) {
            return;
        }

        const tick = () => {
            const remaining = Math.max(
                0,
                Math.floor((targetTime - Date.now()) / 1000),
            );
            setRemainingSeconds(remaining);
        };

        tick();
        const interval = setInterval(tick, 1000);

        return () => clearInterval(interval);
    }, [expiresAt]);

    const isExpired = expiresAt != null && remainingSeconds <= 0;

    return { remainingSeconds, isExpired };
}

function formatCountdown(totalSeconds: number): string {
    if (!isFinite(totalSeconds) || totalSeconds <= 0) {
        return '00:00:00';
    }

    const h = Math.floor(totalSeconds / 3600);
    const m = Math.floor((totalSeconds % 3600) / 60);
    const s = totalSeconds % 60;

    return [h, m, s].map((v) => String(v).padStart(2, '0')).join(':');
}

function getTimingStage(
    remainingSeconds: number,
    timeLimitMinutes: number | null | undefined,
    isExpired: boolean,
) {
    const totalSeconds =
        typeof timeLimitMinutes === 'number' && timeLimitMinutes > 0
            ? timeLimitMinutes * 60
            : null;
    const remainingRatio =
        totalSeconds === null
            ? 1
            : Math.max(0, Math.min(1, remainingSeconds / totalSeconds));

    if (isExpired) {
        return {
            badgeClass:
                'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300',
            barClass: 'bg-red-500',
            iconClass: 'text-red-500',
            labelFallback: 'Expired',
            labelKey: 'countdown.stages.expired',
            remainingRatio: 0,
            shouldPulse: false,
            surfaceClass:
                'border-red-200/70 bg-red-50/40 dark:border-red-500/25 dark:bg-red-500/5',
            textClass: 'text-red-600 dark:text-red-300',
            trackClass: 'bg-red-100 dark:bg-red-500/20',
        };
    }

    if (remainingRatio <= 0.1) {
        return {
            badgeClass:
                'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300',
            barClass: 'bg-red-500',
            iconClass: 'text-red-500',
            labelFallback: 'Final 10%',
            labelKey: 'countdown.stages.critical',
            remainingRatio,
            shouldPulse: true,
            surfaceClass:
                'border-red-200/70 bg-red-50/40 dark:border-red-500/25 dark:bg-red-500/5',
            textClass: 'text-red-600 dark:text-red-300',
            trackClass: 'bg-red-100 dark:bg-red-500/20',
        };
    }

    if (remainingRatio <= 0.25) {
        return {
            badgeClass:
                'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
            barClass: 'bg-amber-500',
            iconClass: 'text-amber-500',
            labelFallback: 'Low time',
            labelKey: 'countdown.stages.low',
            remainingRatio,
            shouldPulse: false,
            surfaceClass:
                'border-amber-200/70 bg-amber-50/40 dark:border-amber-500/25 dark:bg-amber-500/5',
            textClass: 'text-amber-700 dark:text-amber-300',
            trackClass: 'bg-amber-100 dark:bg-amber-500/20',
        };
    }

    if (remainingRatio <= 0.5) {
        return {
            badgeClass:
                'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
            barClass: 'bg-sky-500',
            iconClass: 'text-sky-500',
            labelFallback: 'Half time',
            labelKey: 'countdown.stages.half',
            remainingRatio,
            shouldPulse: false,
            surfaceClass:
                'border-sky-200/70 bg-sky-50/40 dark:border-sky-500/25 dark:bg-sky-500/5',
            textClass: 'text-sky-700 dark:text-sky-300',
            trackClass: 'bg-sky-100 dark:bg-sky-500/20',
        };
    }

    return {
        badgeClass:
            'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        barClass: 'bg-emerald-500',
        iconClass: 'text-emerald-500',
        labelFallback: 'On track',
        labelKey: 'countdown.stages.steady',
        remainingRatio,
        shouldPulse: false,
        surfaceClass:
            'border-emerald-200/70 bg-emerald-50/40 dark:border-emerald-500/25 dark:bg-emerald-500/5',
        textClass: 'text-emerald-700 dark:text-emerald-300',
        trackClass: 'bg-emerald-100 dark:bg-emerald-500/20',
    };
}

function answerDraftsEqual(
    left: Record<string, AnswerPayload>,
    right: Record<string, AnswerPayload>,
): boolean {
    const keys = new Set([...Object.keys(left), ...Object.keys(right)]);

    for (const key of keys) {
        if (!answersEqual(left[key], right[key])) {
            return false;
        }
    }

    return true;
}

function answersEqual(left: unknown, right: unknown): boolean {
    if (Object.is(left, right)) {
        return true;
    }

    if (Array.isArray(left) || Array.isArray(right)) {
        if (!Array.isArray(left) || !Array.isArray(right)) {
            return false;
        }

        return (
            left.length === right.length &&
            left.every((value, index) => answersEqual(value, right[index]))
        );
    }

    if (isPlainRecord(left) || isPlainRecord(right)) {
        if (!isPlainRecord(left) || !isPlainRecord(right)) {
            return false;
        }

        const leftKeys = Object.keys(left).sort();
        const rightKeys = Object.keys(right).sort();

        return (
            leftKeys.length === rightKeys.length &&
            leftKeys.every(
                (key, index) =>
                    key === rightKeys[index] &&
                    answersEqual(left[key], right[key]),
            )
        );
    }

    return false;
}

function isPlainRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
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

async function extractSaveDraftErrorMessage(
    response: Response,
): Promise<string> {
    const fallback = 'Failed to save drafts. Please try again.';

    try {
        const contentType = response.headers.get('content-type') ?? '';

        if (!contentType.includes('application/json')) {
            return fallback;
        }

        const json = (await response.json()) as {
            errors?: {
                attempt?: string[];
                save_sequence?: string[];
                answers?: string[];
            };
            message?: string;
        };

        return (
            json.errors?.attempt?.[0] ??
            json.errors?.save_sequence?.[0] ??
            json.errors?.answers?.[0] ??
            json.message ??
            fallback
        );
    } catch {
        return fallback;
    }
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Quiz', href: '#' }];

StudentQuizAttempt.layout = { breadcrumbs };
