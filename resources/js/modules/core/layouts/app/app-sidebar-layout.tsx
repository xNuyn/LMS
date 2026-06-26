import * as React from 'react';
import { AppSidebar } from '@/shared/components/app-sidebar';
import { SiteHeader } from '@/shared/components/site-header';
import { SidebarInset, SidebarProvider } from '@/shared/components/ui/sidebar';
import type { AppLayoutProps } from '@/shared/types';

export default function AppSidebarLayout({ children }: AppLayoutProps) {
    return (
        <SidebarProvider
            style={
                {
                    '--sidebar-width': 'calc(var(--spacing) * 72)',
                    '--header-height': 'calc(var(--spacing) * 12)',
                } as React.CSSProperties
            }
        >
            <AppSidebar variant="inset" />
            <SidebarInset>
                <SiteHeader />
                {children}
            </SidebarInset>
        </SidebarProvider>
    );
}
