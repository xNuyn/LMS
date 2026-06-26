import { Head, Link, router } from '@inertiajs/react';
import { GitCompare, Pencil, Rocket } from 'lucide-react';
import { useState } from 'react';
import { QuestionStimulusMedia } from '@/modules/lms/components/assessment/question-stimulus-media';
import {
    LmsConfirmDialog,
    LmsEmptyState,
    LmsStatusBadge,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    edit as questionEdit,
    compare as questionCompare,
    publish as questionPublish,
} from '@/routes/lms/question-bank';
import type { QuestionPageCan, QuestionSummary } from '@/modules/lms/types';
import type { ReactNode } from 'react';

type Props = {
    question: QuestionSummary;
    can: QuestionPageCan;
};

export default function QuestionShow({ can, question }: Props) {
    const { t } = useTranslation();
    const dates = useDateFormatter();
    const [publishOpen, setPublishOpen] = useState(false);

    function publishQuestion() {
        router.post(
            questionPublish(question.id).url,
            { confirm_publish: true },
            {
                preserveScroll: true,
                onFinish: () => setPublishOpen(false),
            },
        );
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('badge')}
                            </Badge>
                            <LmsStatusBadge status={question.status} />
                        </div>
                        <h1 className="line-clamp-2 text-2xl font-semibold tracking-normal">
                            {question.promptMd}
                        </h1>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {can.updateThisQuestion ? (
                            <Button asChild variant="outline">
                                <Link href={questionEdit(question.id)}>
                                    <Pencil className="size-4" />
                                    {t('actions.edit')}
                                </Link>
                            </Button>
                        ) : null}
                        {question.versions.length > 1 ? (
                            <Button asChild variant="outline">
                                <Link href={questionCompare(question.id)}>
                                    <GitCompare className="size-4" />
                                    {t('actions.compare')}
                                </Link>
                            </Button>
                        ) : null}
                        {can.publishThisQuestion ? (
                            <Button
                                type="button"
                                onClick={() => setPublishOpen(true)}
                            >
                                <Rocket className="size-4" />
                                {t('actions.publish')}
                            </Button>
                        ) : null}
                    </div>
                </div>

                <div className="grid gap-5 xl:grid-cols-[22rem_1fr]">
                    <Panel title={t('panels.metadata')}>
                        <dl className="grid gap-3 text-sm">
                            <Meta
                                label={t('labels.type')}
                                value={question.questionType}
                            />
                            <Meta
                                label={t('labels.status')}
                                value={question.status}
                            />
                            <Meta
                                label={t('labels.subject')}
                                value={question.subject ?? t('values.empty')}
                            />
                            <Meta
                                label={t('labels.level')}
                                value={question.level ?? t('values.empty')}
                            />
                            <Meta
                                label={t('labels.topic')}
                                value={question.topic ?? t('values.empty')}
                            />
                            <Meta
                                label={t('labels.points')}
                                value={String(question.points)}
                            />
                            <Meta
                                label={t('labels.difficulty')}
                                value={question.difficulty ?? t('values.empty')}
                            />
                            <Meta
                                label={t('labels.visibility')}
                                value={question.visibility}
                            />
                        </dl>
                    </Panel>

                    <div className="space-y-5">
                        <Panel title={t('panels.prompt')}>
                            <pre className="rounded-lg bg-muted p-4 text-sm whitespace-pre-wrap">
                                {question.promptMd}
                            </pre>
                            <QuestionStimulusMedia
                                stimulus={question.stimulus}
                            />
                        </Panel>
                        <Panel title={t('panels.versions')}>
                            {question.versions.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.versions')}
                                />
                            ) : (
                                <div className="space-y-2">
                                    {question.versions.map((version) => (
                                        <div
                                            key={version.id}
                                            className="rounded-lg border p-3"
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                                <span className="font-medium">
                                                    {t('labels.version', {
                                                        version:
                                                            version.versionNo,
                                                    })}
                                                </span>
                                                <span className="text-muted-foreground">
                                                    {dates.dateTime(
                                                        version.createdAt,
                                                        t('values.empty'),
                                                    )}
                                                </span>
                                            </div>
                                            <pre className="mt-2 max-h-48 overflow-auto rounded bg-muted p-2 text-xs">
                                                {JSON.stringify(
                                                    version.snapshot,
                                                    null,
                                                    2,
                                                )}
                                            </pre>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Panel>
                    </div>
                </div>
            </div>

            <LmsConfirmDialog
                open={publishOpen}
                title={t('dialogs.publish_title')}
                description={t('dialogs.publish_description')}
                confirmLabel={t('dialogs.publish_confirm')}
                onConfirm={publishQuestion}
                onOpenChange={setPublishOpen}
            />
        </>
    );
}

function Panel({ children, title }: { children: ReactNode; title: string }) {
    return (
        <section className="rounded-lg border bg-background">
            <div className="border-b px-4 py-3 font-medium">{title}</div>
            <div className="p-4">{children}</div>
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
