export type User = {
    id: string;
    company_id: string;
    name: string;
    email: string;
    avatar?: string;
    avatar_path?: string | null;
    status?: string;
    privacy_level?: number;
    preferred_locale?: string;
    preferred_answer_language?: string | null;
    timezone?: string | null;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Company = {
    id: string;
    name: string;
    slug: string;
};

export type NotificationItem = {
    id: string;
    type: string;
    title: string;
    body: string | null;
    url: string | null;
    category: string;
    readAt: string | null;
    createdAt: string | null;
};

export type NotificationCenter = {
    unreadCount: number;
    items: NotificationItem[];
};

export type AuthRole = {
    value: string;
    label: string;
};

export type Auth = {
    user: User;
    roles: AuthRole[];
    permissions: string[];
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
