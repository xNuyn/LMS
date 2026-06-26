import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Download, FileText, Save } from 'lucide-react';
import { LmsEmptyState, LmsTableShell } from '@/modules/lms/components/common';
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
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    download as mediaDownload,
    index as mediaIndex,
    update as mediaUpdate,
} from '@/routes/lms/media';
import type {
    MediaAssetDetail,
    MediaAttachmentSummary,
    MediaOptions,
} from '@/modules/lms/types';
import type { FormEvent } from 'react';

type Props = {
    asset: MediaAssetDetail;
    attachments: MediaAttachmentSummary[];
    options: MediaOptions;
    can: {
        updateAsset: boolean;
        downloadAsset: boolean;
    };
};

export default function MediaShow({ asset, attachments, can, options }: Props) {
    const { t } = useTranslation();
    const form = useForm({
        title: asset.title ?? '',
        asset_type: asset.assetType,
        metadata_json: JSON.stringify(asset.metadata ?? {}, null, 2),
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.patch(
            mediaUpdate(asset.id).url,
            {
                title: form.data.title,
                asset_type: form.data.asset_type,
                metadata_json:
                    form.data.metadata_json.trim() === ''
                        ? null
                        : JSON.parse(form.data.metadata_json),
            },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title={asset.title ?? asset.originalName} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {asset.title ?? asset.originalName}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {asset.originalName} · {asset.mimeType} ·{' '}
                            {asset.sizeBytes}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link href={mediaIndex()}>
                                <ArrowLeft className="size-4" />
                                {t('actions.back')}
                            </Link>
                        </Button>
                        {can.downloadAsset ? (
                            <Button asChild>
                                <Link href={mediaDownload(asset.id)}>
                                    <Download className="size-4" />
                                    {t('actions.download')}
                                </Link>
                            </Button>
                        ) : null}
                    </div>
                </div>

                <div className="grid gap-5 xl:grid-cols-[24rem_1fr]">
                    <form
                        onSubmit={submit}
                        className="grid gap-4 rounded-lg border bg-background p-4"
                    >
                        <Field label={t('form.title')}>
                            <Input
                                disabled={!can.updateAsset}
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                            />
                        </Field>
                        <Field label={t('form.asset_type')}>
                            <Select
                                disabled={!can.updateAsset}
                                value={form.data.asset_type}
                                onValueChange={(assetType) =>
                                    form.setData(
                                        'asset_type',
                                        assetType ?? asset.assetType,
                                    )
                                }
                            >
                                <SelectTrigger>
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
                        <Field label={t('form.metadata')}>
                            <Textarea
                                disabled={!can.updateAsset}
                                value={form.data.metadata_json}
                                onChange={(event) =>
                                    form.setData(
                                        'metadata_json',
                                        event.target.value,
                                    )
                                }
                                className="min-h-48 font-mono text-xs"
                            />
                        </Field>
                        {can.updateAsset ? (
                            <Button type="submit" disabled={form.processing}>
                                <Save className="size-4" />
                                {t('actions.save')}
                            </Button>
                        ) : null}
                    </form>

                    <div className="grid gap-5">
                        <section className="rounded-lg border bg-background">
                            <div className="border-b px-4 py-3 font-medium">
                                {t('preview.title')}
                            </div>
                            <MediaPreview
                                asset={asset}
                                downloadLabel={t('actions.download')}
                                missingLabel={t('preview.missing')}
                                unsupportedLabel={t('preview.unsupported')}
                            />
                        </section>

                        <section className="rounded-lg border bg-background">
                            <div className="border-b px-4 py-3 font-medium">
                                {t('usage.title')}
                            </div>
                            {attachments.length === 0 ? (
                                <div className="p-4">
                                    <LmsEmptyState
                                        size="compact"
                                        title={t('usage.empty')}
                                    />
                                </div>
                            ) : (
                                <LmsTableShell>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>
                                                {t('usage.target')}
                                            </TableHead>
                                            <TableHead>
                                                {t('usage.purpose')}
                                            </TableHead>
                                            <TableHead className="text-right">
                                                {t('usage.order')}
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {attachments.map((attachment) => (
                                            <TableRow key={attachment.id}>
                                                <TableCell>
                                                    <div className="font-medium">
                                                        {
                                                            attachment.attachableLabel
                                                        }
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {
                                                            attachment.attachableType
                                                        }
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    {attachment.purpose ?? '-'}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {attachment.displayOrder ??
                                                        0}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </LmsTableShell>
                            )}
                        </section>
                    </div>
                </div>
            </div>
        </>
    );
}

function MediaPreview({
    asset,
    downloadLabel,
    missingLabel,
    unsupportedLabel,
}: {
    asset: MediaAssetDetail;
    downloadLabel: string;
    missingLabel: string;
    unsupportedLabel: string;
}) {
    if (!asset.previewAvailable) {
        return (
            <UnavailablePreview
                asset={asset}
                downloadLabel={downloadLabel}
                message={missingLabel}
            />
        );
    }

    const previewKind = mediaPreviewKind(asset.mimeType);

    if (previewKind === 'image') {
        return (
            <div className="bg-muted/30 p-4">
                <img
                    src={asset.previewUrl}
                    alt={asset.title ?? asset.originalName}
                    className="max-h-[32rem] w-full rounded-md object-contain"
                />
            </div>
        );
    }

    if (previewKind === 'video') {
        return (
            <div className="bg-muted/30 p-4">
                <video
                    src={asset.previewUrl}
                    controls
                    className="max-h-[32rem] w-full rounded-md bg-black"
                />
            </div>
        );
    }

    if (previewKind === 'audio') {
        return (
            <div className="bg-muted/30 p-4">
                <audio src={asset.previewUrl} controls className="w-full" />
            </div>
        );
    }

    if (previewKind === 'frame') {
        return (
            <iframe
                title={asset.title ?? asset.originalName}
                src={asset.previewUrl}
                className="h-[32rem] w-full rounded-b-lg bg-muted/30"
            />
        );
    }

    return (
        <UnavailablePreview
            asset={asset}
            downloadLabel={downloadLabel}
            message={unsupportedLabel}
        />
    );
}

function UnavailablePreview({
    asset,
    downloadLabel,
    message,
}: {
    asset: MediaAssetDetail;
    downloadLabel: string;
    message: string;
}) {
    return (
        <div className="flex min-h-64 flex-col items-center justify-center gap-3 bg-muted/30 p-6 text-center">
            <FileText className="size-8 text-muted-foreground" />
            <p className="text-sm text-muted-foreground">{message}</p>
            <Button asChild variant="outline">
                <Link href={mediaDownload(asset.id)}>
                    <Download className="size-4" />
                    {downloadLabel}
                </Link>
            </Button>
        </div>
    );
}

function mediaPreviewKind(
    mimeType: string,
): 'audio' | 'frame' | 'image' | 'unsupported' | 'video' {
    if (mimeType.startsWith('image/')) {
        return 'image';
    }

    if (mimeType.startsWith('video/')) {
        return 'video';
    }

    if (mimeType.startsWith('audio/')) {
        return 'audio';
    }

    if (['application/pdf', 'text/plain', 'text/html'].includes(mimeType)) {
        return 'frame';
    }

    return 'unsupported';
}

function Field({
    children,
    label,
}: {
    children: React.ReactNode;
    label: string;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
        </div>
    );
}
