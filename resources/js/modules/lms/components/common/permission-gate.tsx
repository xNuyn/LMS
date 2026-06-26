import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

type PermissionGateProps = {
    permission?: string;
    allOf?: string[];
    anyOf?: string[];
    fallback?: ReactNode;
    children: ReactNode;
};

const useSharedPermissions = (): string[] => {
    const permissions = usePage().props.auth?.permissions;

    return Array.isArray(permissions) ? permissions : [];
};

export function PermissionGate({
    allOf = [],
    anyOf = [],
    children,
    fallback = null,
    permission,
}: PermissionGateProps) {
    const permissions = useSharedPermissions();
    const requiredPermissions = permission ? [permission, ...allOf] : allOf;
    const hasRequiredPermissions = requiredPermissions.every((item) =>
        permissions.includes(item),
    );
    const hasAnyPermission =
        anyOf.length === 0 || anyOf.some((item) => permissions.includes(item));

    if (!hasRequiredPermissions || !hasAnyPermission) {
        return fallback;
    }

    return children;
}
