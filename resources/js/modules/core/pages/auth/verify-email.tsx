import { Form, Head } from '@inertiajs/react';
import AuthPanel from '@/modules/core/components/auth/auth-panel';
import TextLink from '@/modules/core/components/common/text-link';
import { Button } from '@/shared/components/ui/button';
import { Spinner } from '@/shared/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

type VerifyEmailLabels = {
    headTitle: string;
    title: string;
    description: string;
    statusTitle: string;
    statusMessage: string;
    submit: string;
    submitting: string;
    logout: string;
};

type Props = {
    status?: string;
    labels: VerifyEmailLabels;
};

export default function VerifyEmail({ status, labels }: Props) {
    const successStatus =
        status === 'verification-link-sent' ? labels.statusMessage : undefined;

    return (
        <>
            <Head title={labels.headTitle} />

            <AuthPanel
                title={labels.title}
                description={labels.description}
                status={successStatus}
                statusTitle={labels.statusTitle}
            >
                <Form {...send.form()} className="grid gap-5">
                    {({ processing }) => (
                        <>
                            <Button
                                type="submit"
                                disabled={processing}
                                className="h-10 w-full rounded-md"
                            >
                                {processing && <Spinner />}
                                {processing ? labels.submitting : labels.submit}
                            </Button>

                            <TextLink
                                href={logout()}
                                className="mx-auto block text-sm"
                            >
                                {labels.logout}
                            </TextLink>
                        </>
                    )}
                </Form>
            </AuthPanel>
        </>
    );
}

VerifyEmail.layout = ({ labels }: Props) => ({
    title: labels.headTitle,
    hideHeader: true,
});
