import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Gauge } from 'lucide-react';

import { LmsForbiddenState } from '@/modules/lms/components/common';
import { Button } from '@/shared/components/ui/button';
import { dashboard as lmsDashboard } from '@/routes/lms';

type ErrorProps = {
    status: number;
    error: {
        code: string;
        title: string;
        description: string;
        action: string;
        back: string;
    };
};

export default function LmsForbiddenPage({ error, status }: ErrorProps) {
    return (
        <>
            <Head title={`${status} ${error.title}`} />
            <main className="min-h-screen bg-background text-foreground">
                <div className="mx-auto flex min-h-screen w-full max-w-3xl flex-col justify-center px-6 py-10">
                    <LmsForbiddenState
                        className="border-solid"
                        title={error.title}
                        description={error.description}
                        action={
                            <>
                                <Button asChild>
                                    <Link href={lmsDashboard()}>
                                        <Gauge className="size-4" />
                                        {error.action}
                                    </Link>
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => window.history.back()}
                                >
                                    <ArrowLeft className="size-4" />
                                    {error.back}
                                </Button>
                            </>
                        }
                    >
                        <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            {error.code}
                        </div>
                    </LmsForbiddenState>
                </div>
            </main>
        </>
    );
}

LmsForbiddenPage.layout = null;
