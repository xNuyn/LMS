import { Table } from '@/shared/components/ui/table';
import { cn } from '@/shared/lib/utils';
import type { ComponentProps, ReactNode } from 'react';

type LmsTableShellProps = ComponentProps<'div'> & {
    toolbar?: ReactNode;
    children: ReactNode;
};

export function LmsTableShell({
    children,
    className,
    toolbar,
    ...props
}: LmsTableShellProps) {
    return (
        <div
            className={cn(
                'overflow-hidden rounded-lg border bg-background',
                className,
            )}
            {...props}
        >
            {toolbar ? <div className="border-b p-3">{toolbar}</div> : null}
            <Table>{children}</Table>
        </div>
    );
}
