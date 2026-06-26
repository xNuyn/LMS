import { ShieldCheck } from 'lucide-react';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { BorderBeam } from '@/shared/components/ui/border-beam';
import { cn } from '@/shared/lib/utils';
import type { ReactNode } from 'react';

type Props = {
    title: string;
    description?: string;
    status?: string;
    statusTitle?: string;
    children: ReactNode;
    className?: string;
};

export default function AuthPanel({
    title,
    description,
    status,
    statusTitle,
    children,
    className,
}: Props) {
    return (
        <section
            className={cn(
                'relative overflow-hidden rounded-lg border bg-card p-5 shadow-sm sm:p-6',
                className,
            )}
        >
            <BorderBeam
                duration={8}
                size={120}
                borderWidth={1.5}
                colorFrom="oklch(0.72 0.14 190)"
                colorTo="oklch(0.7 0.18 145)"
            />

            <div className="relative grid gap-5">
                <div className="grid gap-2 border-b pb-5">
                    <h1 className="text-2xl font-semibold tracking-normal text-foreground">
                        {title}
                    </h1>
                    {description && (
                        <p className="max-w-md text-sm leading-6 text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>

                {status && statusTitle && (
                    <Alert className="rounded-md border-emerald-200 bg-emerald-50 text-emerald-950 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-100">
                        <ShieldCheck className="size-4" />
                        <AlertTitle>{statusTitle}</AlertTitle>
                        <AlertDescription className="text-emerald-800 dark:text-emerald-200">
                            {status}
                        </AlertDescription>
                    </Alert>
                )}

                {children}
            </div>
        </section>
    );
}
