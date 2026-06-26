import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Pencil } from 'lucide-react';
import { LmsStatusBadge } from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { show as coursesShow } from '@/routes/lms/courses';
import { edit as lessonsEdit } from '@/routes/lms/courses/lessons';
import type {
    CoursePageCan,
    LessonPageCourse,
    LessonPreview,
} from '@/modules/lms/types';

type Props = {
    course: LessonPageCourse;
    lesson: LessonPreview;
    can: CoursePageCan & {
        updateLesson?: boolean;
    };
};

export default function LessonPreviewPage({ can, course, lesson }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('head', { lesson: lesson.title })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('badge')}
                            </Badge>
                            <LmsStatusBadge status={lesson.status} />
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {lesson.title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {t('subtitle', {
                                course: course.title,
                                type: lesson.lessonType,
                            })}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link href={coursesShow(course.id)}>
                                <ArrowLeft className="size-4" />
                                {t('actions.course')}
                            </Link>
                        </Button>
                        {can.updateLesson ? (
                            <Button asChild>
                                <Link
                                    href={lessonsEdit({
                                        course: course.id,
                                        lesson: lesson.id,
                                    })}
                                >
                                    <Pencil className="size-4" />
                                    {t('actions.edit')}
                                </Link>
                            </Button>
                        ) : null}
                    </div>
                </div>

                <section className="rounded-lg border bg-background p-4">
                    <pre className="overflow-auto rounded-lg bg-muted p-4 text-sm whitespace-pre-wrap">
                        {JSON.stringify(lesson.content, null, 2)}
                    </pre>
                </section>
            </div>
        </>
    );
}
