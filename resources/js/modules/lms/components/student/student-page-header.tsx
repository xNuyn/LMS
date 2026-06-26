import { cn } from '@/shared/lib/utils';
import type { ReactNode } from 'react';

type StudentPageHeaderProps = {
    actions?: ReactNode;
    badge?: ReactNode;
    className?: string;
    description?: ReactNode;
    eyebrow?: ReactNode;
    title: ReactNode;
};

export function StudentPageHeader({
    actions,
    badge,
    className,
    description,
    eyebrow,
    title,
}: StudentPageHeaderProps) {
    return (
        <div
            className={cn(
                'flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between',
                className,
            )}
        >
            <div className="min-w-0 space-y-2">
                {eyebrow ? (
                    <div className="text-xs font-semibold tracking-normal text-muted-foreground uppercase">
                        {eyebrow}
                    </div>
                ) : null}
                <div className="flex flex-wrap items-center gap-2">
                    <h1 className="text-2xl font-semibold tracking-normal text-foreground sm:text-3xl">
                        {title}
                    </h1>
                    {badge}
                </div>
                {description ? (
                    <p className="max-w-3xl text-sm leading-6 text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>
            {actions ? (
                <div className="flex shrink-0 flex-wrap gap-2">{actions}</div>
            ) : null}
        </div>
    );
}
