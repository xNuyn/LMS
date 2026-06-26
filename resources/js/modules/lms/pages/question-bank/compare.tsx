import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Button } from '@/shared/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    compare as questionCompare,
    show as questionShow,
} from '@/routes/lms/question-bank';
import type { JsonValue, QuestionSummary } from '@/modules/lms/types';

type VersionOption = {
    id: string;
    versionNo: number;
    createdAt: string | null;
};

type Props = {
    question: QuestionSummary;
    versions: VersionOption[];
    comparison: {
        from: VersionOption & { snapshot: JsonValue };
        to: VersionOption & { snapshot: JsonValue };
        changedKeys: string[];
    };
};

export default function QuestionCompare({
    comparison,
    question,
    versions,
}: Props) {
    const { t } = useTranslation();

    function selectVersion(side: 'from' | 'to', versionId: string) {
        const query = {
            from: side === 'from' ? versionId : comparison.from.id,
            to: side === 'to' ? versionId : comparison.to.id,
        };

        router.get(
            questionCompare.url(question.id, { query }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="line-clamp-2 text-sm leading-6 text-muted-foreground">
                            {question.promptMd}
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={questionShow(question.id)}>
                            <ArrowLeft className="size-4" />
                            {t('actions.back')}
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-3 md:grid-cols-2">
                    <VersionSelect
                        label={t('labels.from')}
                        value={comparison.from.id}
                        versions={versions}
                        onChange={(versionId) =>
                            selectVersion('from', versionId)
                        }
                    />
                    <VersionSelect
                        label={t('labels.to')}
                        value={comparison.to.id}
                        versions={versions}
                        onChange={(versionId) => selectVersion('to', versionId)}
                    />
                </div>

                <section className="rounded-lg border bg-background p-4 text-sm">
                    <h2 className="font-medium">{t('changed.title')}</h2>
                    <p className="mt-2 text-muted-foreground">
                        {comparison.changedKeys.length > 0
                            ? comparison.changedKeys.join(', ')
                            : t('changed.empty')}
                    </p>
                </section>

                <div className="grid gap-4 xl:grid-cols-2">
                    <SnapshotPanel
                        title={t('labels.from_version', {
                            version: comparison.from.versionNo,
                        })}
                        snapshot={comparison.from.snapshot}
                    />
                    <SnapshotPanel
                        title={t('labels.to_version', {
                            version: comparison.to.versionNo,
                        })}
                        snapshot={comparison.to.snapshot}
                    />
                </div>
            </div>
        </>
    );
}

function VersionSelect({
    label,
    onChange,
    value,
    versions,
}: {
    label: string;
    onChange: (value: string) => void;
    value: string;
    versions: VersionOption[];
}) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <div className="grid gap-2">
            <span className="text-sm font-medium">{label}</span>
            <Select
                value={value}
                onValueChange={(next) => {
                    if (next !== null) {
                        onChange(next);
                    }
                }}
            >
                <SelectTrigger>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {versions.map((version) => (
                        <SelectItem key={version.id} value={version.id}>
                            {t('labels.version_option', {
                                version: version.versionNo,
                                date: dates.dateTime(version.createdAt),
                            })}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

function SnapshotPanel({
    snapshot,
    title,
}: {
    snapshot: JsonValue;
    title: string;
}) {
    return (
        <section className="overflow-hidden rounded-lg border bg-background">
            <div className="border-b px-4 py-3 font-medium">{title}</div>
            <pre className="max-h-[34rem] overflow-auto p-4 text-xs">
                {JSON.stringify(snapshot, null, 2)}
            </pre>
        </section>
    );
}
