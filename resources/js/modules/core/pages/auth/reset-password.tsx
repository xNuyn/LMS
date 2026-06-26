import { Form, Head } from '@inertiajs/react';
import AuthPanel from '@/modules/core/components/auth/auth-panel';
import InputError from '@/modules/core/components/forms/input-error';
import PasswordInput from '@/modules/core/components/forms/password-input';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { Spinner } from '@/shared/components/ui/spinner';
import { update } from '@/routes/password';

type ResetPasswordLabels = {
    headTitle: string;
    title: string;
    description: string;
    email: string;
    password: string;
    passwordPlaceholder: string;
    passwordConfirmation: string;
    passwordConfirmationPlaceholder: string;
    submit: string;
    submitting: string;
};

type Props = {
    token: string;
    email: string;
    passwordRules: string;
    labels: ResetPasswordLabels;
};

export default function ResetPassword({
    token,
    email,
    passwordRules,
    labels,
}: Props) {
    return (
        <>
            <Head title={labels.headTitle} />

            <AuthPanel title={labels.title} description={labels.description}>
                <Form
                    {...update.form()}
                    transform={(data) => ({ ...data, token, email })}
                    resetOnSuccess={['password', 'password_confirmation']}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">{labels.email}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    value={email}
                                    className="h-10"
                                    readOnly
                                    aria-invalid={Boolean(errors.email)}
                                    aria-describedby={
                                        errors.email ? 'email-error' : undefined
                                    }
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
                                    autoComplete="new-password"
                                    className="h-10"
                                    autoFocus
                                    placeholder={labels.passwordPlaceholder}
                                    passwordrules={passwordRules}
                                    aria-invalid={Boolean(errors.password)}
                                    aria-describedby={
                                        errors.password
                                            ? 'password-error'
                                            : undefined
                                    }
                                />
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
                                    autoComplete="new-password"
                                    className="h-10"
                                    placeholder={
                                        labels.passwordConfirmationPlaceholder
                                    }
                                    passwordrules={passwordRules}
                                    aria-invalid={Boolean(
                                        errors.password_confirmation,
                                    )}
                                    aria-describedby={
                                        errors.password_confirmation
                                            ? 'password-confirmation-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="password-confirmation-error"
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="h-10 w-full rounded-md"
                                disabled={processing}
                                data-test="reset-password-button"
                            >
                                {processing && <Spinner />}
                                {processing ? labels.submitting : labels.submit}
                            </Button>
                        </>
                    )}
                </Form>
            </AuthPanel>
        </>
    );
}

ResetPassword.layout = ({ labels }: Props) => ({
    title: labels.headTitle,
    hideHeader: true,
});
