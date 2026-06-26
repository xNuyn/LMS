import {
    AlertTriangleIcon,
    InboxIcon,
    Loader2Icon,
    RefreshCwIcon,
    ShieldAlertIcon,
} from 'lucide-react';
import * as React from 'react';

import { cn } from '@/shared/lib/utils';

type StateSize = 'default' | 'compact';

type BaseStateProps = Omit<React.ComponentProps<'section'>, 'title'> & {
    title: React.ReactNode;
    description?: React.ReactNode;
    action?: React.ReactNode;
    icon?: React.ReactNode;
    size?: StateSize;
};

const sizeClasses: Record<StateSize, string> = {
    default: 'min-h-64 px-6 py-10',
    compact: 'min-h-40 px-4 py-6',
};

const iconSizeClasses: Record<StateSize, string> = {
    default: 'size-11',
    compact: 'size-9',
};

const titleSizeClasses: Record<StateSize, string> = {
    default: 'text-base',
    compact: 'text-sm',
};

function StateContainer({
    action,
    children,
    className,
    description,
    icon,
    size = 'default',
    title,
    ...props
}: BaseStateProps) {
    return (
        <section
            className={cn(
                'flex w-full flex-col items-center justify-center gap-4 rounded-lg border border-dashed border-border bg-muted/20 text-center',
                sizeClasses[size],
                className,
            )}
            {...props}
        >
            {icon}

            <div className="flex max-w-md flex-col items-center gap-1.5">
                <h2
                    className={cn(
                        'font-heading font-medium text-foreground',
                        titleSizeClasses[size],
                    )}
                >
                    {title}
                </h2>

                {description ? (
                    <p className="text-sm text-balance text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>

            {children}
            {action ? (
                <div className="flex flex-wrap justify-center gap-2">
                    {action}
                </div>
            ) : null}
        </section>
    );
}

function StateIcon({
    children,
    className,
    size = 'default',
}: {
    children: React.ReactNode;
    className?: string;
    size?: StateSize;
}) {
    return (
        <div
            className={cn(
                'flex items-center justify-center rounded-lg border bg-background text-muted-foreground shadow-xs',
                iconSizeClasses[size],
                '[&_svg]:size-5',
                className,
            )}
            aria-hidden="true"
        >
            {children}
        </div>
    );
}

function EmptyState({ icon, size = 'default', ...props }: BaseStateProps) {
    return (
        <StateContainer
            data-slot="empty-state"
            icon={
                icon ?? (
                    <StateIcon size={size}>
                        <InboxIcon />
                    </StateIcon>
                )
            }
            size={size}
            {...props}
        />
    );
}

function LoadingState({ icon, size = 'default', ...props }: BaseStateProps) {
    return (
        <StateContainer
            aria-busy="true"
            aria-live="polite"
            data-slot="loading-state"
            role="status"
            icon={
                icon ?? (
                    <StateIcon size={size}>
                        <Loader2Icon className="animate-spin" />
                    </StateIcon>
                )
            }
            size={size}
            {...props}
        />
    );
}

function ProcessingState({ icon, size = 'default', ...props }: BaseStateProps) {
    return (
        <StateContainer
            aria-busy="true"
            aria-live="polite"
            data-slot="processing-state"
            role="status"
            icon={
                icon ?? (
                    <StateIcon size={size}>
                        <RefreshCwIcon className="animate-spin" />
                    </StateIcon>
                )
            }
            size={size}
            {...props}
        />
    );
}

function ErrorState({ icon, size = 'default', ...props }: BaseStateProps) {
    return (
        <StateContainer
            data-slot="error-state"
            role="alert"
            icon={
                icon ?? (
                    <StateIcon
                        className="border-destructive/30 bg-destructive/10 text-destructive"
                        size={size}
                    >
                        <AlertTriangleIcon />
                    </StateIcon>
                )
            }
            size={size}
            {...props}
        />
    );
}

function UnauthorizedState({
    icon,
    size = 'default',
    ...props
}: BaseStateProps) {
    return (
        <StateContainer
            data-slot="unauthorized-state"
            role="alert"
            icon={
                icon ?? (
                    <StateIcon
                        className="border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300"
                        size={size}
                    >
                        <ShieldAlertIcon />
                    </StateIcon>
                )
            }
            size={size}
            {...props}
        />
    );
}

export {
    EmptyState,
    ErrorState,
    LoadingState,
    ProcessingState,
    UnauthorizedState,
};
