import { cn } from '@/shared/lib/utils';
import type { ReactNode } from 'react';

type StudentTimelineItem = {
    description?: ReactNode;
    id: string;
    meta?: ReactNode;
    title: ReactNode;
};

type StudentTimelineProps = {
    className?: string;
    items: StudentTimelineItem[];
};

export function StudentTimeline({ className, items }: StudentTimelineProps) {
    return (
        <div className={cn('student-timeline space-y-3', className)}>
            {items.map((item) => (
                <div key={item.id} className="relative flex gap-3 pl-6">
                    <span className="absolute top-1.5 left-0 z-1 size-2.5 rounded-full bg-[var(--student-focus)] ring-4 ring-background" />
                    <div className="min-w-0 flex-1 rounded-2xl border border-[var(--student-border)] bg-[var(--student-surface)] p-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="min-w-0 truncate text-sm font-semibold">
                                {item.title}
                            </div>
                            {item.meta ? (
                                <div className="shrink-0 text-xs text-muted-foreground">
                                    {item.meta}
                                </div>
                            ) : null}
                        </div>
                        {item.description ? (
                            <div className="mt-1 text-sm leading-6 text-muted-foreground">
                                {item.description}
                            </div>
                        ) : null}
                    </div>
                </div>
            ))}
        </div>
    );
}
