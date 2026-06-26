import { Form, Head, Link } from '@inertiajs/react';
import AuthPanel from '@/modules/core/components/auth/auth-panel';
import InputError from '@/modules/core/components/forms/input-error';
import PasswordInput from '@/modules/core/components/forms/password-input';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Button } from '@/shared/components/ui/button';
import { Checkbox } from '@/shared/components/ui/checkbox';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { Spinner } from '@/shared/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type LoginLabels = {
    headTitle: string;
    title: string;
    description: string;
    email: string;
    emailPlaceholder: string;
    password: string;
    passwordPlaceholder: string;
    remember: string;
    forgotPassword: string;
    createAccount: string;
    noAccount: string;
    submit: string;
    submitting: string;
    validationTitle: string;
    statusTitle: string;
    invitationNotice: string;
};

type Props = {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
    labels: LoginLabels;
    prefillEmail?: string | null;
    registerUrl: string;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
    labels,
    prefillEmail,
    registerUrl,
}: Props) {
    const hasInvitation =
        prefillEmail !== undefined &&
        prefillEmail !== null &&
        prefillEmail !== '';

    return (
        <>
            <Head title={labels.headTitle} />

            <AuthPanel
                title={labels.title}
                description={labels.description}
                status={status}
                statusTitle={labels.statusTitle}
            >
                <Form
                    {...store.form()}
                    resetOnSuccess={['password']}
                    disableWhileProcessing
                    className="grid gap-5"
                >
                    {({ processing, errors, hasErrors }) => (
                        <>
                            {hasInvitation ? (
                                <Alert className="rounded-md">
                                    <AlertTitle>{labels.statusTitle}</AlertTitle>
                                    <AlertDescription>
                                        {labels.invitationNotice}
                                    </AlertDescription>
                                </Alert>
                            ) : null}

                            {hasErrors && (
                                <Alert
                                    variant="destructive"
                                    className="rounded-md"
                                >
                                    <AlertTitle>
                                        {labels.validationTitle}
                                    </AlertTitle>
                                    <AlertDescription>
                                        {errors.email ?? errors.password}
                                    </AlertDescription>
                                </Alert>
                            )}

                            <div className="grid gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        {labels.email}
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        tabIndex={1}
                                        autoComplete="email"
                                        defaultValue={prefillEmail ?? ''}
                                        placeholder={labels.emailPlaceholder}
                                        aria-invalid={Boolean(errors.email)}
                                        aria-describedby={
                                            errors.email
                                                ? 'email-error'
                                                : undefined
                                        }
                                        className="h-10 rounded-md bg-background"
                                    />
                                    <InputError
                                        id="email-error"
                                        message={errors.email}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        {labels.password}
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        tabIndex={2}
                                        autoComplete="current-password"
                                        placeholder={labels.passwordPlaceholder}
                                        aria-invalid={Boolean(errors.password)}
                                        aria-describedby={
                                            errors.password
                                                ? 'password-error'
                                                : undefined
                                        }
                                        className="h-10 rounded-md bg-background"
                                    />
                                    <InputError
                                        id="password-error"
                                        message={errors.password}
                                    />
                                </div>
                            </div>

                            <div className="flex flex-col gap-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                                <label
                                    htmlFor="remember"
                                    className="flex items-center gap-3"
                                >
                                    <Checkbox
                                        id="remember"
                                        name="remember"
                                        tabIndex={3}
                                        className="rounded-[4px]"
                                    />
                                    <span className="text-muted-foreground">
                                        {labels.remember}
                                    </span>
                                </label>

                                {canResetPassword && (
                                    <Link
                                        href={request()}
                                        className="font-medium text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors hover:decoration-current dark:decoration-neutral-600"
                                        tabIndex={5}
                                    >
                                        {labels.forgotPassword}
                                    </Link>
                                )}
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className="h-10 w-full rounded-md"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                {processing ? labels.submitting : labels.submit}
                            </Button>

                            {canRegister && (
                                <p className="text-center text-sm text-muted-foreground">
                                    {labels.noAccount}{' '}
                                    <Link
                                        href={registerUrl}
                                        className="font-medium text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors hover:decoration-current dark:decoration-neutral-600"
                                    >
                                        {labels.createAccount}
                                    </Link>
                                </p>
                            )}
                        </>
                    )}
                </Form>
            </AuthPanel>
        </>
    );
}

Login.layout = ({ labels }: Props) => ({
    title: labels.headTitle,
    hideHeader: true,
});
