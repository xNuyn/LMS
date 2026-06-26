import { createInertiaApp } from '@inertiajs/react';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import AppLayout from '@/modules/core/layouts/app-layout';
import AuthLayout from '@/modules/core/layouts/auth-layout';
import SettingsLayout from '@/modules/core/layouts/settings/layout';
import StudentLayout from '@/modules/lms/layouts/student-layout';
import { Toaster } from '@/shared/components/ui/sonner';
import { TooltipProvider } from '@/shared/components/ui/tooltip';
import { initializeTheme } from '@/shared/hooks/use-appearance';
import { useFlashToast } from '@/shared/hooks/use-flash-toast';
import type { ResolvedComponent } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { Root } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

declare global {
    interface Window {
        __inertiaRoot?: Root;
        __inertiaRootElement?: HTMLElement;
    }
}

type PageModule = {
    default: ResolvedComponent;
};

const pages = {
    ...import.meta.glob<PageModule>('./modules/core/pages/**/*.tsx'),
    ...import.meta.glob<PageModule>('./modules/lms/pages/**/*.tsx'),
};

const getPageCandidates = (name: string): string[] => {
    if (name.startsWith('lms/')) {
        return [`./modules/lms/pages/${name.slice(4)}.tsx`];
    }

    return [`./modules/core/pages/${name}.tsx`];
};

const resolveModulePage = async (name: string): Promise<ResolvedComponent> => {
    for (const pageCandidate of getPageCandidates(name)) {
        const pageLoader = pages[pageCandidate];

        if (pageLoader) {
            return (await pageLoader()).default;
        }
    }

    throw new Error(`Unable to resolve page component: ${name}`);
};

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => resolveModulePage(name),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name === 'error':
                return null;
            case name.startsWith('lms/invitations/'):
                return null;
            case name.startsWith('lms/err/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            case name.startsWith('lms/student/'):
                return StudentLayout;
            default:
                return AppLayout;
        }
    },
    setup({ el, App, props }) {
        const app = (
            <StrictMode>
                <AppProviders>
                    <App {...props} />
                </AppProviders>
            </StrictMode>
        );

        if (!el) {
            return app;
        }

        if (el.hasAttribute('data-server-rendered')) {
            el.innerHTML = '';
        }

        if (window.__inertiaRoot && window.__inertiaRootElement === el) {
            window.__inertiaRoot.render(app);
            return;
        }

        window.__inertiaRoot = createRoot(el);
        window.__inertiaRootElement = el;
        window.__inertiaRoot.render(app);
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();

function AppProviders({ children }: { children: ReactNode }) {
    useFlashToast();

    return (
        <TooltipProvider delayDuration={0}>
            {children}
            <Toaster />
        </TooltipProvider>
    );
}
