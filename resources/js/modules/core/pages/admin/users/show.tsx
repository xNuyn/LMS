import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { UserForm } from '@/modules/core/components/admin/user-form';
import { UserStatusBadge } from '@/modules/core/components/admin/user-status-badge';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { index as usersIndex, show as userShow } from '@/routes/admin/users';
import type {
    UserManagementCan,
    UserManagementDefaults,
    UserManagementItem,
    UserManagementOptions,
} from '@/modules/core/types';
import type { BreadcrumbItem } from '@/shared/types';

type Props = {
    user: UserManagementItem;
    defaults: UserManagementDefaults;
    options: UserManagementOptions;
    can: UserManagementCan;
};

export default function UserShow({ can, defaults, options, user }: Props) {
    const { t } = useTranslation({ namespace: 'core.admin.users' });

    return (
        <>
            <Head title={`${t('form.edit_head_title')} · ${user.email}`} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {user.email}
                            </Badge>
                            <UserStatusBadge
                                value={user.status}
                                label={t(`status.${user.status}`)}
                            />
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal text-foreground">
                            {t('form.edit_title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('form.edit_description')}
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={usersIndex()}>
                            <ArrowLeft className="size-4" />
                            {t('actions.back_to_list')}
                        </Link>
                    </Button>
                </div>
                <UserForm
                    mode="edit"
                    user={user}
                    defaults={defaults}
                    options={options}
                    canSubmit={Boolean(
                        can.updateThisUser && can.assignRoleToThisUser,
                    )}
                    labels={{
                        validationTitle: t('form.validation_title'),
                        submit: t('actions.save'),
                        submitting: t('form.submitting_update'),
                        identitySection: t('form.identity_section'),
                        accessSection: t('form.access_section'),
                        languageSection: t('form.language_section'),
                        securitySection: t('form.security_section'),
                        passwordHelp: t('form.password_edit_help'),
                        roleHelperTitle: t('form.role_helper_title'),
                        roleHelperDescription: t(
                            'form.role_helper_description',
                        ),
                    }}
                    fields={formFields(t)}
                    placeholders={formPlaceholders(t)}
                />
            </div>
        </>
    );
}

function formFields(t: (key: string) => string) {
    return {
        name: t('fields.name'),
        email: t('fields.email'),
        password: t('fields.password'),
        new_password: t('fields.new_password'),
        role: t('fields.role'),
        status: t('fields.status'),
        privacy_level: t('fields.privacy_level'),
        preferred_locale: t('fields.preferred_locale'),
        preferred_answer_language: t('fields.preferred_answer_language'),
    };
}

function formPlaceholders(t: (key: string) => string) {
    return {
        name: t('placeholders.name'),
        email: t('placeholders.email'),
        password: t('placeholders.password'),
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Users',
        href: usersIndex(),
    },
];

UserShow.layout = ({ user }: Props) => ({
    breadcrumbs: [
        ...breadcrumbs,
        {
            title: user.email,
            href: userShow(user.id),
        },
    ],
});
