import { cn } from '@/shared/lib/utils';
import type { CSSProperties, ReactNode } from 'react';

type StudentProgressBarProps = {
    className?: string;
    label?: ReactNode;
    value: number;
};

type StudentProgressRingProps = {
    className?: string;
    label?: ReactNode;
    size?: 'default' | 'sm';
    value: number;
};

function normalizeProgress(value: number): number {
    return Math.min(100, Math.max(0, Math.round(value)));
}

export function StudentProgressBar({
    className,
    label,
    value,
}: StudentProgressBarProps) {
    const progress = normalizeProgress(value);

    return (
        <div className={cn('space-y-2', className)}>
            {label ? (
                <div className="flex items-center justify-between gap-3 text-xs font-medium text-muted-foreground">
                    <span>{label}</span>
                    <span>{progress}%</span>
                </div>
            ) : null}
            <div
                className="student-progress-bar h-2"
                role="progressbar"
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={progress}
            >
                <span style={{ width: `${progress}%` }} />
            </div>
        </div>
    );
}

export function StudentProgressRing({
    className,
    label,
    size = 'default',
    value,
}: StudentProgressRingProps) {
    const progress = normalizeProgress(value);
    const style = {
        '--student-progress': progress,
    } as CSSProperties;

    return (
        <div
            className={cn(
                'student-progress-ring shrink-0',
                size === 'sm' ? 'size-20' : 'size-28',
                className,
            )}
            style={style}
            role="progressbar"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={progress}
        >
            <span className="grid text-center">
                <strong className="text-xl font-semibold">{progress}%</strong>
                {label ? (
                    <span className="text-[11px] text-muted-foreground">
                        {label}
                    </span>
                ) : null}
            </span>
        </div>
    );
}
