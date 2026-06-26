import type { TranslationTree } from '@/shared/lib/translation';
import type { Auth, Company, NotificationCenter } from '@/shared/types/auth';
import '@inertiajs/core';

declare module 'react' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: string;
            supportedLocales: Record<string, string>;
            translationNamespace: string | null;
            translations: TranslationTree;
            auth: Auth;
            notificationCenter: NotificationCenter;
            sidebarOpen: boolean;
            currentCompany: Company | null;
            [key: string]: unknown;
        };
    }
}
