import { cn } from '@/shared/lib/utils';
import type { ReactNode } from 'react';

type StudentReadingPanelProps = {
    children: ReactNode;
    className?: string;
    media?: ReactNode;
};

export function StudentReadingPanel({
    children,
    className,
    media,
}: StudentReadingPanelProps) {
    return (
        <article
            className={cn(
                'student-reading-panel overflow-hidden rounded-3xl border',
                className,
            )}
        >
            {media ? (
                <div className="border-b border-[var(--student-border)] bg-muted/40">
                    {media}
                </div>
            ) : null}
            <div className="prose prose-sm dark:prose-invert max-w-none p-5 leading-7 sm:p-6 lg:p-8">
                {children}
            </div>
        </article>
    );
}
