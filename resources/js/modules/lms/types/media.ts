import type { LmsPaginatorLinks, LmsPaginatorMeta } from './content';

export type MediaAssetSummary = {
    id: string;
    title: string | null;
    originalName: string;
    mimeType: string;
    assetType: string;
    sizeBytes: number;
    attachmentsCount: number;
    updatedAt: string | null;
    can: {
        view: boolean;
        update: boolean;
        delete: boolean;
    };
};

export type MediaAssetDetail = MediaAssetSummary & {
    disk: string;
    path: string;
    previewAvailable: boolean;
    previewUrl: string;
    checksum: string | null;
    metadata: Record<string, unknown>;
    uploadedBy: string | null;
    createdAt: string | null;
};

export type MediaAttachmentSummary = {
    id: string;
    attachableType: string;
    attachableId: string;
    attachableLabel: string | null;
    purpose: string | null;
    displayOrder: number | null;
};

export type MediaPaginator = {
    data: MediaAssetSummary[];
    meta: LmsPaginatorMeta;
    links: LmsPaginatorLinks;
};

export type MediaFilters = {
    q: string;
    assetType: string;
};

export type MediaOptions = {
    assetTypes: string[];
};

export type MediaPageCan = {
    manageMedia: boolean;
};

export type MediaUploadForm = {
    file: File | null;
    title: string;
    asset_type: string;
    metadata_json: null;
};
