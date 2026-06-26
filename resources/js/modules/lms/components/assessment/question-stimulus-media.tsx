import { FileAudio, FileImage, FileVideo } from 'lucide-react';
import { preview as mediaPreview } from '@/routes/lms/media';
import type { JsonValue } from '@/modules/lms/types';

type StimulusMediaType = 'audio' | 'image' | 'video';
type StimulusMediaItem = {
    type: StimulusMediaType;
    url?: string;
    mediaAssetId?: string;
    title?: string;
    caption?: string;
    alt?: string;
    transcript?: string;
};

export function QuestionStimulusMedia({ stimulus }: { stimulus?: unknown }) {
    const items = mediaItemsFromStimulus(stimulus as JsonValue);

    if (items.length === 0) {
        return null;
    }

    return (
        <div className="mt-4 grid gap-3">
            {items.map((item, index) => (
                <StimulusMediaCard
                    key={`${item.type}-${item.url ?? item.mediaAssetId ?? index}`}
                    item={item}
                />
            ))}
        </div>
    );
}

function StimulusMediaCard({ item }: { item: StimulusMediaItem }) {
    const url = item.mediaAssetId
        ? mediaPreview(item.mediaAssetId).url
        : item.url;

    if (!url) {
        return null;
    }

    return (
        <figure className="rounded-lg border bg-muted/20 p-3">
            <div className="mb-2 flex items-center gap-2 text-sm font-medium">
                {mediaTypeIcon(item.type)}
                <span>{item.title || item.caption || item.type}</span>
            </div>
            {item.type === 'image' ? (
                <img
                    src={url}
                    alt={item.alt ?? item.title ?? item.caption ?? ''}
                    className="max-h-96 w-full rounded-md object-contain"
                />
            ) : null}
            {item.type === 'audio' ? (
                <audio src={url} controls className="w-full" />
            ) : null}
            {item.type === 'video' ? (
                <video
                    src={url}
                    controls
                    className="max-h-[28rem] w-full rounded-md"
                />
            ) : null}
            {item.caption ? (
                <figcaption className="mt-2 text-sm text-muted-foreground">
                    {item.caption}
                </figcaption>
            ) : null}
            {item.transcript ? (
                <p className="mt-2 rounded-md bg-background p-2 text-sm whitespace-pre-wrap">
                    {item.transcript}
                </p>
            ) : null}
        </figure>
    );
}

function mediaTypeIcon(type: StimulusMediaType) {
    if (type === 'audio') {
        return <FileAudio className="size-4" />;
    }

    if (type === 'video') {
        return <FileVideo className="size-4" />;
    }

    return <FileImage className="size-4" />;
}

function mediaItemsFromStimulus(value: JsonValue): StimulusMediaItem[] {
    if (!isRecord(value)) {
        return [];
    }

    const media = Array.isArray(value.media) ? value.media : [];

    if (media.length > 0) {
        return media.filter(isRecord).map((item) => ({
            type: mediaTypeValue(item.type ?? item.media_type),
            url: stringValue(item.url ?? item.path),
            mediaAssetId: stringValue(item.media_asset_id),
            title: stringValue(item.title),
            caption: stringValue(item.caption),
            alt: stringValue(item.alt),
            transcript: stringValue(item.transcript),
        }));
    }

    if (value.media_type || value.path || value.url) {
        return [
            {
                type: mediaTypeValue(value.media_type),
                url: stringValue(value.url ?? value.path),
                title: stringValue(value.title),
                caption: stringValue(value.caption),
                alt: stringValue(value.alt),
                transcript: stringValue(value.transcript),
            },
        ];
    }

    return [];
}

function mediaTypeValue(value: unknown): StimulusMediaType {
    if (value === 'audio' || value === 'video') {
        return value;
    }

    return 'image';
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function stringValue(value: unknown): string {
    if (value === null || value === undefined) {
        return '';
    }

    return String(value);
}
