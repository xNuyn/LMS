import { Badge } from '@/shared/components/ui/badge';
import { cn } from '@/shared/lib/utils';

type SampleBadgeProps = {
    label: string;
    value: string;
    tone?: 'status' | 'priority';
};

const statusClassName: Record<string, string> = {
    draft: 'border-zinc-300 bg-zinc-500/10 text-zinc-700 dark:text-zinc-300',
    active: 'border-emerald-300 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    blocked: 'border-rose-300 bg-rose-500/10 text-rose-700 dark:text-rose-300',
    archived:
        'border-slate-300 bg-slate-500/10 text-slate-700 dark:text-slate-300',
};

const priorityClassName: Record<string, string> = {
    low: 'border-sky-300 bg-sky-500/10 text-sky-700 dark:text-sky-300',
    medium: 'border-violet-300 bg-violet-500/10 text-violet-700 dark:text-violet-300',
    high: 'border-amber-300 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    urgent: 'border-red-300 bg-red-500/10 text-red-700 dark:text-red-300',
};

export function SampleStatusBadge({
    label,
    value,
    tone = 'status',
}: SampleBadgeProps) {
    const classMap = tone === 'status' ? statusClassName : priorityClassName;

    return (
        <Badge variant="outline" className={cn('rounded-md', classMap[value])}>
            {label}
        </Badge>
    );
}
