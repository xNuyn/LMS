import { Head } from '@inertiajs/react';
import { FlashcardDeckForm } from '@/modules/lms/components/content/flashcard-deck-form';
import { Badge } from '@/shared/components/ui/badge';
import { useTranslation } from '@/shared/hooks/use-translation';
import type {
    FlashcardDeckFormDefaults,
    FlashcardDeckOptions,
    FlashcardDeckPageCan,
    FlashcardDeckSummary,
} from '@/modules/lms/types';

type Props = {
    deck: FlashcardDeckSummary;
    defaults: FlashcardDeckFormDefaults;
    options: FlashcardDeckOptions;
    can: FlashcardDeckPageCan;
};

export default function FlashcardEdit({ deck, defaults, options }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('head', { deck: deck.title })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="space-y-2 border-b pb-5">
                    <Badge variant="outline" className="rounded-md">
                        {t('badge')}
                    </Badge>
                    <h1 className="text-2xl font-semibold tracking-normal">
                        {t('title')}
                    </h1>
                    <p className="text-sm leading-6 text-muted-foreground">
                        {t('description', { deck: deck.title })}
                    </p>
                </div>
                <FlashcardDeckForm
                    mode="edit"
                    deck={deck}
                    defaults={defaults}
                    options={options}
                />
            </div>
        </>
    );
}
