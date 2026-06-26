import { Head, Link, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { Button } from '@/shared/components/ui/button';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    exportMethod as exportReport,
    index,
    report as reportRoute,
} from '@/routes/lms/reports/organization';

type Props = {
    report: string;
    payload: {
        summary: Record<string, number>;
        classes: Array<Record<string, string | number | null>>;
        courses: Array<Record<string, string | number | null>>;
        learners: Array<Record<string, string | number | null>>;
        assignments: Array<Record<string, string | number | null>>;
        engagement: Array<Record<string, string | number | null>>;
    };
    snapshots: Array<{
        id: string;
        reportType: string;
        status: string;
        generatedAt: string | null;
    }>;
};

const reportKeys = [
    'overview',
    'classes',
    'courses',
    'learners',
    'assignments',
    'engagement',
];

export default function OrganizationReport({
    payload,
    report,
    snapshots,
}: Props) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const activeRows =
        report === 'overview'
            ? payload.classes
            : payload[report as keyof typeof payload];

    function exportCurrent() {
        router.post(exportReport().url, { report }, { preserveScroll: true });
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {t('description')}
                        </p>
                    </div>
                    <Button onClick={exportCurrent}>
                        <Download className="size-4" />
                        {t('actions.export')}
                    </Button>
                </div>

                <nav className="flex flex-wrap gap-2">
                    {reportKeys.map((key) => (
                        <Button
                            key={key}
                            asChild
                            variant={key === report ? 'default' : 'outline'}
                            size="sm"
                        >
                            <Link
                                href={
                                    key === 'overview'
                                        ? index()
                                        : reportRoute(key)
                                }
                            >
                                {t(`reports.${key}`)}
                            </Link>
                        </Button>
                    ))}
                </nav>

                <div className="grid gap-3 md:grid-cols-5">
                    {Object.entries(payload.summary).map(([key, value]) => (
                        <div
                            key={key}
                            className="rounded-lg border bg-background p-4"
                        >
                            <div className="text-xs text-muted-foreground">
                                {t(`summary.${key}`, { fallback: key })}
                            </div>
                            <div className="mt-2 text-2xl font-semibold">
                                {value}
                            </div>
                        </div>
                    ))}
                </div>

                <section className="rounded-lg border bg-background">
                    <div className="border-b px-4 py-3 font-medium">
                        {t(`reports.${report}`)}
                    </div>
                    <div className="divide-y">
                        {Array.isArray(activeRows) && activeRows.length > 0 ? (
                            activeRows.map((row, index) => (
                                <pre
                                    key={String(row.id ?? index)}
                                    className="overflow-auto p-4 text-xs"
                                >
                                    {JSON.stringify(
                                        formatReportRow(row, dates.dateTime),
                                        null,
                                        2,
                                    )}
                                </pre>
                            ))
                        ) : (
                            <div className="p-4 text-sm text-muted-foreground">
                                {t('empty')}
                            </div>
                        )}
                    </div>
                </section>

                <section className="rounded-lg border bg-background">
                    <div className="border-b px-4 py-3 font-medium">
                        {t('snapshots.title')}
                    </div>
                    <div className="divide-y">
                        {snapshots.map((snapshot) => (
                            <div
                                key={snapshot.id}
                                className="grid gap-1 p-4 text-sm md:grid-cols-3"
                            >
                                <div>{snapshot.reportType}</div>
                                <div>{snapshot.status}</div>
                                <div>
                                    {dates.dateTime(snapshot.generatedAt)}
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

function formatReportRow(
    row: Record<string, string | number | null>,
    formatDateTime: (value: string | null) => string,
): Record<string, string | number | null> {
    return Object.fromEntries(
        Object.entries(row).map(([key, value]) => [
            key,
            key.endsWith('At') && typeof value === 'string'
                ? formatDateTime(value)
                : value,
        ]),
    );
}
