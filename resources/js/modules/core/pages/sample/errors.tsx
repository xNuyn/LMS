import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import { SamplePageHeader } from '@/modules/core/components/sample/sample-page-header';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { errors as sampleErrors, index as sampleIndex } from '@/routes/sample';
import {
    method400 as sampleError400,
    method403 as sampleError403,
    method404 as sampleError404,
    method500 as sampleError500,
} from '@/routes/sample/error';
import type { BreadcrumbItem } from '@/shared/types';

const errorSamples = [
    ['400', 'sample.bad_request', sampleError400],
    ['403', 'sample.forbidden', sampleError403],
    ['404', 'sample.not_found', sampleError404],
    ['500', 'sample.server_error', sampleError500],
] as const;

export default function SampleErrors() {
    const { t } = useTranslation({ namespace: 'core.error' });

    return (
        <>
            <Head title={t('sample.head_title')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <SamplePageHeader
                    eyebrow={t('eyebrow', { status: '4xx / 500' })}
                    title={t('sample.title')}
                    description={t('sample.description')}
                    actions={
                        <Button asChild variant="outline">
                            <Link href={sampleIndex()}>
                                <ArrowLeft className="size-4" />
                                {t('actions.back')}
                            </Link>
                        </Button>
                    }
                />
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {errorSamples.map(([status, labelKey, route]) => (
                        <section
                            key={status}
                            className="grid gap-4 rounded-lg border bg-card p-4"
                        >
                            <div className="text-3xl font-semibold">
                                {status}
                            </div>
                            <div className="space-y-1">
                                <h2 className="text-base font-medium">
                                    {t(labelKey)}
                                </h2>
                                <p className="text-sm leading-6 text-muted-foreground">
                                    {t(`statuses.${status}.description`)}
                                </p>
                            </div>
                            <Button asChild variant="outline">
                                <Link href={route()}>
                                    <ExternalLink className="size-4" />
                                    {t('sample.open', { status })}
                                </Link>
                            </Button>
                        </section>
                    ))}
                </div>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sample Errors',
        href: sampleErrors(),
    },
];

SampleErrors.layout = {
    breadcrumbs,
};
