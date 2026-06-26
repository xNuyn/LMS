import { Head } from '@inertiajs/react';
import { QuestionForm } from '@/modules/lms/components/assessment/question-form';
import { Badge } from '@/shared/components/ui/badge';
import { useTranslation } from '@/shared/hooks/use-translation';
import type {
    QuestionFormDefaults,
    QuestionOptions,
    QuestionPageCan,
    QuestionSummary,
} from '@/modules/lms/types';

type Props = {
    question: QuestionSummary;
    defaults: QuestionFormDefaults;
    options: QuestionOptions;
    can: QuestionPageCan;
};

export default function QuestionEdit({ defaults, options, question }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('head')} />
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
                <QuestionForm
                    mode="edit"
                    question={question}
                    defaults={defaults}
                    options={options}
                />
            </div>
        </>
    );
}
