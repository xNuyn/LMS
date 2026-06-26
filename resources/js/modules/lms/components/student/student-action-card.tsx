import { ChevronRight } from 'lucide-react';
import { cn } from '@/shared/lib/utils';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

type StudentActionCardProps = {
    className?: string;
    description?: ReactNode;
    icon?: LucideIcon;
    meta?: ReactNode;
    title: ReactNode;
};

export function StudentActionCard({
    className,
    description,
    icon: Icon,
    meta,
    title,
}: StudentActionCardProps) {
    return (
        <div
            className={cn(
                'student-action-card flex items-start justify-between gap-4 rounded-2xl border p-5 text-left',
                className,
            )}
        >
            <div className="flex min-w-0 items-start gap-4">
                {Icon ? (
                    <span className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)]/10 text-[var(--student-learning)]">
                        <Icon className="size-5" />
                    </span>
                ) : null}
                <div className="min-w-0">
                    <div className="text-base leading-6 font-semibold">
                        {title}
                    </div>
                    {description ? (
                        <div className="mt-1.5 text-sm leading-5 text-muted-foreground">
                            {description}
                        </div>
                    ) : null}
                    {meta ? <div className="mt-3">{meta}</div> : null}
                </div>
            </div>
            <ChevronRight className="mt-1 size-4 shrink-0 text-muted-foreground" />
        </div>
    );
}
