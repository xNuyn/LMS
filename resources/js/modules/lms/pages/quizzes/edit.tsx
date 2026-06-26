import { Head } from '@inertiajs/react';
import { QuizForm } from '@/modules/lms/components/assessment/quiz-form';
import { Badge } from '@/shared/components/ui/badge';
import { useTranslation } from '@/shared/hooks/use-translation';
import type {
    QuizFormDefaults,
    QuizOptions,
    QuizPageCan,
    QuizSummary,
} from '@/modules/lms/types';

type Props = {
    quiz: QuizSummary;
    defaults: QuizFormDefaults;
    options: QuizOptions;
    can: QuizPageCan;
};

export default function QuizEdit({ defaults, options, quiz }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('head', { title: quiz.title })} />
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
                <QuizForm
                    mode="edit"
                    quiz={quiz}
                    defaults={defaults}
                    options={options}
                />
            </div>
        </>
    );
}
