import type { InertiaLinkProps } from '@inertiajs/react';
import type { Icon } from '@tabler/icons-react';

export type SidebarModuleKey = 'core' | 'lms';

export type SidebarNavItem = {
    key: string;
    title: string;
    translationKey?: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: Icon;
    activeUrls?: string[];
    permission?: string;
    permissionsAny?: string[];
    rolesAny?: string[];
    isEnabled?: boolean;
    isActive?: boolean;
};

export type SidebarNavGroup = {
    key: string;
    title: string;
    translationKey?: string;
    items: SidebarNavItem[];
};

export type SidebarDocumentItem = {
    key: string;
    name: string;
    translationKey?: string;
    href: string;
    icon: Icon;
    permission?: string;
    permissionsAny?: string[];
    rolesAny?: string[];
    isEnabled?: boolean;
};

export type SidebarNavigation = {
    main: SidebarNavItem[];
    groups?: SidebarNavGroup[];
    secondary?: SidebarNavItem[];
    documents?: SidebarDocumentItem[];
};

export function resolveSidebarModule(url: string): SidebarModuleKey {
    if (
        url === '/lms' ||
        url.startsWith('/lms/') ||
        url.startsWith('/settings/')
    ) {
        return 'lms';
    }

    return 'core';
}

export function isSidebarItemActive(
    currentUrl: string,
    href: NonNullable<InertiaLinkProps['href']>,
    activeUrls: string[] = [],
): boolean {
    if (
        activeUrls.some(
            (activeUrl) =>
                currentUrl === activeUrl ||
                currentUrl.startsWith(`${activeUrl}/`),
        )
    ) {
        return true;
    }

    if (typeof href !== 'string') {
        return currentUrl === href.url || currentUrl.startsWith(`${href.url}/`);
    }

    if (href === '#') {
        return false;
    }

    return currentUrl === href || currentUrl.startsWith(`${href}/`);
}
