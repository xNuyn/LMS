import { cn } from '@/shared/lib/utils';
import type { ReactNode } from 'react';

type StudentSidePanelProps = {
    action?: ReactNode;
    children: ReactNode;
    className?: string;
    description?: ReactNode;
    icon?: ReactNode;
    title: ReactNode;
};

export function StudentSidePanel({
    action,
    children,
    className,
    description,
    icon,
    title,
}: StudentSidePanelProps) {
    return (
        <aside
            className={cn(
                'student-side-panel rounded-3xl border p-5 sm:p-6',
                className,
            )}
        >
            <div className="mb-5 flex items-start justify-between gap-4">
                <div className="flex min-w-0 gap-3">
                    {icon ? (
                        <span className="mt-0.5 text-[var(--student-focus)]">
                            {icon}
                        </span>
                    ) : null}
                    <div className="min-w-0">
                        <h2 className="text-base font-semibold">{title}</h2>
                        {description ? (
                            <p className="mt-1 text-sm leading-6 text-muted-foreground">
                                {description}
                            </p>
                        ) : null}
                    </div>
                </div>
                {action ? <div className="shrink-0">{action}</div> : null}
            </div>
            {children}
        </aside>
    );
}
