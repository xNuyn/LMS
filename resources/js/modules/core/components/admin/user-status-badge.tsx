import { Badge } from '@/shared/components/ui/badge';
import { cn } from '@/shared/lib/utils';

const statusClassName: Record<string, string> = {
    active: 'border-emerald-300 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    invited: 'border-sky-300 bg-sky-500/10 text-sky-700 dark:text-sky-300',
    suspended:
        'border-amber-300 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    deleted: 'border-zinc-300 bg-zinc-500/10 text-zinc-700 dark:text-zinc-300',
};

type UserStatusBadgeProps = {
    label: string;
    value: string;
};

export function UserStatusBadge({ label, value }: UserStatusBadgeProps) {
    return (
        <Badge
            variant="outline"
            className={cn('rounded-md', statusClassName[value])}
        >
            {label}
        </Badge>
    );
}
