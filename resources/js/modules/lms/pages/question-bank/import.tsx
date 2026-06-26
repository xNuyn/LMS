import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, FileUp } from 'lucide-react';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { useTranslation } from '@/shared/hooks/use-translation';
import { index as questionBankIndex } from '@/routes/lms/question-bank';
import { store as questionBankStoreImport } from '@/routes/lms/question-bank/import';
import type { FormEvent } from 'react';

type Props = {
    requiredHeaders: string[];
    optionalHeaders: string[];
};

export default function QuestionImport({
    optionalHeaders,
    requiredHeaders,
}: Props) {
    const { t } = useTranslation();
    const form = useForm<{
        file: File | null;
        confirm_import: boolean;
    }>({
        file: null,
        confirm_import: true,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(questionBankStoreImport().url, {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('description')}
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={questionBankIndex()}>
                            <ArrowLeft className="size-4" />
                            {t('actions.back')}
                        </Link>
                    </Button>
                </div>

                <form
                    onSubmit={submit}
                    className="grid max-w-3xl gap-4 rounded-lg border bg-background p-4"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="question-import-file">
                            {t('form.file')}
                        </Label>
                        <Input
                            id="question-import-file"
                            type="file"
                            accept=".csv,text/csv"
                            onChange={(event) =>
                                form.setData(
                                    'file',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                        {form.errors.file ? (
                            <p className="text-sm text-destructive">
                                {form.errors.file}
                            </p>
                        ) : null}
                    </div>
                    <div className="grid gap-2 rounded-md bg-muted p-3 text-sm">
                        <div>
                            <span className="font-medium">
                                {t('headers.required')}
                            </span>{' '}
                            {requiredHeaders.join(', ')}
                        </div>
                        <div>
                            <span className="font-medium">
                                {t('headers.optional')}
                            </span>{' '}
                            {optionalHeaders.join(', ')}
                        </div>
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        <FileUp className="size-4" />
                        {t('actions.import')}
                    </Button>
                </form>
            </div>
        </>
    );
}
