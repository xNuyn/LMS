import { Form, Head } from '@inertiajs/react';
import AuthPanel from '@/modules/core/components/auth/auth-panel';
import InputError from '@/modules/core/components/forms/input-error';
import PasswordInput from '@/modules/core/components/forms/password-input';
import { Button } from '@/shared/components/ui/button';
import { Label } from '@/shared/components/ui/label';
import { Spinner } from '@/shared/components/ui/spinner';
import { store } from '@/routes/password/confirm';

type ConfirmPasswordLabels = {
    headTitle: string;
    title: string;
    description: string;
    password: string;
    passwordPlaceholder: string;
    submit: string;
    submitting: string;
};

type Props = {
    labels: ConfirmPasswordLabels;
};

export default function ConfirmPassword({ labels }: Props) {
    return (
        <>
            <Head title={labels.headTitle} />

            <AuthPanel title={labels.title} description={labels.description}>
                <Form
                    {...store.form()}
                    resetOnSuccess={['password']}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {labels.password}
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    placeholder={labels.passwordPlaceholder}
                                    autoComplete="current-password"
                                    autoFocus
                                    className="h-10"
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

                            <Button
                                type="submit"
                                className="h-10 w-full rounded-md"
                                disabled={processing}
                                data-test="confirm-password-button"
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

ConfirmPassword.layout = ({ labels }: Props) => ({
    title: labels.headTitle,
    hideHeader: true,
});
