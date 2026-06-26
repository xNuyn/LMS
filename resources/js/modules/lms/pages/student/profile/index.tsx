import { Form, Head, router, usePage } from '@inertiajs/react';
import { Loader2, Upload, ShieldCheck } from 'lucide-react';
import { useRef, useEffect, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/modules/core/components/common/heading';
import InputError from '@/modules/core/components/forms/input-error';
import PasswordInput from '@/modules/core/components/forms/password-input';
import TwoFactorRecoveryCodes from '@/modules/core/components/settings/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/modules/core/components/settings/two-factor-setup-modal';
import {
    Avatar,
    AvatarFallback,
    AvatarImage,
} from '@/shared/components/ui/avatar';
import { Button } from '@/shared/components/ui/button';
import { Card, CardContent } from '@/shared/components/ui/card';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { useInitials } from '@/shared/hooks/use-initials';
import { useTranslation } from '@/shared/hooks/use-translation';
import { useTwoFactorAuth } from '@/shared/hooks/use-two-factor-auth';
import { userAvatarUrl } from '@/shared/lib/avatar';
import SecurityController from '@/actions/Modules/Core/Http/Controllers/Settings/SecurityController';
import { update as studentProfileAvatarUpdate } from '@/routes/lms/student/profile/avatar';
import { disable, enable } from '@/routes/two-factor';

type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
    passwordRules?: string;
};

export default function StudentProfile({
    canManageTwoFactor = false,
    requiresConfirmation = false,
    twoFactorEnabled = false,
    passwordRules = '',
}: Props) {
    const { t } = useTranslation();
    const { auth, errors } = usePage().props;
    const getInitials = useInitials();
    const initials = getInitials(auth.user.name);
    const avatarUrl = userAvatarUrl(auth.user);
    const fileInputRef = useRef<HTMLInputElement>(null);

    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors: twoFactorErrors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);
    const prevTwoFactorEnabled = useRef(twoFactorEnabled);

    useEffect(() => {
        if (prevTwoFactorEnabled.current && !twoFactorEnabled) {
            clearTwoFactorAuthData();
        }

        prevTwoFactorEnabled.current = twoFactorEnabled;
    }, [twoFactorEnabled, clearTwoFactorAuthData]);

    const [isUploading, setIsUploading] = useState(false);

    const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];

        if (!file) {
            return;
        }

        router.post(
            studentProfileAvatarUpdate.url(),
            { avatar: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setIsUploading(true),
                onSuccess: () => {
                    toast.success(t('photo.success'));
                },
                onError: (err) => {
                    const message = err.avatar ?? 'Failed to update avatar';
                    toast.error(message);
                },
                onFinish: () => {
                    setIsUploading(false);

                    if (fileInputRef.current) {
                        fileInputRef.current.value = '';
                    }
                },
            },
        );
    };

    return (
        <>
            <Head title={t('head_title')} />

            <div className="space-y-6">
                <Heading title={t('title')} description={t('description')} />

                <div className="space-y-6 xl:space-y-8">
                    <Card className="border-[var(--student-border)] bg-[var(--student-surface)] shadow-sm">
                        <CardContent className="pt-6">
                            <div className="space-y-8">
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-6">
                                    <Avatar className="h-24 w-24 ring-4 ring-background">
                                        {avatarUrl ? (
                                            <AvatarImage
                                                src={avatarUrl}
                                                alt={auth.user.name}
                                            />
                                        ) : null}
                                        <AvatarFallback className="bg-primary/10 text-2xl font-semibold text-primary">
                                            {initials}
                                        </AvatarFallback>
                                    </Avatar>

                                    <div className="space-y-1">
                                        <h3 className="text-sm font-medium">
                                            {t('photo.title')}
                                        </h3>
                                        <p className="text-sm text-muted-foreground">
                                            {t('photo.description')}
                                        </p>
                                        <div className="mt-2 flex items-center gap-3">
                                            <Input
                                                type="file"
                                                ref={fileInputRef}
                                                className="hidden"
                                                accept="image/jpeg,image/png,image/webp"
                                                onChange={handleFileChange}
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                disabled={isUploading}
                                                onClick={() =>
                                                    fileInputRef.current?.click()
                                                }
                                            >
                                                {isUploading ? (
                                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                ) : (
                                                    <Upload className="mr-2 h-4 w-4" />
                                                )}
                                                {isUploading
                                                    ? t('photo.uploading')
                                                    : t('photo.upload_btn')}
                                            </Button>
                                        </div>
                                        {errors.avatar && (
                                            <p className="mt-2 text-sm font-medium text-destructive">
                                                {errors.avatar as string}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div className="grid gap-6">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('info.name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            value={auth.user.name}
                                            className="bg-muted/50"
                                            readOnly
                                            disabled
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            {t('info.email')}
                                        </Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            value={auth.user.email}
                                            className="bg-muted/50"
                                            readOnly
                                            disabled
                                        />
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="border-[var(--student-border)] bg-[var(--student-surface)] shadow-sm">
                        <CardContent className="pt-6">
                            <Heading
                                variant="small"
                                title={t('password.title')}
                                description={t('password.description')}
                            />

                            <Form
                                {...SecurityController.update.form()}
                                options={{
                                    preserveScroll: true,
                                }}
                                resetOnError={[
                                    'password',
                                    'password_confirmation',
                                    'current_password',
                                ]}
                                resetOnSuccess
                                onError={(errors) => {
                                    if (errors.password) {
                                        passwordInput.current?.focus();
                                    }

                                    if (errors.current_password) {
                                        currentPasswordInput.current?.focus();
                                    }
                                }}
                                className="mt-6 space-y-6"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="current_password">
                                                {t('password.current')}
                                            </Label>

                                            <PasswordInput
                                                id="current_password"
                                                ref={currentPasswordInput}
                                                name="current_password"
                                                className="mt-1 block w-full"
                                                autoComplete="current-password"
                                                placeholder={t(
                                                    'password.current',
                                                )}
                                            />

                                            <InputError
                                                message={
                                                    errors.current_password
                                                }
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="password">
                                                {t('password.new')}
                                            </Label>

                                            <PasswordInput
                                                id="password"
                                                ref={passwordInput}
                                                name="password"
                                                className="mt-1 block w-full"
                                                autoComplete="new-password"
                                                placeholder={t('password.new')}
                                                passwordrules={passwordRules}
                                            />

                                            <InputError
                                                message={errors.password}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="password_confirmation">
                                                {t('password.confirm')}
                                            </Label>

                                            <PasswordInput
                                                id="password_confirmation"
                                                name="password_confirmation"
                                                className="mt-1 block w-full"
                                                autoComplete="new-password"
                                                placeholder={t(
                                                    'password.confirm',
                                                )}
                                                passwordrules={passwordRules}
                                            />

                                            <InputError
                                                message={
                                                    errors.password_confirmation
                                                }
                                            />
                                        </div>

                                        <div className="flex items-center gap-4">
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                                data-test="update-password-button"
                                            >
                                                {t('password.save')}
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>

                    {canManageTwoFactor && (
                        <Card className="border-[var(--student-border)] bg-[var(--student-surface)] shadow-sm">
                            <CardContent className="pt-6">
                                <Heading
                                    variant="small"
                                    title={t('two_factor.title')}
                                    description={t('two_factor.description')}
                                />

                                <div className="mt-6">
                                    {twoFactorEnabled ? (
                                        <div className="flex flex-col items-start justify-start space-y-4">
                                            <p className="text-sm text-muted-foreground">
                                                {t('two_factor.enabled_msg')}
                                            </p>

                                            <div className="relative inline">
                                                <Form {...disable.form()}>
                                                    {({ processing }) => (
                                                        <Button
                                                            variant="destructive"
                                                            type="submit"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            {t(
                                                                'two_factor.disable_btn',
                                                            )}
                                                        </Button>
                                                    )}
                                                </Form>
                                            </div>

                                            <TwoFactorRecoveryCodes
                                                recoveryCodesList={
                                                    recoveryCodesList
                                                }
                                                fetchRecoveryCodes={
                                                    fetchRecoveryCodes
                                                }
                                                errors={twoFactorErrors}
                                            />
                                        </div>
                                    ) : (
                                        <div className="flex flex-col items-start justify-start space-y-4">
                                            <p className="text-sm text-muted-foreground">
                                                {t('two_factor.disabled_msg')}
                                            </p>

                                            <div>
                                                {hasSetupData ? (
                                                    <Button
                                                        onClick={() =>
                                                            setShowSetupModal(
                                                                true,
                                                            )
                                                        }
                                                    >
                                                        <ShieldCheck />
                                                        {t(
                                                            'two_factor.continue_setup',
                                                        )}
                                                    </Button>
                                                ) : (
                                                    <Form
                                                        {...enable.form()}
                                                        onSuccess={() =>
                                                            setShowSetupModal(
                                                                true,
                                                            )
                                                        }
                                                    >
                                                        {({ processing }) => (
                                                            <Button
                                                                type="submit"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                {t(
                                                                    'two_factor.enable_btn',
                                                                )}
                                                            </Button>
                                                        )}
                                                    </Form>
                                                )}
                                            </div>
                                        </div>
                                    )}
                                </div>

                                <TwoFactorSetupModal
                                    isOpen={showSetupModal}
                                    onClose={() => setShowSetupModal(false)}
                                    requiresConfirmation={requiresConfirmation}
                                    twoFactorEnabled={twoFactorEnabled}
                                    qrCodeSvg={qrCodeSvg}
                                    manualSetupKey={manualSetupKey}
                                    clearSetupData={clearSetupData}
                                    fetchSetupData={fetchSetupData}
                                    errors={twoFactorErrors}
                                />
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </>
    );
}
