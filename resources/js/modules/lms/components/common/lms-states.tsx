import {
    Ban,
    CheckCircle2,
    Clock,
    LockKeyhole,
    SearchX,
    ShieldAlert,
} from 'lucide-react';
import {
    EmptyState,
    ErrorState,
    ProcessingState,
    UnauthorizedState,
} from '@/shared/components/ui/state';
import { cn } from '@/shared/lib/utils';
import type { ComponentProps } from 'react';

type LmsStateProps = ComponentProps<typeof EmptyState>;

export function LmsEmptyState(props: LmsStateProps) {
    return <EmptyState {...props} />;
}

export function LmsErrorState(props: LmsStateProps) {
    return <ErrorState {...props} />;
}

export function LmsForbiddenState(props: LmsStateProps) {
    return (
        <UnauthorizedState
            icon={
                <span className="flex size-9 items-center justify-center rounded-lg border border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                    <ShieldAlert className="size-4" />
                </span>
            }
            {...props}
        />
    );
}

export function LmsNotFoundState(props: LmsStateProps) {
    return (
        <ErrorState
            icon={
                <span className="flex size-9 items-center justify-center rounded-lg border border-muted-foreground/25 bg-muted text-muted-foreground">
                    <SearchX className="size-4" />
                </span>
            }
            {...props}
        />
    );
}

export function LmsLockedState(props: LmsStateProps) {
    return (
        <UnauthorizedState
            icon={
                <span className="flex size-9 items-center justify-center rounded-lg border border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                    <LockKeyhole className="size-4" />
                </span>
            }
            {...props}
        />
    );
}

export function LmsClosedState(props: LmsStateProps) {
    return (
        <UnauthorizedState
            icon={
                <span className="flex size-9 items-center justify-center rounded-lg border border-muted-foreground/25 bg-muted text-muted-foreground">
                    <Ban className="size-4" />
                </span>
            }
            {...props}
        />
    );
}

export function LmsDeadlinePassedState(props: LmsStateProps) {
    return (
        <UnauthorizedState
            icon={
                <span className="flex size-9 items-center justify-center rounded-lg border border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                    <Clock className="size-4" />
                </span>
            }
            {...props}
        />
    );
}

export function LmsProcessingState(props: LmsStateProps) {
    return (
        <ProcessingState
            {...props}
            className={cn('student-processing-state', props.className)}
        />
    );
}

export function LmsSuccessState(props: LmsStateProps) {
    return (
        <EmptyState
            className={cn('student-success-state', props.className)}
            icon={
                <span className="flex size-9 items-center justify-center rounded-lg border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                    <CheckCircle2 className="size-4" />
                </span>
            }
            {...props}
        />
    );
}
