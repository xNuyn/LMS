import { Lightbulb } from 'lucide-react';
import { cn } from '@/shared/lib/utils';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

type StudentCalloutProps = {
    action?: ReactNode;
    className?: string;
    description?: ReactNode;
    icon?: LucideIcon;
    title: ReactNode;
    tone?: 'feedback' | 'info' | 'success' | 'warning';
};

const toneClass = {
    feedback:
        'border-[var(--student-feedback)]/30 bg-[var(--student-feedback)]/10 text-[var(--student-feedback)]',
    info: 'border-[var(--student-focus)]/30 bg-[var(--student-focus)]/10 text-[var(--student-focus)]',
    success:
        'border-[var(--student-success)]/30 bg-[var(--student-success)]/10 text-[var(--student-success)]',
    warning:
        'border-[var(--student-warning)]/40 bg-[var(--student-warning)]/10 text-[var(--student-warning)]',
};

export function StudentCallout({
    action,
    className,
    description,
    icon: Icon = Lightbulb,
    title,
    tone = 'info',
}: StudentCalloutProps) {
    return (
        <div
            className={cn(
                'student-callout flex flex-col gap-4 rounded-3xl border p-4 sm:flex-row sm:items-start sm:justify-between',
                className,
            )}
        >
            <div className="flex min-w-0 gap-3">
                <span
                    className={cn(
                        'flex size-10 shrink-0 items-center justify-center rounded-2xl border',
                        toneClass[tone],
                    )}
                >
                    <Icon className="size-5" />
                </span>
                <div className="min-w-0 space-y-1">
                    <div className="text-sm font-semibold text-foreground">
                        {title}
                    </div>
                    {description ? (
                        <div className="text-sm leading-6 text-muted-foreground">
                            {description}
                        </div>
                    ) : null}
                </div>
            </div>
            {action ? <div className="shrink-0">{action}</div> : null}
        </div>
    );
}
