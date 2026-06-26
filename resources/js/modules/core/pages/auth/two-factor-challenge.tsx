import { Form, Head } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useMemo, useState } from 'react';
import AuthPanel from '@/modules/core/components/auth/auth-panel';
import InputError from '@/modules/core/components/forms/input-error';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/shared/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/shared/hooks/use-two-factor-auth';
import { store } from '@/routes/two-factor/login';

type TwoFactorChallengeLabels = {
    headTitle: string;
    codeTitle: string;
    codeDescription: string;
    recoveryTitle: string;
    recoveryDescription: string;
    recoveryCodePlaceholder: string;
    submit: string;
    submitting: string;
    togglePrefix: string;
    useCode: string;
    useRecovery: string;
};

type Props = {
    labels: TwoFactorChallengeLabels;
};

export default function TwoFactorChallenge({ labels }: Props) {
    const [showRecoveryInput, setShowRecoveryInput] = useState<boolean>(false);
    const [code, setCode] = useState<string>('');

    const authConfigContent = useMemo<{
        title: string;
        description: string;
        toggleText: string;
    }>(() => {
        if (showRecoveryInput) {
            return {
                title: labels.recoveryTitle,
                description: labels.recoveryDescription,
                toggleText: labels.useCode,
            };
        }

        return {
            title: labels.codeTitle,
            description: labels.codeDescription,
            toggleText: labels.useRecovery,
        };
    }, [labels, showRecoveryInput]);

    const toggleRecoveryMode = (clearErrors: () => void): void => {
        setShowRecoveryInput(!showRecoveryInput);
        clearErrors();
        setCode('');
    };

    return (
        <>
            <Head title={labels.headTitle} />

            <AuthPanel
                title={authConfigContent.title}
                description={authConfigContent.description}
            >
                <Form
                    {...store.form()}
                    className="grid gap-5"
                    resetOnError
                    resetOnSuccess={!showRecoveryInput}
                >
                    {({ errors, processing, clearErrors }) => (
                        <>
                            {showRecoveryInput ? (
                                <>
                                    <Input
                                        name="recovery_code"
                                        type="text"
                                        placeholder={
                                            labels.recoveryCodePlaceholder
                                        }
                                        autoFocus={showRecoveryInput}
                                        required
                                        className="h-10"
                                        aria-invalid={Boolean(
                                            errors.recovery_code,
                                        )}
                                        aria-describedby={
                                            errors.recovery_code
                                                ? 'recovery-code-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="recovery-code-error"
                                        message={errors.recovery_code}
                                    />
                                </>
                            ) : (
                                <div className="flex flex-col items-center justify-center space-y-3 text-center">
                                    <div className="flex w-full items-center justify-center">
                                        <InputOTP
                                            name="code"
                                            maxLength={OTP_MAX_LENGTH}
                                            value={code}
                                            onChange={(value) => setCode(value)}
                                            disabled={processing}
                                            pattern={REGEXP_ONLY_DIGITS}
                                            autoFocus
                                        >
                                            <InputOTPGroup>
                                                {Array.from(
                                                    { length: OTP_MAX_LENGTH },
                                                    (_, index) => (
                                                        <InputOTPSlot
                                                            key={index}
                                                            index={index}
                                                        />
                                                    ),
                                                )}
                                            </InputOTPGroup>
                                        </InputOTP>
                                    </div>
                                    <InputError message={errors.code} />
                                </div>
                            )}

                            <Button
                                type="submit"
                                className="h-10 w-full rounded-md"
                                disabled={processing}
                            >
                                {processing ? labels.submitting : labels.submit}
                            </Button>

                            <div className="text-center text-sm text-muted-foreground">
                                <span>{labels.togglePrefix} </span>
                                <button
                                    type="button"
                                    className="cursor-pointer text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                    onClick={() =>
                                        toggleRecoveryMode(clearErrors)
                                    }
                                >
                                    {authConfigContent.toggleText}
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            </AuthPanel>
        </>
    );
}

TwoFactorChallenge.layout = ({ labels }: Props) => ({
    title: labels.headTitle,
    hideHeader: true,
});
