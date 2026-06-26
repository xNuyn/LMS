import {
    IconAlertTriangle,
    IconCards,
    IconDashboard,
    IconDatabase,
    IconFileWord,
    IconHelp,
    IconLayoutGrid,
    IconLayoutList,
    IconReport,
    IconSearch,
    IconSettings,
    IconTableOptions,
    IconUsers,
} from '@tabler/icons-react';

import { dashboard as dashboardRoute } from '@/routes';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as modulesIndex } from '@/routes/modules';
import { edit as profileEdit } from '@/routes/profile';
import {
    dialogs as sampleDialogs,
    errors as sampleErrors,
    index as sampleIndex,
    workbench as sampleWorkbench,
} from '@/routes/sample';
import type { SidebarNavigation } from '@/shared/navigation/sidebar';

const coreManagementPermissions = ['company.view', 'user.view'];

export const coreSidebarNavigation: SidebarNavigation = {
    main: [
        {
            key: 'dashboard',
            title: 'Dashboard',
            translationKey: 'common.navigation.dashboard',
            href: dashboardRoute(),
            icon: IconDashboard,
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
        {
            key: 'modules',
            title: 'Modules',
            translationKey: 'common.navigation.modules',
            href: modulesIndex(),
            icon: IconLayoutGrid,
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
        {
            key: 'admin-users',
            title: 'Users',
            translationKey: 'common.navigation.users',
            href: adminUsersIndex(),
            icon: IconUsers,
            activeUrls: ['/admin/users'],
            permission: 'user.view',
            isEnabled: true,
        },
        {
            key: 'sample-list',
            title: 'Sample CRUD',
            translationKey: 'common.navigation.sample_crud',
            href: sampleIndex(),
            icon: IconLayoutList,
            activeUrls: [
                '/sample-list',
                '/sample-create',
                '/sample-detail',
                '/sample-update',
            ],
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
        {
            key: 'sample-workbench',
            title: 'Sample Workbench',
            translationKey: 'common.navigation.sample_workbench',
            href: sampleWorkbench(),
            icon: IconTableOptions,
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
        {
            key: 'sample-dialogs',
            title: 'Sample Dialogs',
            translationKey: 'common.navigation.sample_dialogs',
            href: sampleDialogs(),
            icon: IconCards,
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
        {
            key: 'sample-errors',
            title: 'Sample Errors',
            translationKey: 'common.navigation.sample_errors',
            href: sampleErrors(),
            icon: IconAlertTriangle,
            activeUrls: [
                '/sample-errors',
                '/sample-error-400',
                '/sample-error-403',
                '/sample-error-404',
                '/sample-error-500',
            ],
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
    ],
    secondary: [
        {
            key: 'settings',
            title: 'Settings',
            href: profileEdit(),
            icon: IconSettings,
            isEnabled: true,
        },
        {
            key: 'help',
            title: 'Get Help',
            href: '#',
            icon: IconHelp,
            isEnabled: true,
        },
        {
            key: 'search',
            title: 'Search',
            href: '#',
            icon: IconSearch,
            isEnabled: true,
        },
    ],
    documents: [
        {
            key: 'data-library',
            name: 'Data Library',
            href: '#',
            icon: IconDatabase,
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
        {
            key: 'reports',
            name: 'Reports',
            href: '#',
            icon: IconReport,
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
        {
            key: 'word-assistant',
            name: 'Word Assistant',
            href: '#',
            icon: IconFileWord,
            permissionsAny: coreManagementPermissions,
            isEnabled: true,
        },
    ],
};
