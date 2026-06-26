import { Head } from '@inertiajs/react';
import { LessonForm } from '@/modules/lms/components/content/lesson-form';
import { Badge } from '@/shared/components/ui/badge';
import { useTranslation } from '@/shared/hooks/use-translation';
import type {
    LessonFormDefaults,
    LessonFormOptions,
    LessonPageCourse,
    LessonSummary,
} from '@/modules/lms/types';

type Props = {
    course: LessonPageCourse;
    lesson: LessonSummary;
    defaults: LessonFormDefaults;
    options: LessonFormOptions;
};

export default function LessonEdit({
    course,
    defaults,
    lesson,
    options,
}: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('head', { lesson: lesson.title })} />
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
                    mode="edit"
                    course={course}
                    lesson={lesson}
                    defaults={defaults}
                    options={options}
                />
            </div>
        </>
    );
}
