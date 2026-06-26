import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    ClipboardCheck,
    FileText,
    Paperclip,
    RotateCcw,
} from 'lucide-react';
import { useState } from 'react';
import { LmsEmptyState, LmsStatusBadge } from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { ungraded as teacherReviewQueue } from '@/routes/lms/teacher/submissions';

type ReviewTab =
    | 'all'
    | 'graded'
    | 'needs_revision'
    | 'resubmitted'
    | 'to_review';

type ReviewRow = {
    assignmentTitle?: string | null;
    attachmentsCount: number;
    attemptNo: number;
    classroomName?: string | null;
    classroomId: string;
    courseTitle?: string | null;
    cta: string;
    dueAt?: string | null;
    gradeId?: string | null;
    gradeStatus: string;
    id: string;
    itemType: 'assignment' | 'quiz';
    lessonTitle?: string | null;
    primaryTab: ReviewTab;
    sortGradedAt: number;
    sortSubmittedAt: number;
    studentEmail?: string | null;
    studentName?: string | null;
    submissionStatus: string;
    submittedAt?: string | null;
    tabs: ReviewTab[];
    targetUrl?: string | null;
};

type ReviewSummary = {
    all: number;
    graded: number;
    needsRevision: number;
    resubmitted: number;
    toReview: number;
};

type ReviewQueueProps = {
    can?: {
        viewReviewQueue: boolean;
    };
    classes: Array<{
        id: string;
        name: string;
        code: string;
        status: string;
        learnerCount: number;
    }>;
    reviewQueue: ReviewRow[];
    summary: ReviewSummary;
    ungradedQueue?: ReviewRow[];
};

const tabs: Array<{ key: ReviewTab; summaryKey: keyof ReviewSummary }> = [
    { key: 'to_review', summaryKey: 'toReview' },
    { key: 'resubmitted', summaryKey: 'resubmitted' },
    { key: 'needs_revision', summaryKey: 'needsRevision' },
    { key: 'graded', summaryKey: 'graded' },
    { key: 'all', summaryKey: 'all' },
];

export default function TeacherReviewQueue({
    classes,
    reviewQueue,
    summary,
}: ReviewQueueProps) {
    const { locale, t } = useTranslation();
    const [activeTab, setActiveTab] = useState<ReviewTab>('to_review');
    const [activeClassroomId, setActiveClassroomId] = useState('all');
    const classroomRows = filterRowsByClassroom(reviewQueue, activeClassroomId);
    const visibleSummary = summarizeReviewRows(classroomRows);
    const rows = filteredRows(classroomRows, activeTab);

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-6 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <Badge variant="outline" className="w-fit rounded-md">
                            {t('badge')}
                        </Badge>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('description')}
                        </p>
                        {activeClassroomId !== 'all' ? (
                            <Badge variant="secondary">
                                {t('filters.active', {
                                    classroom: classroomName(
                                        classes,
                                        activeClassroomId,
                                    ),
                                })}
                            </Badge>
                        ) : null}
                    </div>
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <QueueMetric
                            label={t('metrics.to_review')}
                            value={visibleSummary.toReview}
                        />
                        <QueueMetric
                            label={t('metrics.resubmitted')}
                            value={visibleSummary.resubmitted}
                        />
                        <QueueMetric
                            label={t('metrics.needs_revision')}
                            value={visibleSummary.needsRevision}
                        />
                        <QueueMetric
                            label={t('metrics.graded')}
                            value={visibleSummary.graded}
                        />
                    </div>
                </div>

                <Card className="rounded-lg">
                    <CardHeader className="gap-4">
                        <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <ClipboardCheck className="size-4" />
                                {t('queue.title')}
                            </CardTitle>
                            <Select
                                value={activeClassroomId}
                                onValueChange={(value) =>
                                    setActiveClassroomId(value ?? 'all')
                                }
                            >
                                <SelectTrigger className="w-full lg:w-80">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        {t('filters.all_classes')}
                                    </SelectItem>
                                    {classes.map((classroom) => (
                                        <SelectItem
                                            key={classroom.id}
                                            value={classroom.id}
                                        >
                                            {classroom.name} · {classroom.code}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div className="text-sm text-muted-foreground">
                                {activeClassroomId === 'all'
                                    ? t('filters.showing_all', {
                                          count: summary.all,
                                      })
                                    : t('filters.showing_class', {
                                          count: visibleSummary.all,
                                      })}
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {tabs.map((tab) => (
                                    <Button
                                        key={tab.key}
                                        type="button"
                                        variant={
                                            activeTab === tab.key
                                                ? 'default'
                                                : 'outline'
                                        }
                                        size="sm"
                                        onClick={() => setActiveTab(tab.key)}
                                    >
                                        {t(`tabs.${tab.key}`)}
                                        <Badge
                                            variant="secondary"
                                            className="ml-1 rounded-full"
                                        >
                                            {visibleSummary[tab.summaryKey]}
                                        </Badge>
                                    </Button>
                                ))}
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {rows.length === 0 ? (
                            <LmsEmptyState
                                size="compact"
                                title={t(`empty.${activeTab}.title`)}
                                description={t(
                                    `empty.${activeTab}.description`,
                                )}
                            />
                        ) : (
                            <div className="grid gap-3">
                                {rows.map((row) => (
                                    <ReviewQueueCard
                                        key={row.id}
                                        locale={locale}
                                        row={row}
                                        t={t}
                                    />
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function QueueMetric({ label, value }: { label: string; value: number }) {
    return (
        <div className="rounded-lg border bg-card px-3 py-2 text-sm">
            <div className="text-lg font-semibold">{value}</div>
            <div className="text-xs text-muted-foreground">{label}</div>
        </div>
    );
}

function ReviewQueueCard({
    locale,
    row,
    t,
}: {
    locale: string;
    row: ReviewRow;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const Icon = row.primaryTab === 'resubmitted' ? RotateCcw : FileText;

    return (
        <div className="rounded-lg border bg-card p-4 shadow-sm">
            <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div className="min-w-0 flex-1 space-y-3">
                    <div className="flex items-start gap-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                            <Icon className="size-5" />
                        </span>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h2 className="line-clamp-2 text-base font-semibold">
                                    {row.assignmentTitle ?? t('values.empty')}
                                </h2>
                                <Badge variant="outline">
                                    {t(`item_types.${row.itemType}`)}
                                </Badge>
                            </div>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {row.studentName ?? t('values.empty')}
                                {row.studentEmail
                                    ? ` · ${row.studentEmail}`
                                    : ''}
                            </p>
                        </div>
                    </div>

                    <div className="grid gap-3 text-sm md:grid-cols-2 xl:grid-cols-4">
                        <Meta
                            label={t('fields.classroom')}
                            value={row.classroomName ?? t('values.empty')}
                        />
                        <Meta
                            label={t('fields.context')}
                            value={contextLabel(row, t)}
                        />
                        <Meta
                            label={t('fields.submitted_at')}
                            value={
                                row.submittedAt
                                    ? formatDateTime(row.submittedAt, locale)
                                    : t('values.empty')
                            }
                        />
                        <Meta
                            label={t('fields.due_at')}
                            value={
                                row.dueAt
                                    ? formatDateTime(row.dueAt, locale)
                                    : t('values.no_due_date')
                            }
                        />
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <LmsStatusBadge status={row.submissionStatus} />
                        <LmsStatusBadge status={row.gradeStatus} />
                        <Badge variant="secondary">
                            {t('fields.attempt', { count: row.attemptNo })}
                        </Badge>
                        <Badge
                            variant="secondary"
                            className="inline-flex items-center gap-1"
                        >
                            <Paperclip className="size-3" />
                            {t('fields.attachments', {
                                count: row.attachmentsCount,
                            })}
                        </Badge>
                    </div>
                </div>

                <Button asChild className="shrink-0">
                    <Link href={row.targetUrl ?? '#'}>
                        {t(`actions.${row.cta}`)}
                        <ArrowRight className="size-4" />
                    </Link>
                </Button>
            </div>
        </div>
    );
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="min-w-0 rounded-md bg-muted/40 px-3 py-2">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="truncate font-medium">{value}</div>
        </div>
    );
}

function contextLabel(
    row: ReviewRow,
    t: ReturnType<typeof useTranslation>['t'],
) {
    return (
        [row.courseTitle, row.lessonTitle]
            .filter(
                (value): value is string =>
                    typeof value === 'string' && value !== '',
            )
            .join(' · ') || t('values.no_course_context')
    );
}

function filterRowsByClassroom(rows: ReviewRow[], classroomId: string) {
    if (classroomId === 'all') {
        return rows;
    }

    return rows.filter((row) => row.classroomId === classroomId);
}

function filteredRows(rows: ReviewRow[], activeTab: ReviewTab) {
    return rows
        .filter((row) => row.tabs.includes(activeTab))
        .sort((first, second) => {
            if (activeTab === 'graded') {
                return second.sortGradedAt - first.sortGradedAt;
            }

            if (
                first.primaryTab === 'resubmitted' &&
                second.primaryTab !== 'resubmitted'
            ) {
                return -1;
            }

            if (
                second.primaryTab === 'resubmitted' &&
                first.primaryTab !== 'resubmitted'
            ) {
                return 1;
            }

            return 0;
        });
}

function summarizeReviewRows(rows: ReviewRow[]): ReviewSummary {
    return {
        all: rows.length,
        graded: rows.filter((row) => row.tabs.includes('graded')).length,
        needsRevision: rows.filter((row) =>
            row.tabs.includes('needs_revision'),
        ).length,
        resubmitted: rows.filter((row) => row.tabs.includes('resubmitted'))
            .length,
        toReview: rows.filter((row) => row.tabs.includes('to_review')).length,
    };
}

function classroomName(
    classes: ReviewQueueProps['classes'],
    classroomId: string,
) {
    return (
        classes.find((classroom) => classroom.id === classroomId)?.name ??
        classroomId
    );
}

TeacherReviewQueue.layout = {
    breadcrumbs: [
        {
            title: 'Teacher Review Queue',
            href: teacherReviewQueue.url(),
        },
    ],
};
