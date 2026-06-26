import { Form, Head } from '@inertiajs/react';
import AuthPanel from '@/modules/core/components/auth/auth-panel';
import TextLink from '@/modules/core/components/common/text-link';
import InputError from '@/modules/core/components/forms/input-error';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { Spinner } from '@/shared/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

type ForgotPasswordLabels = {
    headTitle: string;
    title: string;
    description: string;
    email: string;
    emailPlaceholder: string;
    submit: string;
    submitting: string;
    returnPrefix: string;
    returnLink: string;
    statusTitle: string;
};

type Props = {
    status?: string;
    labels: ForgotPasswordLabels;
};

export default function ForgotPassword({ status, labels }: Props) {
    return (
        <>
            <Head title={labels.headTitle} />

            <AuthPanel
                title={labels.title}
                description={labels.description}
                status={status}
                statusTitle={labels.statusTitle}
            >
                <Form {...email.form()} className="grid gap-5">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">{labels.email}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="off"
                                    autoFocus
                                    placeholder={labels.emailPlaceholder}
                                    aria-invalid={Boolean(errors.email)}
                                    aria-describedby={
                                        errors.email ? 'email-error' : undefined
                                    }
                                    className="h-10"
                                />

                                <InputError
                                    id="email-error"
                                    message={errors.email}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="h-10 w-full rounded-md"
                                disabled={processing}
                                data-test="email-password-reset-link-button"
                            >
                                {processing && <Spinner />}
                                {processing ? labels.submitting : labels.submit}
                            </Button>
                        </>
                    )}
                </Form>

                <div className="text-center text-sm text-muted-foreground">
                    <span>{labels.returnPrefix} </span>
                    <TextLink href={login()}>{labels.returnLink}</TextLink>
                </div>
            </AuthPanel>
        </>
    );
}

ForgotPassword.layout = ({ labels }: Props) => ({
    title: labels.headTitle,
    hideHeader: true,
});
