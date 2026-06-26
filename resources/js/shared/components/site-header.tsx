import { router } from '@inertiajs/react';
import { Check, Languages } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ModeToggle } from '@/shared/components/mode-toggle';
import { NavNotifications } from '@/shared/components/nav-notifications';
import { Button } from '@/shared/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/shared/components/ui/dropdown-menu';
import { Separator } from '@/shared/components/ui/separator';
import { SidebarTrigger } from '@/shared/components/ui/sidebar';
import { useTranslation } from '@/shared/hooks/use-translation';
import { update as localeUpdate } from '@/routes/locale';

export function SiteHeader() {
    const { locale, supportedLocales, t } = useTranslation();
    const [pendingLocale, setPendingLocale] = useState<string | null>(null);
    const languageOptions = Object.entries(supportedLocales);
    const pageTitle = t('title', { fallback: t('common.app.name') });

    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);

    function switchLocale(nextLocale: string) {
        if (nextLocale === locale || pendingLocale !== null) {
            return;
        }

        setPendingLocale(nextLocale);

        router.patch(
            localeUpdate().url,
            { locale: nextLocale },
            {
                preserveScroll: true,
                preserveState: false,
                onFinish: () => setPendingLocale(null),
            },
        );
    }

    return (
        <header className="flex h-(--header-height) shrink-0 items-center gap-2 border-b transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-(--header-height)">
            <div className="flex w-full items-center gap-1 px-4 lg:gap-2 lg:px-6">
                <SidebarTrigger className="-ml-1" />
                <Separator
                    orientation="vertical"
                    className="mx-2 data-[orientation=vertical]:h-4"
                />
                <h1 className="truncate text-base font-medium">{pageTitle}</h1>
                <div className="ml-auto flex items-center gap-2">
                    <ModeToggle />
                    <NavNotifications />
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-8 gap-1.5 px-2.5"
                                aria-label={t('common.language.label')}
                            >
                                <Languages className="size-4" />
                                <span className="text-xs font-semibold uppercase">
                                    {locale}
                                </span>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            {languageOptions.map(([language, label]) => (
                                <DropdownMenuItem
                                    key={language}
                                    disabled={pendingLocale === language}
                                    onClick={() => switchLocale(language)}
                                >
                                    <span className="w-6 text-xs font-semibold uppercase">
                                        {language}
                                    </span>
                                    <span>{label}</span>
                                    {locale === language && (
                                        <Check className="ml-auto size-4" />
                                    )}
                                </DropdownMenuItem>
                            ))}
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>
    );
}
