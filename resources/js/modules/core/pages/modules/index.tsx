import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Boxes,
    Building2,
    Lock,
    GraduationCap,
    Settings,
} from 'lucide-react';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import { cn } from '@/shared/lib/utils';
import type { BreadcrumbItem } from '@/shared/types';

type ModuleItem = {
    key: 'core' | string;
    name: string;
    description: string;
    href: string;
    status: string;
    accent: 'emerald' | 'sky' | 'zinc' | string;
    metrics: Record<string, number>;
};

type Props = {
    modules: ModuleItem[];
};

const iconMap = {
    core: Settings,
    lms: GraduationCap,
};

const accentClassMap: Record<string, string> = {
    emerald:
        'bg-emerald-500/10 text-emerald-700 ring-emerald-600/20 dark:text-emerald-300',
    sky: 'bg-sky-500/10 text-sky-700 ring-sky-600/20 dark:text-sky-300',
    zinc: 'bg-zinc-500/10 text-zinc-700 ring-zinc-600/20 dark:text-zinc-300',
};

export default function ModuleHub({ modules }: Props) {
    const { currentCompany } = usePage().props;

    return (
        <>
            <Head title="Modules" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-6 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-2xl space-y-2">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <Building2 className="size-4" />
                            <span>{currentCompany?.name ?? 'OpenDev'}</span>
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal text-foreground">
                            Module Hub
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            Chọn module để bắt đầu workflow. Quyền truy cập sẽ
                            được gắn sau theo role/permission, còn routing nền
                            đã sẵn sàng để mở rộng.
                        </p>
                    </div>
                    <Badge variant="outline" className="w-fit gap-1.5">
                        <Lock className="size-3.5" />
                        Access policy pending
                    </Badge>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {modules.map((module) => {
                        const Icon =
                            iconMap[module.key as keyof typeof iconMap] ??
                            Boxes;
                        const accentClass =
                            accentClassMap[module.accent] ??
                            accentClassMap.zinc;

                        return (
                            <Card
                                key={module.key}
                                className="overflow-hidden rounded-lg shadow-xs transition-colors hover:border-foreground/20"
                            >
                                <CardHeader className="gap-4">
                                    <div className="flex items-start justify-between gap-4">
                                        <div
                                            className={cn(
                                                'flex size-10 items-center justify-center rounded-lg ring-1',
                                                accentClass,
                                            )}
                                        >
                                            <Icon className="size-5" />
                                        </div>
                                        <Badge variant="secondary">
                                            {module.status}
                                        </Badge>
                                    </div>
                                    <div className="space-y-1">
                                        <CardTitle className="text-base">
                                            {module.name}
                                        </CardTitle>
                                        <CardDescription className="leading-6">
                                            {module.description}
                                        </CardDescription>
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    <div className="grid grid-cols-3 gap-2">
                                        {Object.entries(module.metrics).map(
                                            ([label, value]) => (
                                                <div
                                                    key={label}
                                                    className="rounded-md border bg-muted/30 p-2"
                                                >
                                                    <div className="text-base font-semibold">
                                                        {value}
                                                    </div>
                                                    <div className="truncate text-xs text-muted-foreground">
                                                        {label}
                                                    </div>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                </CardContent>
                                <CardFooter>
                                    <Button asChild className="w-full">
                                        <Link href={module.href} prefetch>
                                            Open module
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    </Button>
                                </CardFooter>
                            </Card>
                        );
                    })}
                </div>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Modules',
        href: '/modules',
    },
];

ModuleHub.layout = {
    breadcrumbs,
};
