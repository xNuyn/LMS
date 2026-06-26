import { Link } from '@inertiajs/react';
import Heading from '@/modules/core/components/common/heading';
import { Button } from '@/shared/components/ui/button';
import { Separator } from '@/shared/components/ui/separator';
import { useCurrentUrl } from '@/shared/hooks/use-current-url';
import { useTranslation } from '@/shared/hooks/use-translation';
import { cn, toUrl } from '@/shared/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/shared/types';
import type { PropsWithChildren } from 'react';

const getSidebarNavItems = (t: any): NavItem[] => [
    {
        title: t('profile.title'),
        href: edit(),
        icon: null,
    },
    {
        title: t('security.title'),
        href: editSecurity(),
        icon: null,
    },
    {
        title: t('appearance.title'),
        href: editAppearance(),
        icon: null,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { t } = useTranslation({ namespace: 'core.settings' });
    const sidebarNavItems = getSidebarNavItems(t);

    return (
        <div className="px-4 py-6">
            <Heading
                title={t('title')}
                description={t('profile.description')}
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label="Settings"
                    >
                        {sidebarNavItems.map((item, index) => (
                            <Button
                                key={`${toUrl(item.href)}-${index}`}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-muted': isCurrentOrParentUrl(item.href),
                                })}
                            >
                                <Link href={item.href}>
                                    {item.icon && (
                                        <item.icon className="h-4 w-4" />
                                    )}
                                    {item.title}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
