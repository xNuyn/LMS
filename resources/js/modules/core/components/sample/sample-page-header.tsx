import type { ReactNode } from 'react';

type SamplePageHeaderProps = {
    eyebrow?: string;
    title: string;
    description: string;
    actions?: ReactNode;
};

export function SamplePageHeader({
    eyebrow,
    title,
    description,
    actions,
}: SamplePageHeaderProps) {
    return (
        <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div className="max-w-3xl space-y-2">
                {eyebrow && (
                    <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {eyebrow}
                    </div>
                )}
                <h1 className="text-2xl font-semibold tracking-normal text-foreground">
                    {title}
                </h1>
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </div>
    );
}
