import { cn } from '@/shared/lib/utils';
import type { ReactNode } from 'react';

type StudentHeroProps = {
    action?: ReactNode;
    aside?: ReactNode;
    badge?: ReactNode;
    className?: string;
    description?: ReactNode;
    title: ReactNode;
};

export function StudentHero({
    action,
    aside,
    badge,
    className,
    description,
    title,
}: StudentHeroProps) {
    return (
        <section
            className={cn(
                'student-hero overflow-hidden rounded-3xl p-5 sm:p-6 lg:p-8',
                className,
            )}
        >
            <div
                className={cn(
                    'grid gap-6 lg:items-end',
                    aside && 'lg:grid-cols-[minmax(0,1fr)_22rem]',
                )}
            >
                <div className="min-w-0 space-y-5">
                    {badge}
                    <div className="space-y-3">
                        <h1 className="max-w-3xl text-3xl font-semibold tracking-normal text-foreground sm:text-4xl">
                            {title}
                        </h1>
                        {description ? (
                            <div className="max-w-2xl text-sm leading-6 text-muted-foreground sm:text-base">
                                {description}
                            </div>
                        ) : null}
                    </div>
                    {action ? (
                        <div className="flex flex-wrap gap-2">{action}</div>
                    ) : null}
                </div>
                {aside ? <div className="min-w-0">{aside}</div> : null}
            </div>
        </section>
    );
}
