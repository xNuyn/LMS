import { Head } from '@inertiajs/react';
import { ClassroomForm } from '@/modules/lms/components/classroom/classroom-form';
import { Badge } from '@/shared/components/ui/badge';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import { index as classroomsIndex } from '@/routes/lms/classrooms';
import type {
    ClassroomFormDefaults,
    ClassroomOptions,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';

type Props = {
    classroom: ClassroomSummary;
    defaults: ClassroomFormDefaults;
    options: ClassroomOptions;
};

export default function ClassroomEdit({ classroom, defaults, options }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('head', { name: classroom.name })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="space-y-2 border-b pb-5">
                    <Badge variant="outline" className="rounded-md">
                        {t('badge')}
                    </Badge>
                    <h1 className="text-2xl font-semibold tracking-normal">
                        {t('title')}
                    </h1>
                    <p className="text-sm leading-6 text-muted-foreground">
                        {t('description')}
                    </p>
                </div>
                <ClassroomForm
                    mode="edit"
                    classroom={classroom}
                    defaults={defaults}
                    options={options}
                />
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
    {
        title: 'Classrooms',
        href: classroomsIndex(),
    },
];

ClassroomEdit.layout = {
    breadcrumbs,
};
