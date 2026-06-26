import type { User } from '@/shared/types';

export function userAvatarUrl(
    user: Pick<User, 'avatar' | 'avatar_path'>,
): string {
    const uploadedAvatar = normalizedAvatarUrl(user.avatar_path);

    if (uploadedAvatar !== '') {
        return uploadedAvatar;
    }

    return normalizedAvatarUrl(user.avatar);
}

function normalizedAvatarUrl(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    if (value.startsWith('http') || value.startsWith('/')) {
        return value;
    }

    return `/storage/${value}`;
}
