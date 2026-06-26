import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { SampleForm } from '@/modules/core/components/sample/sample-form';
import { SamplePageHeader } from '@/modules/core/components/sample/sample-page-header';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { create as sampleCreate, index as sampleIndex } from '@/routes/sample';
import type {
    SampleFormDefaults,
    SampleOptions,
} from '@/modules/core/types/sample';
import type { BreadcrumbItem } from '@/shared/types';

type Props = {
    defaults: SampleFormDefaults;
    options: SampleOptions;
};

export default function SampleCreate({ defaults, options }: Props) {
    const { t } = useTranslation({ namespace: 'core.sample' });

    return (
        <>
            <Head title={t('form.create_head_title')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <SamplePageHeader
                    eyebrow={t('title')}
                    title={t('form.create_title')}
                    description={t('form.create_description')}
                    actions={
                        <Button asChild variant="outline">
                            <Link href={sampleIndex()}>
                                <ArrowLeft className="size-4" />
                                {t('actions.open_list')}
                            </Link>
                        </Button>
                    }
                />
                <SampleForm
                    mode="create"
                    defaults={defaults}
                    options={options}
                    labels={{
                        validationTitle: t('form.validation_title'),
                        submit: t('actions.create'),
                        submitting: t('form.submitting_create'),
                        reset: t('common.actions.reset'),
                        detailsSection: t('form.details_section'),
                        planningSection: t('form.planning_section'),
                        visibilitySection: t('form.visibility_section'),
                    }}
                    fields={{
                        sample_code: t('fields.sample_code'),
                        title: t('fields.title'),
                        summary: t('fields.summary'),
                        status: t('fields.status'),
                        priority: t('fields.priority'),
                        category: t('fields.category'),
                        owner_name: t('fields.owner_name'),
                        due_date: t('fields.due_date'),
                        estimate_hours: t('fields.estimate_hours'),
                        is_public: t('fields.is_public'),
                        tag_list: t('fields.tag_list'),
                    }}
                    placeholders={{
                        sample_code: t('placeholders.sample_code'),
                        title: t('placeholders.title'),
                        summary: t('placeholders.summary'),
                        owner_name: t('placeholders.owner_name'),
                        tag_list: t('placeholders.tag_list'),
                    }}
                />
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sample List',
        href: sampleIndex(),
    },
    {
        title: 'Sample Create',
        href: sampleCreate(),
    },
];

SampleCreate.layout = {
    breadcrumbs,
};
