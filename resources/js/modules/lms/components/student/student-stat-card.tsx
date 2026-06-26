import { cn } from '@/shared/lib/utils';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

type StudentStatCardProps = {
    accent?: 'feedback' | 'focus' | 'learning' | 'warning';
    className?: string;
    description?: ReactNode;
    icon: LucideIcon;
    label: ReactNode;
    value: ReactNode;
};

const accentClass = {
    feedback: 'text-[var(--student-feedback)] bg-[var(--student-feedback)]/10',
    focus: 'text-[var(--student-focus)] bg-[var(--student-focus)]/10',
    learning: 'text-[var(--student-learning)] bg-[var(--student-learning)]/10',
    warning: 'text-[var(--student-warning)] bg-[var(--student-warning)]/15',
};

export function StudentStatCard({
    accent = 'learning',
    className,
    description,
    icon: Icon,
    label,
    value,
}: StudentStatCardProps) {
    return (
        <div
            className={cn(
                'student-card flex h-full min-h-36 flex-col justify-between rounded-3xl border p-5',
                className,
            )}
        >
            <div className="flex items-start justify-between gap-4">
                <div className="min-w-0 space-y-2">
                    <p className="text-sm font-medium text-muted-foreground">
                        {label}
                    </p>
                    <div className="text-2xl font-semibold tracking-normal">
                        {value}
                    </div>
                </div>
                <span
                    className={cn(
                        'flex size-10 shrink-0 items-center justify-center rounded-2xl',
                        accentClass[accent],
                    )}
                >
                    <Icon className="size-5" />
                </span>
            </div>
            {description ? (
                <p className="mt-4 text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            ) : null}
        </div>
    );
}
