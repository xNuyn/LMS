import { Head, router, usePage } from '@inertiajs/react';
import { Loader2, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/modules/core/components/common/heading';
import {
    Avatar,
    AvatarFallback,
    AvatarImage,
} from '@/shared/components/ui/avatar';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { useInitials } from '@/shared/hooks/use-initials';
import { useTranslation } from '@/shared/hooks/use-translation';
import { userAvatarUrl } from '@/shared/lib/avatar';
import { edit } from '@/routes/profile';
import { update as profileAvatarUpdate } from '@/routes/profile/avatar';

export default function Profile() {
    const { auth, errors } = usePage().props;
    const { t } = useTranslation({ namespace: 'core.settings' });
    const getInitials = useInitials();
    const initials = getInitials(auth.user.name);
    const avatarUrl = userAvatarUrl(auth.user);
    const fileInputRef = useRef<HTMLInputElement>(null);
    const [isUploading, setIsUploading] = useState(false);

    const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];

        if (!file) {
            return;
        }

        router.post(
            profileAvatarUpdate.url(),
            { avatar: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setIsUploading(true),
                onSuccess: () => {
                    toast.success(t('profile.photo.success'));
                },
                onError: (err) => {
                    const message = err.avatar ?? t('profile.photo.error');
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
            <Head title={t('profile.title')} />

            <h1 className="sr-only">{t('profile.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('profile.title')}
                    description={t('profile.description')}
                />

                {/* Avatar Upload */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-6">
                    <Avatar className="h-24 w-24 ring-4 ring-background">
                        {avatarUrl ? (
                            <AvatarImage src={avatarUrl} alt={auth.user.name} />
                        ) : null}
                        <AvatarFallback className="bg-primary/10 text-2xl font-semibold text-primary">
                            {initials}
                        </AvatarFallback>
                    </Avatar>

                    <div className="space-y-1">
                        <h3 className="text-sm font-medium">
                            {t('profile.photo.title')}
                        </h3>
                        <p className="text-sm text-muted-foreground">
                            {t('profile.photo.description')}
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
                                onClick={() => fileInputRef.current?.click()}
                            >
                                {isUploading ? (
                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                ) : (
                                    <Upload className="mr-2 h-4 w-4" />
                                )}
                                {isUploading
                                    ? t('profile.photo.uploading')
                                    : t('profile.photo.upload_btn')}
                            </Button>
                        </div>
                        {errors.avatar && (
                            <p className="mt-2 text-sm font-medium text-destructive">
                                {errors.avatar as string}
                            </p>
                        )}
                    </div>
                </div>

                {/* Save form is intentionally disabled; profile is view-only. */}
                <div className="space-y-6">
                    <div className="grid gap-2">
                        <Label htmlFor="name">{t('profile.fields.name')}</Label>

                        <Input
                            id="name"
                            className="mt-1 block w-full"
                            value={auth.user.name}
                            name="name"
                            autoComplete="name"
                            readOnly
                            disabled
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">
                            {t('profile.fields.email')}
                        </Label>

                        <Input
                            id="email"
                            type="email"
                            className="mt-1 block w-full"
                            value={auth.user.email}
                            name="email"
                            autoComplete="username"
                            readOnly
                            disabled
                        />
                    </div>
                </div>
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
