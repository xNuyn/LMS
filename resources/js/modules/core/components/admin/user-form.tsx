import { useForm } from '@inertiajs/react';
import { AlertTriangle, KeyRound, Save, Shield, UserRound } from 'lucide-react';
import InputError from '@/modules/core/components/forms/input-error';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { Spinner } from '@/shared/components/ui/spinner';
import { store as userStore, update as userUpdate } from '@/routes/admin/users';
import type {
    UserManagementDefaults,
    UserManagementItem,
    UserManagementOptions,
} from '@/modules/core/types';
import type { FormEvent, ReactNode } from 'react';

type UserFormData = {
    name: string;
    email: string;
    password: string;
    role: string;
    status: string;
    privacy_level: string;
    preferred_locale: string;
    preferred_answer_language: string;
};

type UserFormProps = {
    defaults: UserManagementDefaults;
    mode: 'create' | 'edit';
    options: UserManagementOptions;
    user?: UserManagementItem | null;
    canSubmit: boolean;
    labels: {
        validationTitle: string;
        submit: string;
        submitting: string;
        identitySection: string;
        accessSection: string;
        languageSection: string;
        securitySection: string;
        passwordHelp: string;
        roleHelperTitle: string;
        roleHelperDescription: string;
    };
    fields: Record<string, string>;
    placeholders: Record<string, string>;
};

export function UserForm({
    canSubmit,
    defaults,
    fields,
    labels,
    mode,
    options,
    placeholders,
    user,
}: UserFormProps) {
    const currentRole = user?.roles[0]?.value ?? defaults.role;
    const form = useForm<UserFormData>({
        name: user?.name ?? defaults.name,
        email: user?.email ?? defaults.email,
        password: defaults.password,
        role: currentRole,
        status: user?.status ?? defaults.status,
        privacy_level: String(user?.privacyLevel ?? defaults.privacy_level),
        preferred_locale: user?.preferredLocale ?? defaults.preferred_locale,
        preferred_answer_language:
            user?.preferredAnswerLanguage ?? defaults.preferred_answer_language,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!canSubmit) {
            return;
        }

        if (mode === 'edit' && user) {
            form.patch(userUpdate(user.id).url, {
                preserveScroll: true,
            });

            return;
        }

        form.post(userStore().url, {
            preserveScroll: true,
        });
    }

    return (
        <form onSubmit={submit} className="grid gap-5">
            {form.hasErrors && (
                <Alert variant="destructive" className="rounded-lg">
                    <AlertTriangle className="size-4" />
                    <AlertTitle>{labels.validationTitle}</AlertTitle>
                    <AlertDescription>
                        {Object.values(form.errors)[0]}
                    </AlertDescription>
                </Alert>
            )}

            <section className="grid gap-4 rounded-lg border bg-card/80 p-4 md:p-5">
                <SectionTitle
                    icon={<UserRound />}
                    title={labels.identitySection}
                />
                <div className="grid gap-4 md:grid-cols-2">
                    <FieldGroup
                        id="name"
                        label={fields.name}
                        error={form.errors.name}
                    >
                        <Input
                            id="name"
                            value={form.data.name}
                            disabled={!canSubmit}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            placeholder={placeholders.name}
                            aria-invalid={Boolean(form.errors.name)}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="email"
                        label={fields.email}
                        error={form.errors.email}
                    >
                        <Input
                            id="email"
                            type="email"
                            value={form.data.email}
                            disabled={!canSubmit}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            placeholder={placeholders.email}
                            aria-invalid={Boolean(form.errors.email)}
                        />
                    </FieldGroup>
                </div>
            </section>

            <section className="grid gap-4 rounded-lg border bg-card/80 p-4 md:p-5">
                <SectionTitle icon={<Shield />} title={labels.accessSection} />
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <FieldGroup
                        id="role"
                        label={fields.role}
                        error={form.errors.role}
                    >
                        <UserSelect
                            id="role"
                            value={form.data.role}
                            options={options.roles}
                            onValueChange={(role) => form.setData('role', role)}
                            disabled={!canSubmit}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="status"
                        label={fields.status}
                        error={form.errors.status}
                    >
                        <UserSelect
                            id="status"
                            value={form.data.status}
                            options={options.statuses}
                            onValueChange={(status) =>
                                form.setData('status', status)
                            }
                            disabled={!canSubmit}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="privacy_level"
                        label={fields.privacy_level}
                        error={form.errors.privacy_level}
                    >
                        <UserSelect
                            id="privacy_level"
                            value={form.data.privacy_level}
                            options={options.privacyLevels}
                            onValueChange={(privacyLevel) =>
                                form.setData('privacy_level', privacyLevel)
                            }
                            disabled={!canSubmit}
                        />
                    </FieldGroup>
                </div>
                <Alert className="rounded-lg">
                    <Shield className="size-4" />
                    <AlertTitle>{labels.roleHelperTitle}</AlertTitle>
                    <AlertDescription>
                        {labels.roleHelperDescription}
                    </AlertDescription>
                </Alert>
            </section>

            <section className="grid gap-4 rounded-lg border bg-card/80 p-4 md:p-5">
                <SectionTitle title={labels.languageSection} />
                <div className="grid gap-4 md:grid-cols-2">
                    <FieldGroup
                        id="preferred_locale"
                        label={fields.preferred_locale}
                        error={form.errors.preferred_locale}
                    >
                        <UserSelect
                            id="preferred_locale"
                            value={form.data.preferred_locale}
                            options={options.locales}
                            onValueChange={(locale) =>
                                form.setData('preferred_locale', locale)
                            }
                            disabled={!canSubmit}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="preferred_answer_language"
                        label={fields.preferred_answer_language}
                        error={form.errors.preferred_answer_language}
                    >
                        <UserSelect
                            id="preferred_answer_language"
                            value={form.data.preferred_answer_language}
                            options={options.answerLanguages}
                            onValueChange={(language) =>
                                form.setData(
                                    'preferred_answer_language',
                                    language,
                                )
                            }
                            disabled={!canSubmit}
                        />
                    </FieldGroup>
                </div>
            </section>

            <section className="grid gap-4 rounded-lg border bg-card/80 p-4 md:p-5">
                <SectionTitle
                    icon={<KeyRound />}
                    title={labels.securitySection}
                />
                <FieldGroup
                    id="password"
                    label={
                        mode === 'create'
                            ? fields.password
                            : fields.new_password
                    }
                    error={form.errors.password}
                >
                    <Input
                        id="password"
                        type="password"
                        value={form.data.password}
                        onChange={(event) =>
                            form.setData('password', event.target.value)
                        }
                        placeholder={placeholders.password}
                        aria-invalid={Boolean(form.errors.password)}
                        disabled={!canSubmit}
                    />
                    <p className="text-xs leading-5 text-muted-foreground">
                        {labels.passwordHelp}
                    </p>
                </FieldGroup>
            </section>

            <div className="flex justify-end">
                <Button type="submit" disabled={!canSubmit || form.processing}>
                    {form.processing ? (
                        <>
                            <Spinner className="size-4" />
                            {labels.submitting}
                        </>
                    ) : (
                        <>
                            <Save className="size-4" />
                            {labels.submit}
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
}

function FieldGroup({
    children,
    error,
    id,
    label,
}: {
    children: ReactNode;
    error?: string;
    id: string;
    label: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function SectionTitle({ icon, title }: { icon?: ReactNode; title: string }) {
    return (
        <div className="flex items-center gap-2 text-sm font-medium">
            {icon && <span className="[&_svg]:size-4">{icon}</span>}
            {title}
        </div>
    );
}

function UserSelect({
    disabled = false,
    id,
    onValueChange,
    options,
    value,
}: {
    disabled?: boolean;
    id: string;
    onValueChange: (value: string) => void;
    options: Array<{ value: string; label: string }>;
    value: string;
}) {
    return (
        <Select
            value={value}
            onValueChange={(nextValue) => {
                if (nextValue !== null) {
                    onValueChange(nextValue);
                }
            }}
            disabled={disabled}
        >
            <SelectTrigger id={id} className="w-full rounded-md bg-background">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
