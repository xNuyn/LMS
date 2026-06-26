import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, Eye, FileUp, Search } from 'lucide-react';
import { useState } from 'react';
import {
    LmsEmptyState,
    LmsFilterBar,
    LmsTableShell,
} from '@/modules/lms/components/common';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Badge } from '@/shared/components/ui/badge';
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
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    download as mediaDownload,
    index as mediaIndex,
    show as mediaShow,
    store as mediaStore,
} from '@/routes/lms/media';
import type {
    MediaAssetSummary,
    MediaFilters,
    MediaOptions,
    MediaPageCan,
    MediaPaginator,
    MediaUploadForm,
} from '@/modules/lms/types';
import type { ChangeEvent, FormEvent } from 'react';

type Props = {
    assets: MediaPaginator;
    filters: MediaFilters;
    options: MediaOptions;
    can: MediaPageCan;
};

export default function MediaIndex({ assets, can, filters, options }: Props) {
    const { t } = useTranslation();
    const [draftFilters, setDraftFilters] = useState(filters);
    const uploadForm = useForm<MediaUploadForm>({
        file: null,
        title: '',
        asset_type: 'image',
        metadata_json: null,
    });
    const resultLabel =
        assets.meta.total > 0
            ? t('filters.result_count', {
                  from: assets.meta.from ?? 0,
                  to: assets.meta.to ?? 0,
                  total: assets.meta.total,
              })
            : t('filters.no_results');

    function applyFilters(nextFilters: MediaFilters) {
        router.get(
            mediaIndex.url({ query: toMediaQuery(nextFilters) }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    }

    function submitFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        applyFilters(draftFilters);
    }

    function resetFilters() {
        const nextFilters = { q: '', assetType: 'all' };

        setDraftFilters(nextFilters);
        applyFilters(nextFilters);
    }

    function upload(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        uploadForm.post(mediaStore().url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => uploadForm.reset(),
        });
    }

    function selectFile(event: ChangeEvent<HTMLInputElement>) {
        uploadForm.setData('file', event.target.files?.[0] ?? null);
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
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
                </div>

                {can.manageMedia ? (
                    <form
                        onSubmit={upload}
                        className="grid gap-3 rounded-lg border bg-background p-3 lg:grid-cols-[1fr_1fr_12rem_auto]"
                    >
                        {Object.keys(uploadForm.errors).length > 0 ? (
                            <Alert
                                variant="destructive"
                                className="lg:col-span-4"
                            >
                                <AlertTitle>{t('form.error_title')}</AlertTitle>
                                <AlertDescription>
                                    {t('form.error_description')}
                                </AlertDescription>
                            </Alert>
                        ) : null}
                        <Field label={t('form.title')}>
                            <Input
                                value={uploadForm.data.title}
                                onChange={(event) =>
                                    uploadForm.setData(
                                        'title',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('form.file')}
                            error={uploadForm.errors.file}
                        >
                            <Input type="file" onChange={selectFile} />
                        </Field>
                        <Field
                            label={t('form.asset_type')}
                            error={uploadForm.errors.asset_type}
                        >
                            <Select
                                value={uploadForm.data.asset_type}
                                onValueChange={(assetType) =>
                                    uploadForm.setData(
                                        'asset_type',
                                        assetType ?? 'image',
                                    )
                                }
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.assetTypes.map((assetType) => (
                                        <SelectItem
                                            key={assetType}
                                            value={assetType}
                                        >
                                            {assetType}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Field>
                        <Button type="submit" className="self-end">
                            <FileUp className="size-4" />
                            {t('actions.upload')}
                        </Button>
                    </form>
                ) : null}

                <form onSubmit={submitFilters}>
                    <LmsFilterBar
                        actions={
                            <>
                                <Button type="submit" variant="outline">
                                    <Search className="size-4" />
                                    {t('actions.filter')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={resetFilters}
                                >
                                    {t('actions.reset')}
                                </Button>
                            </>
                        }
                    >
                        <div className="relative min-w-64 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={draftFilters.q}
                                onChange={(event) =>
                                    setDraftFilters((current) => ({
                                        ...current,
                                        q: event.target.value,
                                    }))
                                }
                                className="pl-9"
                                placeholder={t('filters.search')}
                            />
                        </div>
                        <Select
                            value={draftFilters.assetType}
                            onValueChange={(assetType) =>
                                setDraftFilters((current) => ({
                                    ...current,
                                    assetType: assetType ?? 'all',
                                }))
                            }
                        >
                            <SelectTrigger className="min-w-44">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    {t('filters.all_types')}
                                </SelectItem>
                                {options.assetTypes.map((assetType) => (
                                    <SelectItem
                                        key={assetType}
                                        value={assetType}
                                    >
                                        {assetType}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <span className="text-sm text-muted-foreground">
                            {resultLabel}
                        </span>
                    </LmsFilterBar>
                </form>

                {assets.data.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.title')}
                        description={t('empty.description')}
                    />
                ) : (
                    <MediaTable assets={assets.data} />
                )}
            </div>
        </>
    );
}

function toMediaQuery(filters: MediaFilters) {
    return {
        q: filters.q,
        asset_type: filters.assetType,
    };
}

function MediaTable({ assets }: { assets: MediaAssetSummary[] }) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <LmsTableShell>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('table.asset')}</TableHead>
                    <TableHead>{t('table.type')}</TableHead>
                    <TableHead>{t('table.size')}</TableHead>
                    <TableHead>{t('table.attachments')}</TableHead>
                    <TableHead>{t('table.updated')}</TableHead>
                    <TableHead className="w-28 text-right">
                        {t('table.actions')}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {assets.map((asset) => (
                    <TableRow key={asset.id}>
                        <TableCell>
                            {asset.can.view ? (
                                <Link
                                    href={mediaShow(asset.id)}
                                    className="block font-medium text-foreground hover:underline"
                                >
                                    {asset.title ?? asset.originalName}
                                </Link>
                            ) : (
                                <div className="font-medium">
                                    {asset.title ?? asset.originalName}
                                </div>
                            )}
                            <div className="text-xs text-muted-foreground">
                                {asset.originalName}
                            </div>
                        </TableCell>
                        <TableCell>{asset.assetType}</TableCell>
                        <TableCell>{asset.sizeBytes}</TableCell>
                        <TableCell>{asset.attachmentsCount}</TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                            {dates.dateTime(asset.updatedAt)}
                        </TableCell>
                        <TableCell>
                            <div className="flex justify-end gap-1">
                                {asset.can.view ? (
                                    <Button asChild size="icon" variant="ghost">
                                        <Link href={mediaShow(asset.id)}>
                                            <Eye className="size-4" />
                                            <span className="sr-only">
                                                {t('actions.view')}
                                            </span>
                                        </Link>
                                    </Button>
                                ) : null}
                                {asset.can.view ? (
                                    <Button asChild size="icon" variant="ghost">
                                        <Link href={mediaDownload(asset.id)}>
                                            <Download className="size-4" />
                                            <span className="sr-only">
                                                {t('actions.download')}
                                            </span>
                                        </Link>
                                    </Button>
                                ) : null}
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </LmsTableShell>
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
        <div>
            <Label className="mb-2 block text-sm font-medium">{label}</Label>
            {children}
            {error ? (
                <p className="mt-1 text-xs text-destructive">{error}</p>
            ) : null}
        </div>
    );
}
