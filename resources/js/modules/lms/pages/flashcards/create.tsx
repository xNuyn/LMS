import { Head } from '@inertiajs/react';
import { FlashcardDeckForm } from '@/modules/lms/components/content/flashcard-deck-form';
import { Badge } from '@/shared/components/ui/badge';
import { useTranslation } from '@/shared/hooks/use-translation';
import type {
    FlashcardDeckFormDefaults,
    FlashcardDeckOptions,
    FlashcardDeckPageCan,
} from '@/modules/lms/types';

type Props = {
    defaults: FlashcardDeckFormDefaults;
    options: FlashcardDeckOptions;
    can: FlashcardDeckPageCan;
};

export default function FlashcardCreate({ defaults, options }: Props) {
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
                <FlashcardDeckForm
                    mode="create"
                    defaults={defaults}
                    options={options}
                />
            </div>
        </>
    );
}
