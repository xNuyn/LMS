import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useTranslation } from '@/shared/hooks/use-translation';
import { index as questionBankIndex } from '@/routes/lms/question-bank';
import { store as storeTaxonomy } from '@/routes/lms/question-bank/taxonomy';
import type {
    QuestionOptions,
    QuestionTaxonomyPayload,
    QuestionTaxonomyRow,
} from '@/modules/lms/types';
import type { FormEvent } from 'react';

type Props = {
    taxonomy: QuestionTaxonomyPayload;
    options: QuestionOptions;
};

export default function QuestionTaxonomy({ options, taxonomy }: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState('');
    const form = useForm({
        type: 'subject',
        name: '',
        code: '',
        description: '',
        display_order: '0',
        subject_id: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(storeTaxonomy().url, {
            preserveScroll: true,
            onSuccess: () => form.reset('name', 'code', 'description'),
        });
    }

    const filteredTaxonomy = useMemo(
        () => ({
            subjects: filterRows(taxonomy.subjects, search),
            levels: filterRows(taxonomy.levels, search),
            topics: filterRows(taxonomy.topics, search),
        }),
        [search, taxonomy],
    );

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
                    className="grid gap-3 rounded-lg border bg-background p-4 lg:grid-cols-[10rem_1fr_10rem_1fr_8rem_auto]"
                >
                    <Field label={t('form.type')}>
                        <Select
                            value={form.data.type}
                            onValueChange={(type) =>
                                form.setData('type', type ?? 'subject')
                            }
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="subject">
                                    {t('types.subject')}
                                </SelectItem>
                                <SelectItem value="level">
                                    {t('types.level')}
                                </SelectItem>
                                <SelectItem value="topic">
                                    {t('types.topic')}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field label={t('form.name')} error={form.errors.name}>
                        <Input
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                    </Field>
                    <Field label={t('form.code')}>
                        <Input
                            value={form.data.code}
                            onChange={(event) =>
                                form.setData('code', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label={t('form.subject')}
                        error={form.errors.subject_id}
                    >
                        <Select
                            value={form.data.subject_id}
                            onValueChange={(subjectId) =>
                                form.setData('subject_id', subjectId ?? '')
                            }
                            disabled={form.data.type !== 'topic'}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={t('form.subject')} />
                            </SelectTrigger>
                            <SelectContent>
                                {options.subjects.map((subject) => (
                                    <SelectItem
                                        key={subject.value}
                                        value={subject.value}
                                    >
                                        {subject.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field label={t('form.order')}>
                        <Input
                            type="number"
                            min="0"
                            value={form.data.display_order}
                            onChange={(event) =>
                                form.setData(
                                    'display_order',
                                    event.target.value,
                                )
                            }
                        />
                    </Field>
                    <Button type="submit" className="self-end">
                        <Plus className="size-4" />
                        {t('actions.create')}
                    </Button>
                </form>

                <div className="relative max-w-xl">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        className="h-9 pl-9"
                        placeholder={t('filters.search')}
                        aria-label={t('filters.search')}
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <TaxonomyTable
                        title={t('types.subject')}
                        rows={filteredTaxonomy.subjects}
                    />
                    <TaxonomyTable
                        title={t('types.level')}
                        rows={filteredTaxonomy.levels}
                    />
                    <TaxonomyTable
                        title={t('types.topic')}
                        rows={filteredTaxonomy.topics}
                    />
                </div>
            </div>
        </>
    );
}

function filterRows(rows: QuestionTaxonomyRow[], search: string) {
    const normalizedSearch = search.trim().toLocaleLowerCase();

    if (normalizedSearch === '') {
        return rows;
    }

    return rows.filter((row) =>
        [row.name, row.code, row.subjectName]
            .filter(Boolean)
            .some((value) =>
                value?.toLocaleLowerCase().includes(normalizedSearch),
            ),
    );
}

function Field({
    children,
    error,
    label,
}: {
    children: React.ReactNode;
    error?: string;
    label: string;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
            {error ? <p className="text-sm text-destructive">{error}</p> : null}
        </div>
    );
}

function TaxonomyTable({
    rows,
    title,
}: {
    rows: QuestionTaxonomyRow[];
    title: string;
}) {
    const { t } = useTranslation();

    return (
        <section className="overflow-hidden rounded-lg border bg-background">
            <div className="border-b px-4 py-3 font-medium">{title}</div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('table.name')}</TableHead>
                        <TableHead>{t('table.code')}</TableHead>
                        <TableHead className="text-right">
                            {t('table.questions')}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.length === 0 ? (
                        <TableRow>
                            <TableCell
                                colSpan={3}
                                className="h-24 text-center text-sm text-muted-foreground"
                            >
                                {t('table.no_results')}
                            </TableCell>
                        </TableRow>
                    ) : (
                        rows.map((row) => (
                            <TableRow key={row.id}>
                                <TableCell>
                                    <div className="font-medium">
                                        {row.name}
                                    </div>
                                    {row.subjectName ? (
                                        <div className="text-xs text-muted-foreground">
                                            {row.subjectName}
                                        </div>
                                    ) : null}
                                </TableCell>
                                <TableCell>{row.code ?? '-'}</TableCell>
                                <TableCell className="text-right">
                                    {row.questionsCount}
                                </TableCell>
                            </TableRow>
                        ))
                    )}
                </TableBody>
            </Table>
        </section>
    );
}
