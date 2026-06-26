import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Gauge, ShieldAlert } from 'lucide-react';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as dashboardRoute } from '@/routes';

type Props = {
    status: number;
    error?: {
        code?: string;
        title: string;
        description: string;
        action: string;
        back: string;
    };
};

export default function ErrorPage({ status, error }: Props) {
    const { t } = useTranslation({ namespace: 'core.error' });
    const title =
        error?.title ??
        t(`statuses.${status}.title`, {
            fallback: t('statuses.500.title', { fallback: 'Server error' }),
        });
    const description =
        error?.description ??
        t(`statuses.${status}.description`, {
            fallback: t('statuses.500.description', {
                fallback: 'The application hit an unexpected error.',
            }),
        });

    return (
        <>
            <Head title={t('head_title', { status })} />
            <main className="min-h-screen bg-background text-foreground">
                <div className="mx-auto flex min-h-screen w-full max-w-3xl flex-col justify-center gap-8 px-6 py-10">
                    <div className="flex size-14 items-center justify-center rounded-lg border bg-card text-muted-foreground">
                        <ShieldAlert className="size-7" />
                    </div>
                    <div className="space-y-3">
                        <div className="text-sm font-medium tracking-wide text-muted-foreground uppercase">
                            {error?.code ?? t('eyebrow', { status })}
                        </div>
                        <h1 className="text-3xl font-semibold tracking-normal">
                            {title}
                        </h1>
                        <p className="max-w-2xl text-sm leading-6 text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <Button asChild>
                            <Link href={dashboardRoute()}>
                                <Gauge className="size-4" />
                                {error?.action ?? t('actions.dashboard')}
                            </Link>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => window.history.back()}
                        >
                            <ArrowLeft className="size-4" />
                            {error?.back ?? t('actions.back')}
                        </Button>
                    </div>
                </div>
            </main>
        </>
    );
}

ErrorPage.layout = null;
