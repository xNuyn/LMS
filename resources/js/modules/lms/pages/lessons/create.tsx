import { Head } from '@inertiajs/react';
import { LessonForm } from '@/modules/lms/components/content/lesson-form';
import { Badge } from '@/shared/components/ui/badge';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import type {
    LessonFormDefaults,
    LessonFormOptions,
    LessonPageCourse,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';

type Props = {
    course: LessonPageCourse;
    defaults: LessonFormDefaults;
    options: LessonFormOptions;
};

export default function LessonCreate({ course, defaults, options }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('head', { course: course.title })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="space-y-2 border-b pb-5">
                    <Badge variant="outline" className="rounded-md">
                        {t('badge')}
                    </Badge>
                    <h1 className="text-2xl font-semibold tracking-normal">
                        {t('title')}
                    </h1>
                    <p className="text-sm leading-6 text-muted-foreground">
                        {t('description', { course: course.title })}
                    </p>
                </div>
                <LessonForm
                    mode="create"
                    course={course}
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
];

LessonCreate.layout = {
    breadcrumbs,
};
