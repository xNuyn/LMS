'use client';

import { Link, usePage } from '@inertiajs/react';
import * as React from 'react';

import AppLogoIcon from '@/modules/core/components/layout/app-logo-icon';
import { coreSidebarNavigation } from '@/modules/core/navigation';
import { lmsSidebarNavigation } from '@/modules/lms/navigation';
import { NavDocuments } from '@/shared/components/nav-documents';
import { NavGroup } from '@/shared/components/nav-group';
import { NavMain } from '@/shared/components/nav-main';
import { NavSecondary } from '@/shared/components/nav-secondary';
import { NavUser } from '@/shared/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/shared/components/ui/sidebar';
import { useTranslation } from '@/shared/hooks/use-translation';
import { userAvatarUrl } from '@/shared/lib/avatar';
import {
    isSidebarItemActive,
    resolveSidebarModule,
} from '@/shared/navigation/sidebar';
import { dashboard as dashboardRoute } from '@/routes';
import { dashboard as lmsDashboardRoute } from '@/routes/lms';
import { dashboard as lmsTeacherDashboardRoute } from '@/routes/lms/teacher';
import type {
    SidebarDocumentItem,
    SidebarNavGroup,
    SidebarModuleKey,
    SidebarNavigation,
    SidebarNavItem,
} from '@/shared/navigation/sidebar';

const sidebarNavigation = {
    core: coreSidebarNavigation,
    lms: lmsSidebarNavigation,
} satisfies Record<SidebarModuleKey, SidebarNavigation>;

const hasNavigationAccess = (
    permissions: string[],
    roles: string[],
    permission?: string,
    permissionsAny: string[] = [],
    rolesAny: string[] = [],
): boolean => {
    const hasPermissionRule =
        permission !== undefined || permissionsAny.length > 0;
    const hasRoleRule = rolesAny.length > 0;

    if (!hasPermissionRule && !hasRoleRule) {
        return true;
    }

    const matchesPermission =
        hasPermissionRule &&
        (!permission || permissions.includes(permission)) &&
        (permissionsAny.length === 0 ||
            permissionsAny.some((candidate) =>
                permissions.includes(candidate),
            ));
    const matchesRole =
        hasRoleRule && rolesAny.some((candidate) => roles.includes(candidate));

    return matchesPermission || matchesRole;
};

const enabledNavItems = (
    items: SidebarNavItem[] = [],
    permissions: string[] = [],
    roles: string[] = [],
): SidebarNavItem[] => {
    return items.filter(
        (item) =>
            item.isEnabled !== false &&
            hasNavigationAccess(
                permissions,
                roles,
                item.permission,
                item.permissionsAny,
                item.rolesAny,
            ),
    );
};

const enabledNavGroups = (
    groups: SidebarNavGroup[] = [],
    permissions: string[] = [],
    roles: string[] = [],
): SidebarNavGroup[] => {
    return groups
        .map((group) => ({
            ...group,
            items: enabledNavItems(group.items, permissions, roles),
        }))
        .filter((group) => group.items.length > 0);
};

const enabledDocumentItems = (
    items: SidebarDocumentItem[] = [],
    permissions: string[] = [],
    roles: string[] = [],
): SidebarDocumentItem[] => {
    return items.filter(
        (item) =>
            item.isEnabled !== false &&
            hasNavigationAccess(
                permissions,
                roles,
                item.permission,
                item.permissionsAny,
                item.rolesAny,
            ),
    );
};

const resolveNavItem = (
    item: SidebarNavItem,
    currentUrl: string,
    translate: ReturnType<typeof useTranslation>['t'],
): SidebarNavItem => ({
    ...item,
    title: item.translationKey
        ? translate(item.translationKey, { fallback: item.title })
        : item.title,
    isActive: isSidebarItemActive(currentUrl, item.href, item.activeUrls),
});

export function AppSidebar({ ...props }: React.ComponentProps<typeof Sidebar>) {
    const { auth } = usePage().props;
    const { t } = useTranslation();
    const currentUrl = usePage().url;
    const activeModule = resolveSidebarModule(currentUrl);
    const navigation = sidebarNavigation[activeModule];
    const permissions = auth.permissions ?? [];
    const roles = auth.roles?.map((role) => role.value) ?? [];
    const brandHref =
        activeModule === 'lms' &&
        !permissions.some((permission) =>
            ['company.view', 'user.view'].includes(permission),
        )
            ? permissions.includes('lms.dashboard.view')
                ? lmsDashboardRoute()
                : lmsTeacherDashboardRoute()
            : dashboardRoute();

    if (!auth.user) {
        return null;
    }

    const user = {
        name: auth.user.name,
        email: auth.user.email,
        avatar: userAvatarUrl(auth.user),
        roleLabel: auth.roles?.map((role) => role.label).join(', ') ?? '',
    };
    const navMain = enabledNavItems(navigation.main, permissions, roles).map(
        (item) => resolveNavItem(item, currentUrl, t),
    );
    const navGroups = enabledNavGroups(
        navigation.groups,
        permissions,
        roles,
    ).map((group) => ({
        ...group,
        title: group.translationKey
            ? t(group.translationKey, { fallback: group.title })
            : group.title,
        items: group.items.map((item) => resolveNavItem(item, currentUrl, t)),
    }));
    const navSecondary = enabledNavItems(
        navigation.secondary,
        permissions,
        roles,
    ).map((item) => resolveNavItem(item, currentUrl, t));
    const documents = enabledDocumentItems(
        navigation.documents,
        permissions,
        roles,
    );

    return (
        <Sidebar collapsible="offcanvas" {...props}>
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            asChild
                            className="data-[slot=sidebar-menu-button]:p-1.5!"
                        >
                            <Link href={brandHref}>
                                <AppLogoIcon
                                    className="size-7 shrink-0"
                                    alt="OpenDev"
                                />
                                <span className="text-base font-semibold">
                                    OpenDev
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent>
                <NavMain items={navMain} />
                {navGroups.map((group) => (
                    <NavGroup key={group.key} group={group} />
                ))}
                {documents.length > 0 && <NavDocuments items={documents} />}
                {navSecondary.length > 0 && (
                    <NavSecondary items={navSecondary} className="mt-auto" />
                )}
            </SidebarContent>
            <SidebarFooter>
                <NavUser user={user} />
            </SidebarFooter>
        </Sidebar>
    );
}
