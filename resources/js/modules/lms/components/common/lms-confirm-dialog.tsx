import { ConfirmDialog } from '@/shared/components/confirm-dialog';
import type { ComponentProps } from 'react';

type LmsConfirmDialogProps = Omit<
    ComponentProps<typeof ConfirmDialog>,
    'cancelLabel' | 'confirmLabel'
> & {
    cancelLabel?: string;
    confirmLabel?: string;
};

export function LmsConfirmDialog({
    cancelLabel = 'Cancel',
    confirmLabel = 'Confirm',
    ...props
}: LmsConfirmDialogProps) {
    return (
        <ConfirmDialog
            cancelLabel={cancelLabel}
            confirmLabel={confirmLabel}
            {...props}
        />
    );
}
