import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    index as flashcardsIndex,
    store as flashcardsStore,
    update as flashcardsUpdate,
} from '@/routes/lms/flashcards';
import type {
    FlashcardDeckFormDefaults,
    FlashcardDeckOptions,
    FlashcardDeckSummary,
} from '@/modules/lms/types';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    mode: 'create' | 'edit';
    defaults: FlashcardDeckFormDefaults;
    options: FlashcardDeckOptions;
    deck?: FlashcardDeckSummary;
};

export function FlashcardDeckForm({ deck, defaults, mode, options }: Props) {
    const { t } = useTranslation();
    const form = useForm<FlashcardDeckFormDefaults>(defaults);
    const isEdit = mode === 'edit';

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (isEdit && deck) {
            form.patch(flashcardsUpdate(deck.id).url, {
                preserveScroll: true,
            });

            return;
        }

        form.post(flashcardsStore().url, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-5">
            {Object.keys(form.errors).length > 0 ? (
                <Alert variant="destructive">
                    <AlertTitle>{t('form.error_title')}</AlertTitle>
                    <AlertDescription>
                        {t('form.error_description')}
                    </AlertDescription>
                </Alert>
            ) : null}

            <div className="grid gap-4 rounded-lg border bg-background p-4 lg:grid-cols-2">
                <Field label={t('form.title')} error={form.errors.title}>
                    <Input
                        value={form.data.title}
                        onChange={(event) =>
                            form.setData('title', event.target.value)
                        }
                    />
                </Field>
                <Field label={t('form.slug')} error={form.errors.slug}>
                    <Input
                        value={form.data.slug}
                        onChange={(event) =>
                            form.setData('slug', event.target.value)
                        }
                    />
                </Field>
                <Field label={t('form.language')} error={form.errors.language}>
                    <Input
                        value={form.data.language}
                        onChange={(event) =>
                            form.setData('language', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label={t('form.visibility')}
                    error={form.errors.visibility}
                >
                    <Select
                        value={form.data.visibility}
                        onValueChange={(value) =>
                            form.setData('visibility', value ?? 'private')
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {options.visibility.map((visibility) => (
                                <SelectItem
                                    key={visibility.value}
                                    value={visibility.value}
                                >
                                    {t(
                                        `visibility_options.${visibility.value}`,
                                        { fallback: visibility.label },
                                    )}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </Field>
                <Field
                    label={t('form.description')}
                    error={form.errors.description}
                    className="lg:col-span-2"
                >
                    <Textarea
                        value={form.data.description}
                        onChange={(event) =>
                            form.setData('description', event.target.value)
                        }
                        className="min-h-32"
                    />
                </Field>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button asChild variant="outline">
                    <Link href={flashcardsIndex()}>
                        <ArrowLeft className="size-4" />
                        {t('form.back')}
                    </Link>
                </Button>
                <Button type="submit" disabled={form.processing}>
                    <Save className="size-4" />
                    {t('form.submit')}
                </Button>
            </div>
        </form>
    );
}

type FieldProps = {
    label: string;
    error?: string;
    children: ReactNode;
    className?: string;
};

function Field({ children, className, error, label }: FieldProps) {
    return (
        <div className={className}>
            <Label className="mb-2 block text-sm font-medium">{label}</Label>
            {children}
            {error ? (
                <p className="mt-1 text-xs text-destructive">{error}</p>
            ) : null}
        </div>
    );
}
