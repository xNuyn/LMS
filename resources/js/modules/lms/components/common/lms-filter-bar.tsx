import { cn } from '@/shared/lib/utils';
import type { ReactNode } from 'react';

type LmsFilterBarProps = {
    children: ReactNode;
    actions?: ReactNode;
    className?: string;
};

export function LmsFilterBar({
    actions,
    children,
    className,
}: LmsFilterBarProps) {
    return (
        <div
            className={cn(
                'flex flex-col gap-3 rounded-lg border bg-background p-3 md:flex-row md:items-center md:justify-between',
                className,
            )}
        >
            <div className="flex flex-1 flex-wrap items-center gap-2">
                {children}
            </div>
            {actions ? (
                <div className="flex shrink-0 flex-wrap items-center gap-2">
                    {actions}
                </div>
            ) : null}
        </div>
    );
}
