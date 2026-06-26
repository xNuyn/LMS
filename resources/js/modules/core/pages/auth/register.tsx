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
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { Spinner } from '@/shared/components/ui/spinner';
import { store } from '@/routes/register';

type RegisterLabels = {
    headTitle: string;
    title: string;
    description: string;
    name: string;
    namePlaceholder: string;
    email: string;
    emailPlaceholder: string;
    password: string;
    passwordPlaceholder: string;
    passwordConfirmation: string;
    passwordConfirmationPlaceholder: string;
    passwordHint: string;
    submit: string;
    submitting: string;
    validationTitle: string;
    alreadyHaveAccount: string;
    signIn: string;
    invitationNotice: string;
    emailLockedHint: string;
};

type Props = {
    emailLocked: boolean;
    labels: RegisterLabels;
    loginUrl: string;
    passwordRules: string;
    prefillEmail?: string | null;
};

export default function Register({
    emailLocked,
    labels,
    loginUrl,
    passwordRules,
    prefillEmail,
}: Props) {
    const hasInvitation =
        prefillEmail !== undefined &&
        prefillEmail !== null &&
        prefillEmail !== '';

    return (
        <>
            <Head title={labels.headTitle} />

            <AuthPanel title={labels.title} description={labels.description}>
                <Form
                    {...store.form()}
                    resetOnSuccess={['password', 'password_confirmation']}
                    disableWhileProcessing
                    className="grid gap-5"
                >
                    {({ processing, errors, hasErrors }) => (
                        <>
                            {hasInvitation ? (
                                <Alert className="rounded-md">
                                    <AlertTitle>
                                        {labels.invitationNotice}
                                    </AlertTitle>
                                    <AlertDescription>
                                        {labels.emailLockedHint}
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
                                        {errors.name ??
                                            errors.email ??
                                            errors.password}
                                    </AlertDescription>
                                </Alert>
                            )}

                            <div className="grid gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">{labels.name}</Label>
                                    <Input
                                        id="name"
                                        type="text"
                                        name="name"
                                        required
                                        autoFocus
                                        tabIndex={1}
                                        autoComplete="name"
                                        placeholder={labels.namePlaceholder}
                                        aria-invalid={Boolean(errors.name)}
                                        aria-describedby={
                                            errors.name
                                                ? 'name-error'
                                                : undefined
                                        }
                                        className="h-10 rounded-md bg-background"
                                    />
                                    <InputError
                                        id="name-error"
                                        message={errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        {labels.email}
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        tabIndex={2}
                                        autoComplete="email"
                                        defaultValue={prefillEmail ?? ''}
                                        readOnly={emailLocked}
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
                                        tabIndex={3}
                                        autoComplete="new-password"
                                        placeholder={labels.passwordPlaceholder}
                                        aria-invalid={Boolean(errors.password)}
                                        aria-describedby={
                                            errors.password
                                                ? 'password-error'
                                                : 'password-hint'
                                        }
                                        className="h-10 rounded-md bg-background"
                                    />
                                    <p
                                        id="password-hint"
                                        className="text-xs leading-5 text-muted-foreground"
                                    >
                                        {labels.passwordHint.replace(
                                            ':min',
                                            passwordRules.match(
                                                /min:(\d+)/,
                                            )?.[1] ?? '8',
                                        )}
                                    </p>
                                    <InputError
                                        id="password-error"
                                        message={errors.password}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">
                                        {labels.passwordConfirmation}
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        tabIndex={4}
                                        autoComplete="new-password"
                                        placeholder={
                                            labels.passwordConfirmationPlaceholder
                                        }
                                        className="h-10 rounded-md bg-background"
                                    />
                                </div>
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className="h-10 w-full rounded-md"
                                tabIndex={5}
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {processing ? labels.submitting : labels.submit}
                            </Button>

                            <p className="text-center text-sm text-muted-foreground">
                                {labels.alreadyHaveAccount}{' '}
                                <Link
                                    href={loginUrl}
                                    className="font-medium text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors hover:decoration-current dark:decoration-neutral-600"
                                >
                                    {labels.signIn}
                                </Link>
                            </p>
                        </>
                    )}
                </Form>
            </AuthPanel>
        </>
    );
}

Register.layout = ({ labels }: Props) => ({
    title: labels.headTitle,
    hideHeader: true,
});
