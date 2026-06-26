import { Badge } from '@/shared/components/ui/badge';
import { cn } from '@/shared/lib/utils';

type LmsStatusTone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

type LmsStatusBadgeProps = {
    status: string;
    label?: string;
    tone?: LmsStatusTone;
};

const statusToneMap: Record<string, LmsStatusTone> = {
    active: 'success',
    archived: 'neutral',
    closed: 'neutral',
    draft: 'neutral',
    failed: 'danger',
    grading: 'warning',
    locked: 'warning',
    passed: 'success',
    published: 'success',
    returned: 'info',
    scheduled: 'info',
    submitted: 'info',
    suspended: 'danger',
};

const toneClassMap: Record<LmsStatusTone, string> = {
    neutral: 'border-border text-muted-foreground',
    success:
        'border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    warning:
        'border-amber-600/20 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    danger: 'border-destructive/20 bg-destructive/10 text-destructive dark:bg-destructive/20',
    info: 'border-sky-600/20 bg-sky-500/10 text-sky-700 dark:text-sky-300',
};

const humanizeStatus = (status: string): string => {
    return status
        .split(/[-_]/)
        .filter(Boolean)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
};

export function LmsStatusBadge({ label, status, tone }: LmsStatusBadgeProps) {
    const resolvedTone = tone ?? statusToneMap[status] ?? 'neutral';

    return (
        <Badge
            variant="outline"
            className={cn('capitalize', toneClassMap[resolvedTone])}
        >
            {label ?? humanizeStatus(status)}
        </Badge>
    );
}
