import { Link } from '@inertiajs/react';
import { FilePlus2 } from 'lucide-react';
import { Button } from '@/shared/components/ui/button';
import { create as sampleCreate } from '@/routes/sample';

type SampleEmptyStateProps = {
    title: string;
    description: string;
    actionLabel: string;
    onAction?: () => void;
};

export function SampleEmptyState({
    title,
    description,
    actionLabel,
    onAction,
}: SampleEmptyStateProps) {
    return (
        <div className="flex min-h-72 flex-col items-center justify-center gap-4 rounded-lg border border-dashed bg-muted/20 p-8 text-center">
            <div className="flex size-12 items-center justify-center rounded-lg bg-background ring-1 ring-border">
                <FilePlus2 className="size-5 text-muted-foreground" />
            </div>
            <div className="max-w-md space-y-1">
                <h2 className="text-base font-medium">{title}</h2>
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            </div>
            {onAction ? (
                <Button type="button" onClick={onAction}>
                    <FilePlus2 className="size-4" />
                    {actionLabel}
                </Button>
            ) : (
                <Button asChild>
                    <Link href={sampleCreate()}>
                        <FilePlus2 className="size-4" />
                        {actionLabel}
                    </Link>
                </Button>
            )}
        </div>
    );
}
