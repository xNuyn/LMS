'use client';

import { Link } from '@inertiajs/react';
import * as React from 'react';

import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/shared/components/ui/sidebar';
import type { SidebarNavItem } from '@/shared/navigation/sidebar';

export function NavSecondary({
    items,
    ...props
}: {
    items: SidebarNavItem[];
} & React.ComponentPropsWithoutRef<typeof SidebarGroup>) {
    return (
        <SidebarGroup {...props}>
            <SidebarGroupContent>
                <SidebarMenu>
                    {items.map((item) => (
                        <SidebarMenuItem key={item.key}>
                            <SidebarMenuButton asChild>
                                {item.href === '#' ? (
                                    <button type="button">
                                        {item.icon && <item.icon />}
                                        <span>{item.title}</span>
                                    </button>
                                ) : (
                                    <Link href={item.href}>
                                        {item.icon && <item.icon />}
                                        <span>{item.title}</span>
                                    </Link>
                                )}
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    ))}
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    );
}
