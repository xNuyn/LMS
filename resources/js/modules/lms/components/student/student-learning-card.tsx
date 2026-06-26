import { CheckCircle2, LockKeyhole } from 'lucide-react';
import { cn } from '@/shared/lib/utils';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

type StudentLearningCardProps = {
    className?: string;
    description?: ReactNode;
    icon?: LucideIcon;
    iconPosition?: 'left' | 'top-right';
    meta?: ReactNode;
    status?: 'available' | 'completed' | 'locked';
    title: ReactNode;
};

export function StudentLearningCard({
    className,
    description,
    icon: Icon,
    iconPosition = 'left',
    meta,
    status = 'available',
    title,
}: StudentLearningCardProps) {
    const StatusIcon = status === 'locked' ? LockKeyhole : CheckCircle2;
    const isTopRightIcon = iconPosition === 'top-right';

    return (
        <div
            className={cn(
                'student-action-card relative flex items-start gap-4 rounded-2xl border p-5 text-left',
                status === 'locked' && 'opacity-75',
                className,
            )}
        >
            <span
                className={cn(
                    'z-1 flex size-10 shrink-0 items-center justify-center rounded-2xl bg-background ring-1 ring-border',
                    isTopRightIcon ? 'absolute top-5 right-5' : 'relative',
                    status === 'completed' &&
                        'bg-[var(--student-learning)] text-white ring-transparent',
                    status === 'locked' &&
                        'bg-muted text-muted-foreground ring-transparent',
                )}
            >
                {Icon ? (
                    <Icon className="size-4.5" />
                ) : (
                    <StatusIcon className="size-4.5" />
                )}
            </span>
            <div className="min-w-0 flex-1">
                <div
                    className={cn(
                        'text-base leading-6 font-semibold',
                        isTopRightIcon && 'pr-14',
                    )}
                >
                    {title}
                </div>
                {description ? (
                    <div
                        className={cn(
                            'mt-1.5 text-sm leading-5 text-muted-foreground',
                            isTopRightIcon && 'pr-14',
                        )}
                    >
                        {description}
                    </div>
                ) : null}
                {meta ? <div className="mt-4">{meta}</div> : null}
            </div>
        </div>
    );
}
