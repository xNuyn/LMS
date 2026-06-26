import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/modules/core/components/layout/app-logo-icon';
import { cn } from '@/shared/lib/utils';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/shared/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
    hideHeader = false,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-5 bg-background p-5 sm:p-6 md:p-10">
            <div className={cn('w-full', hideHeader ? 'max-w-lg' : 'max-w-sm')}>
                <div className="flex flex-col gap-6">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="flex flex-col items-center gap-2 font-medium"
                        >
                            <div className="mb-1 flex h-9 w-9 items-center justify-center rounded-md">
                                <AppLogoIcon className="size-9 fill-current text-[var(--foreground)] dark:text-white" />
                            </div>
                            <span className="sr-only">{title}</span>
                        </Link>

                        {!hideHeader && (
                            <div className="space-y-2 text-center">
                                <h1 className="text-xl font-medium">{title}</h1>
                                <p className="text-center text-sm text-muted-foreground">
                                    {description}
                                </p>
                            </div>
                        )}
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
