import { Head, Link, router, usePage } from '@inertiajs/react';
import { GraduationCap, LogIn, MailCheck, UserPlus } from 'lucide-react';
import { useState } from 'react';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    accept as invitationsAccept,
    switchAccount as invitationsSwitchAccount,
} from '@/routes/lms/invitations';
import { home as studentHome } from '@/routes/lms/student';

type InvitationState =
    | 'pending'
    | 'accepted'
    | 'expired'
    | 'revoked'
    | 'invalid';

type Props = {
    token: string;
    state: InvitationState;
    canAccept: boolean;
    isAuthenticated: boolean;
    loginUrl: string;
    registerUrl: string;
    invitation: {
        email: string;
        classroomName: string | null;
        classroomCode: string | null;
        classroomStatus: string | null;
        position: string;
        expiresAt: string | null;
    } | null;
};

export default function InvitationShow({
    canAccept,
    invitation,
    isAuthenticated,
    loginUrl,
    registerUrl,
    state,
    token,
}: Props) {
    const { t } = useTranslation();
    const { auth, errors } = usePage().props as {
        auth?: { user?: { email?: string | null } | null };
        errors?: Record<string, string | undefined>;
    };
    const dates = useDateFormatter();
    const [accepting, setAccepting] = useState(false);
    const [switching, setSwitching] = useState(false);
    const classroomName = invitation?.classroomName ?? t('values.empty');
    const canClaimInvitation = state === 'pending' && canAccept;
    const invitedEmail = invitation?.email ?? null;
    const currentEmail = auth?.user?.email ?? null;
    const emailMismatch =
        canClaimInvitation &&
        isAuthenticated &&
        invitedEmail !== null &&
        currentEmail !== null &&
        normalizeEmail(invitedEmail) !== normalizeEmail(currentEmail);
    const errorMessage = firstError(errors);

    function acceptInvitation() {
        router.post(
            invitationsAccept(token).url,
            {},
            {
                preserveScroll: true,
                onStart: () => setAccepting(true),
                onFinish: () => setAccepting(false),
            },
        );
    }

    function switchAccount() {
        router.post(
            invitationsSwitchAccount(token).url,
            {},
            {
                preserveScroll: true,
                onStart: () => setSwitching(true),
                onFinish: () => setSwitching(false),
            },
        );
    }

    return (
        <>
            <Head title={t('head')} />
            <main className="min-h-screen bg-background text-foreground">
                <div className="mx-auto flex min-h-screen w-full max-w-4xl flex-col justify-center gap-6 px-4 py-10 sm:px-6">
                    <Link
                        href={studentHome()}
                        className="flex w-fit items-center gap-3"
                    >
                        <span className="flex size-10 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                            <GraduationCap className="size-5" />
                        </span>
                        <span className="font-semibold">{t('brand')}</span>
                    </Link>

                    <Card className="rounded-lg">
                        <CardHeader className="gap-3 border-b">
                            <Badge
                                variant="outline"
                                className="w-fit rounded-md"
                            >
                                {t('badge')}
                            </Badge>
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div className="space-y-2">
                                    <CardTitle className="text-2xl tracking-normal">
                                        {t(`title.${state}`, {
                                            classroom: classroomName,
                                        })}
                                    </CardTitle>
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        {t(`description.${state}`)}
                                    </p>
                                </div>
                                <span className="flex size-12 shrink-0 items-center justify-center rounded-lg border bg-muted text-muted-foreground">
                                    <MailCheck className="size-6" />
                                </span>
                            </div>
                        </CardHeader>
                        <CardContent className="grid gap-5 p-5">
                            {errorMessage ? (
                                <Alert
                                    variant="destructive"
                                    className="rounded-md"
                                >
                                    <AlertTitle>
                                        {t('errors.title')}
                                    </AlertTitle>
                                    <AlertDescription>
                                        {errorMessage}
                                    </AlertDescription>
                                </Alert>
                            ) : null}

                            {emailMismatch ? (
                                <Alert className="rounded-md">
                                    <AlertTitle>
                                        {t('account_mismatch.title')}
                                    </AlertTitle>
                                    <AlertDescription>
                                        {t('account_mismatch.description', {
                                            current: currentEmail,
                                            invited: invitedEmail,
                                        })}
                                    </AlertDescription>
                                </Alert>
                            ) : null}

                            {state === 'pending' && !canAccept ? (
                                <Alert className="rounded-md">
                                    <AlertTitle>
                                        {t('classroom_unavailable.title')}
                                    </AlertTitle>
                                    <AlertDescription>
                                        {t(
                                            'classroom_unavailable.description',
                                        )}
                                    </AlertDescription>
                                </Alert>
                            ) : null}

                            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                <Meta
                                    label={t('labels.classroom')}
                                    value={classroomName}
                                />
                                <Meta
                                    label={t('labels.code')}
                                    value={
                                        invitation?.classroomCode ??
                                        t('values.empty')
                                    }
                                />
                                <Meta
                                    label={t('labels.email')}
                                    value={
                                        invitation?.email ?? t('values.empty')
                                    }
                                />
                                <Meta
                                    label={t('labels.position')}
                                    value={
                                        invitation?.position ??
                                        t('values.empty')
                                    }
                                />
                                <Meta
                                    label={t('labels.expires')}
                                    value={dates.dateTime(
                                        invitation?.expiresAt,
                                        t('values.empty'),
                                    )}
                                />
                            </dl>

                            <div className="flex flex-col gap-2 sm:flex-row">
                                {canClaimInvitation &&
                                isAuthenticated &&
                                !emailMismatch ? (
                                    <Button
                                        type="button"
                                        disabled={accepting}
                                        onClick={acceptInvitation}
                                    >
                                        <MailCheck className="size-4" />
                                        {t('actions.accept')}
                                    </Button>
                                ) : null}
                                {emailMismatch ? (
                                    <Button
                                        type="button"
                                        disabled={switching}
                                        onClick={switchAccount}
                                    >
                                        <LogIn className="size-4" />
                                        {t('actions.switch_account')}
                                    </Button>
                                ) : null}
                                {canClaimInvitation && !isAuthenticated ? (
                                    <Button asChild>
                                        <Link href={registerUrl}>
                                            <UserPlus className="size-4" />
                                            {t('actions.register')}
                                        </Link>
                                    </Button>
                                ) : null}
                                {canClaimInvitation && !isAuthenticated ? (
                                    <Button asChild variant="outline">
                                        <Link href={loginUrl}>
                                            <LogIn className="size-4" />
                                            {t('actions.sign_in')}
                                        </Link>
                                    </Button>
                                ) : null}
                                {!canClaimInvitation ? (
                                    <Button asChild variant="outline">
                                        <Link href={studentHome()}>
                                            <GraduationCap className="size-4" />
                                            {t('actions.student_home')}
                                        </Link>
                                    </Button>
                                ) : null}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </main>
        </>
    );
}

function firstError(
    errors: Record<string, string | undefined> | undefined,
): string | null {
    if (errors === undefined) {
        return null;
    }

    return Object.values(errors).find(
        (message): message is string =>
            typeof message === 'string' && message.trim() !== '',
    ) ?? null;
}

function normalizeEmail(email: string): string {
    return email.trim().toLowerCase();
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-1 rounded-lg border bg-background p-3">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="font-medium break-words">{value}</dd>
        </div>
    );
}

InvitationShow.layout = null;
