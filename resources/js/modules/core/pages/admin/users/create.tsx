import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { UserForm } from '@/modules/core/components/admin/user-form';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    create as userCreate,
    index as usersIndex,
} from '@/routes/admin/users';
import type {
    UserManagementCan,
    UserManagementDefaults,
    UserManagementOptions,
} from '@/modules/core/types';
import type { BreadcrumbItem } from '@/shared/types';

type Props = {
    defaults: UserManagementDefaults;
    options: UserManagementOptions;
    can: UserManagementCan;
};

export default function UserCreate({ can, defaults, options }: Props) {
    const { t } = useTranslation({ namespace: 'core.admin.users' });

    return (
        <>
            <Head title={t('form.create_head_title')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <Badge variant="outline" className="rounded-md">
                            {t('title')}
                        </Badge>
                        <h1 className="text-2xl font-semibold tracking-normal text-foreground">
                            {t('form.create_title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('form.create_description')}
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
                    mode="create"
                    defaults={defaults}
                    options={options}
                    canSubmit={can.createUser && can.assignRole}
                    labels={{
                        validationTitle: t('form.validation_title'),
                        submit: t('actions.create'),
                        submitting: t('form.submitting_create'),
                        identitySection: t('form.identity_section'),
                        accessSection: t('form.access_section'),
                        languageSection: t('form.language_section'),
                        securitySection: t('form.security_section'),
                        passwordHelp: t('form.password_create_help'),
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
    {
        title: 'Create',
        href: userCreate(),
    },
];

UserCreate.layout = {
    breadcrumbs,
};
