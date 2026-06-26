import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    Award,
    CheckCircle2,
    ClipboardCheck,
    HelpCircle,
    MessageSquareText,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    StudentPageHeader,
    StudentProgressRing,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { cn } from '@/shared/lib/utils';
import {
    readAll as feedbackReadAll,
    show as feedbackShow,
} from '@/routes/lms/student/feedback';
import type { BreadcrumbItem } from '@/shared/types';

type FeedbackAction =
    | 'review_and_resubmit'
    | 'review_feedback'
    | 'view_grade'
    | 'view_quiz_result';
type FeedbackFilter =
    | 'all'
    | 'graded_results'
    | 'needs_revision'
    | 'quiz_results'
    | 'teacher_feedback'
    | 'unread';

type FeedbackItem = {
    action: FeedbackAction;
    assignmentId: string;
    assignmentTitle?: string | null;
    classroomName?: string | null;
    courseTitle?: string | null;
    feedbackMd?: string | null;
    feedbackKind: 'quiz_result' | 'teacher_feedback';
    feedbackReadAt?: string | null;
    gradedAt?: string | null;
    id: string;
    itemType: 'assignment' | 'quiz';
    lessonTitle?: string | null;
    maxScore?: number | null;
    passed?: boolean | null;
    returnedAt?: string | null;
    reviewerName?: string | null;
    score?: number | null;
    scorePercent?: number | null;
    sourceType?: string | null;
    status: string;
    gradeStatus?: string | null;
};

type FeedbackSummary = {
    assignments: number;
    averageScorePercent?: number | null;
    graded: number;
    gradedResults: number;
    needsRevision: number;
    quizResults: number;
    quizzes: number;
    teacherFeedback: number;
    total: number;
    unread: number;
};

type FeedbackIndexProps = {
    can: {
        markAllRead?: boolean;
        viewFeedback: boolean;
    };
    feedback: FeedbackItem[];
    summary?: FeedbackSummary;
};

const filters: FeedbackFilter[] = [
    'all',
    'unread',
    'teacher_feedback',
    'quiz_results',
    'needs_revision',
    'graded_results',
];

export default function FeedbackIndex({
    can,
    feedback,
    summary = emptySummary(),
}: FeedbackIndexProps) {
    const { locale, t } = useTranslation();
    const [activeFilter, setActiveFilter] = useState<FeedbackFilter>('all');
    const firstUnread = feedback.find((item) => !item.feedbackReadAt) ?? null;
    const filteredFeedback = useMemo(
        () => filterFeedback(feedback, activeFilter),
        [activeFilter, feedback],
    );

    return (
        <>
            <Head title={t('head')} />
            <div className="space-y-6">
                <StudentPageHeader
                    eyebrow={t('eyebrow')}
                    title={t('title')}
                    description={t('description', {
                        graded: summary.graded,
                        gradedResults: summary.gradedResults,
                        needsRevision: summary.needsRevision,
                        total: summary.total,
                        unread: summary.unread,
                    })}
                    badge={
                        <Badge
                            className="bg-[var(--student-feedback)] text-white"
                            variant="default"
                        >
                            {t('summary.badge', {
                                total: summary.total,
                                unread: summary.unread,
                            })}
                        </Badge>
                    }
                />

                {feedback.length === 0 ? (
                    <LmsEmptyState
                        icon={<MessageSquareText />}
                        title={t('empty.title')}
                        description={t('empty.description')}
                    />
                ) : (
                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start xl:gap-8">
                        <section className="space-y-5">
                            <div className="flex flex-wrap gap-2">
                                {filters.map((filter) => (
                                    <Button
                                        key={filter}
                                        type="button"
                                        variant={
                                            activeFilter === filter
                                                ? 'default'
                                                : 'outline'
                                        }
                                        size="sm"
                                        onClick={() => setActiveFilter(filter)}
                                    >
                                        {t(`filters.${filter}`, {
                                            count: filterCount(
                                                feedback,
                                                summary,
                                                filter,
                                            ),
                                        })}
                                    </Button>
                                ))}
                            </div>

                            {filteredFeedback.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t(`empty.${activeFilter}_title`)}
                                    description={t(
                                        `empty.${activeFilter}_description`,
                                    )}
                                />
                            ) : (
                                <div className="space-y-4">
                                    {filteredFeedback.map((item) => (
                                        <FeedbackCard
                                            key={item.id}
                                            item={item}
                                            locale={locale}
                                            t={t}
                                        />
                                    ))}
                                </div>
                            )}
                        </section>

                        <aside className="space-y-6 lg:sticky lg:top-24 lg:h-fit">
                            <FeedbackSummaryPanel summary={summary} t={t} />

                            {firstUnread ? (
                                <UnreadPanel
                                    canMarkAllRead={Boolean(can.markAllRead)}
                                    firstUnread={firstUnread}
                                    summary={summary}
                                    t={t}
                                />
                            ) : (
                                <StudentSidePanel
                                    icon={<CheckCircle2 className="size-5" />}
                                    title={t('read_state.title')}
                                    description={t('read_state.description')}
                                >
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        {t('read_state.body')}
                                    </p>
                                </StudentSidePanel>
                            )}
                        </aside>
                    </div>
                )}
            </div>
        </>
    );
}

function FeedbackCard({
    item,
    locale,
    t,
}: {
    item: FeedbackItem;
    locale: string;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const isUnread = !item.feedbackReadAt;
    const ItemIcon = item.itemType === 'quiz' ? HelpCircle : ClipboardCheck;
    const content = (
        <div
            className={cn(
                'student-card h-full rounded-3xl border p-5 text-left transition-all sm:p-6',
                isUnread
                    ? 'border-[var(--student-feedback)]/60 ring-1 ring-[var(--student-feedback)]/20'
                    : 'hover:border-[var(--student-feedback)]/40',
            )}
        >
            <div className="flex flex-col gap-5 md:flex-row md:items-start">
                <span
                    className={cn(
                        'flex size-11 shrink-0 items-center justify-center rounded-2xl',
                        isUnread
                            ? 'bg-[var(--student-feedback)]/15 text-[var(--student-feedback)]'
                            : 'bg-[var(--student-learning)]/10 text-[var(--student-learning)]',
                    )}
                >
                    <ItemIcon className="size-5" />
                </span>

                <div className="min-w-0 flex-1 space-y-4">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div className="min-w-0">
                            <h2
                                className={cn(
                                    'line-clamp-2 text-base leading-6 font-semibold',
                                    isUnread && 'text-foreground',
                                )}
                            >
                                {item.assignmentTitle ?? t('fields.untitled')}
                            </h2>
                            <p className="mt-1 text-sm leading-6 text-muted-foreground">
                                {contextLine(item, t)}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Badge variant="outline">
                                {t(`types.${item.itemType}`)}
                            </Badge>
                            <Badge
                                className={
                                    isUnread
                                        ? 'bg-[var(--student-feedback)] text-white'
                                        : ''
                                }
                                variant={isUnread ? 'default' : 'outline'}
                            >
                                {isUnread
                                    ? t('badges.unread')
                                    : t('badges.read')}
                            </Badge>
                        </div>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-3">
                        <FeedbackFact
                            label={t('fields.grade')}
                            value={scoreLine(item, locale, t)}
                        />
                        <FeedbackFact
                            label={t('fields.status')}
                            value={studentLabel(t, 'status', item.status)}
                        />
                        <FeedbackFact
                            label={t('fields.reviewer')}
                            value={item.reviewerName ?? t('fields.no_reviewer')}
                        />
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <span className="text-sm text-muted-foreground">
                            {item.returnedAt
                                ? t(
                                      item.itemType === 'quiz'
                                          ? 'fields.result_at'
                                          : 'fields.returned_at',
                                      {
                                          date: formatDateTime(
                                              item.returnedAt,
                                              locale,
                                          ),
                                      },
                                  )
                                : t(
                                      item.itemType === 'quiz'
                                          ? 'fields.no_result_date'
                                          : 'fields.no_return_date',
                                  )}
                        </span>
                        <span className="inline-flex items-center gap-1 text-sm font-semibold text-[var(--student-feedback)]">
                            {t(`actions.${item.action}`)}
                            <ArrowRight className="size-4" />
                        </span>
                    </div>
                </div>
            </div>
        </div>
    );

    return (
        <Link
            href={feedbackShow(item.id)}
            className="block rounded-3xl focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:outline-none"
        >
            {content}
        </Link>
    );
}

function FeedbackFact({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-2xl border bg-[var(--student-surface)] p-3">
            <p className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                {label}
            </p>
            <p className="mt-1 text-sm font-semibold">{value}</p>
        </div>
    );
}

function FeedbackSummaryPanel({
    summary,
    t,
}: {
    summary: FeedbackSummary;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const averageScore =
        typeof summary.averageScorePercent === 'number'
            ? summary.averageScorePercent
            : null;

    return (
        <StudentSidePanel
            icon={<Award className="size-5" />}
            title={t('grade_summary.title')}
            description={t('grade_summary.description')}
        >
            <div className="space-y-5">
                {averageScore !== null ? (
                    <div className="flex justify-center">
                        <StudentProgressRing
                            value={averageScore}
                            label={t('grade_summary.average')}
                        />
                    </div>
                ) : (
                    <div className="rounded-2xl border bg-[var(--student-surface)] p-4 text-center text-sm font-semibold text-muted-foreground">
                        {t('grade_summary.no_average')}
                    </div>
                )}
                <div className="grid grid-cols-2 gap-3">
                    <SummaryMetric
                        label={t('grade_summary.returned')}
                        value={summary.total}
                    />
                    <SummaryMetric
                        label={t('grade_summary.unread')}
                        value={summary.unread}
                    />
                    <SummaryMetric
                        label={t('grade_summary.graded')}
                        value={summary.gradedResults}
                    />
                    <SummaryMetric
                        label={t('grade_summary.needs_revision')}
                        value={summary.needsRevision}
                    />
                </div>
            </div>
        </StudentSidePanel>
    );
}

function UnreadPanel({
    canMarkAllRead,
    firstUnread,
    summary,
    t,
}: {
    canMarkAllRead: boolean;
    firstUnread: FeedbackItem;
    summary: FeedbackSummary;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    return (
        <StudentSidePanel
            icon={<MessageSquareText className="size-5" />}
            title={t('unread.title', { count: summary.unread })}
            description={t('unread.description')}
        >
            <div className="space-y-3">
                <Button asChild className="w-full">
                    <Link href={feedbackShow(firstUnread.id)}>
                        {t(`actions.${firstUnread.action}`)}
                        <ArrowRight className="size-4" />
                    </Link>
                </Button>
                {canMarkAllRead ? (
                    <Button
                        className="w-full"
                        variant="outline"
                        onClick={() => router.post(feedbackReadAll().url)}
                    >
                        {t('actions.mark_all_read')}
                    </Button>
                ) : null}
            </div>
        </StudentSidePanel>
    );
}

function SummaryMetric({
    label,
    value,
}: {
    label: string;
    value: number | string;
}) {
    return (
        <div className="rounded-2xl border bg-[var(--student-surface)] p-3 text-center">
            <p className="text-lg font-semibold">{value}</p>
            <p className="text-xs text-muted-foreground">{label}</p>
        </div>
    );
}

function filterFeedback(items: FeedbackItem[], filter: FeedbackFilter) {
    if (filter === 'unread') {
        return items.filter((item) => !item.feedbackReadAt);
    }

    if (filter === 'teacher_feedback') {
        return items.filter((item) => item.feedbackKind === 'teacher_feedback');
    }

    if (filter === 'quiz_results') {
        return items.filter((item) => item.feedbackKind === 'quiz_result');
    }

    if (filter === 'needs_revision') {
        return items.filter((item) => item.status === 'needs_revision');
    }

    if (filter === 'graded_results') {
        return items.filter((item) =>
            ['graded', 'result_available'].includes(item.status),
        );
    }

    return items;
}

function filterCount(
    items: FeedbackItem[],
    summary: FeedbackSummary,
    filter: FeedbackFilter,
) {
    if (filter === 'all') {
        return summary.total;
    }

    if (filter === 'unread') {
        return summary.unread;
    }

    if (filter === 'teacher_feedback') {
        return summary.teacherFeedback;
    }

    if (filter === 'quiz_results') {
        return summary.quizResults;
    }

    if (filter === 'needs_revision') {
        return summary.needsRevision;
    }

    if (filter === 'graded_results') {
        return summary.gradedResults;
    }

    return items.length;
}

function contextLine(
    item: FeedbackItem,
    t: ReturnType<typeof useTranslation>['t'],
) {
    return [
        item.classroomName ?? t('fields.no_classroom'),
        item.courseTitle,
        item.lessonTitle,
    ]
        .filter(Boolean)
        .join(' · ');
}

function scoreLine(
    item: FeedbackItem,
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
) {
    if (typeof item.score === 'number' && typeof item.maxScore === 'number') {
        const percent =
            typeof item.scorePercent === 'number'
                ? t('fields.score_percent', {
                      percent: formatScore(item.scorePercent, locale),
                  })
                : null;

        return [
            t('fields.score_value', {
                max: formatScore(item.maxScore, locale),
                score: formatScore(item.score, locale),
            }),
            percent,
        ]
            .filter(Boolean)
            .join(' · ');
    }

    return t('fields.no_grade');
}

function formatScore(value: number, locale: string) {
    return new Intl.NumberFormat(locale, {
        maximumFractionDigits: 2,
        minimumFractionDigits: Number.isInteger(value) ? 0 : 1,
    }).format(value);
}

function emptySummary(): FeedbackSummary {
    return {
        assignments: 0,
        averageScorePercent: null,
        graded: 0,
        gradedResults: 0,
        needsRevision: 0,
        quizResults: 0,
        quizzes: 0,
        teacherFeedback: 0,
        total: 0,
        unread: 0,
    };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Feedback', href: '#' }];

FeedbackIndex.layout = { breadcrumbs };
