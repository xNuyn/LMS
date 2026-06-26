import { Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    CalendarDays,
    CheckCircle2,
    ClipboardList,
    KeyRound,
    RefreshCw,
    RotateCcw,
    Rocket,
    Save,
    UsersRound,
} from 'lucide-react';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    index as classroomsIndex,
    store as classroomsStore,
    update as classroomsUpdate,
} from '@/routes/lms/classrooms';
import type {
    ClassroomFormDefaults,
    ClassroomOptions,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { FormEvent, ReactNode } from 'react';
import { useMemo, useState } from 'react';

type ClassroomFormProps = {
    mode: 'create' | 'edit';
    defaults: ClassroomFormDefaults;
    options: ClassroomOptions;
    classroom?: ClassroomSummary;
};

const hasErrors = (errors: Record<string, string>): boolean =>
    Object.keys(errors).length > 0;

export function ClassroomForm({
    classroom,
    defaults,
    mode,
}: ClassroomFormProps) {
    const { t } = useTranslation();
    const form = useForm<ClassroomFormDefaults>(defaults);
    const isEdit = mode === 'edit';
    const [codeEdited, setCodeEdited] = useState(isEdit);
    const dateOrderError = useMemo(() => {
        if (
            form.data.starts_at === '' ||
            form.data.ends_at === '' ||
            form.data.ends_at >= form.data.starts_at
        ) {
            return undefined;
        }

        return t('form.date_order_error');
    }, [form.data.ends_at, form.data.starts_at, t]);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (dateOrderError) {
            return;
        }

        if (isEdit && classroom) {
            form.patch(classroomsUpdate(classroom.id).url, {
                preserveScroll: true,
            });

            return;
        }

        form.post(classroomsStore().url, {
            preserveScroll: true,
        });
    }

    function updateName(name: string) {
        form.setData('name', name);

        if (!isEdit && !codeEdited) {
            form.setData('code', classroomCodeFromName(name));
        }
    }

    function updateCode(code: string) {
        setCodeEdited(true);
        form.setData('code', normalizeClassroomCode(code));
    }

    function regenerateCode() {
        setCodeEdited(false);
        form.setData('code', classroomCodeFromName(form.data.name));
    }

    function resetForm() {
        form.setData({ ...defaults });
        form.clearErrors();
        setCodeEdited(isEdit);
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-5">
            {hasErrors(form.errors) ? (
                <Alert variant="destructive">
                    <AlertTitle>{t('form.error_title')}</AlertTitle>
                    <AlertDescription>
                        {t('form.error_description')}
                    </AlertDescription>
                </Alert>
            ) : null}

            {dateOrderError ? (
                <Alert variant="destructive">
                    <AlertTitle>{t('form.date_error_title')}</AlertTitle>
                    <AlertDescription>{dateOrderError}</AlertDescription>
                </Alert>
            ) : null}

            <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="flex flex-col gap-4">
                    <section className="rounded-lg border bg-background p-4">
                        <SectionHeader
                            icon={<ClipboardList className="size-4" />}
                            title={t('form.sections.identity')}
                            description={t('form.sections.identity_help')}
                        />
                        <div className="mt-4 grid gap-4 lg:grid-cols-2">
                            <Field
                                label={t('form.name')}
                                error={form.errors.name}
                                className="lg:col-span-2"
                                hint={t('form.hints.name')}
                            >
                                <Input
                                    value={form.data.name}
                                    onChange={(event) =>
                                        updateName(event.target.value)
                                    }
                                    aria-invalid={Boolean(form.errors.name)}
                                    placeholder={t('form.placeholders.name')}
                                />
                            </Field>

                            <Field
                                label={t('form.code')}
                                error={form.errors.code}
                                className="lg:col-span-2"
                                hint={
                                    codeEdited
                                        ? t('form.hints.code_manual')
                                        : t('form.hints.code_auto')
                                }
                            >
                                <div className="flex gap-2">
                                    <Input
                                        value={form.data.code}
                                        onChange={(event) =>
                                            updateCode(event.target.value)
                                        }
                                        aria-invalid={Boolean(form.errors.code)}
                                        placeholder={t(
                                            'form.placeholders.code',
                                        )}
                                        className="font-mono uppercase"
                                    />
                                    {!isEdit ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            onClick={regenerateCode}
                                            aria-label={t(
                                                'form.regenerate_code',
                                            )}
                                            title={t('form.regenerate_code')}
                                        >
                                            <RefreshCw className="size-4" />
                                        </Button>
                                    ) : null}
                                </div>
                            </Field>
                        </div>
                    </section>

                    <section className="rounded-lg border bg-background p-4">
                        <SectionHeader
                            icon={<CalendarDays className="size-4" />}
                            title={t('form.sections.schedule')}
                            description={t('form.sections.schedule_help')}
                        />
                        <div className="mt-4 grid gap-4 lg:grid-cols-2">
                            <Field
                                label={t('form.starts_at')}
                                error={form.errors.starts_at}
                            >
                                <Input
                                    type="date"
                                    value={form.data.starts_at}
                                    onInput={(event) =>
                                        form.setData(
                                            'starts_at',
                                            event.currentTarget.value,
                                        )
                                    }
                                    onChange={(event) =>
                                        form.setData(
                                            'starts_at',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={Boolean(
                                        form.errors.starts_at,
                                    )}
                                />
                            </Field>

                            <Field
                                label={t('form.ends_at')}
                                error={form.errors.ends_at ?? dateOrderError}
                            >
                                <Input
                                    type="date"
                                    value={form.data.ends_at}
                                    onInput={(event) =>
                                        form.setData(
                                            'ends_at',
                                            event.currentTarget.value,
                                        )
                                    }
                                    onChange={(event) =>
                                        form.setData(
                                            'ends_at',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={Boolean(
                                        form.errors.ends_at ?? dateOrderError,
                                    )}
                                />
                            </Field>
                        </div>
                    </section>

                    <section className="rounded-lg border bg-background p-4">
                        <SectionHeader
                            icon={<KeyRound className="size-4" />}
                            title={t('form.sections.notes')}
                            description={t('form.sections.notes_help')}
                        />
                        <Field
                            label={t('form.description')}
                            error={form.errors.description}
                            className="mt-4"
                        >
                            <Textarea
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={Boolean(form.errors.description)}
                                placeholder={t('form.placeholders.description')}
                                className="min-h-32"
                            />
                        </Field>
                    </section>
                </div>

                <aside className="flex flex-col gap-4">
                    <section className="rounded-lg border bg-background p-4">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <h2 className="text-sm font-medium">
                                    {t('form.preview.title')}
                                </h2>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {t('form.preview.description')}
                                </p>
                            </div>
                            <Badge variant="secondary">
                                {t('form.preview.status_draft')}
                            </Badge>
                        </div>
                        <div className="mt-4 space-y-3">
                            <PreviewRow
                                label={t('form.name')}
                                value={
                                    form.data.name ||
                                    t('form.preview.empty_name')
                                }
                            />
                            <PreviewRow
                                label={t('form.code')}
                                value={
                                    form.data.code ||
                                    t('form.preview.empty_code')
                                }
                                mono
                            />
                            <PreviewRow
                                label={t('form.preview.schedule')}
                                value={schedulePreview(
                                    form.data.starts_at,
                                    form.data.ends_at,
                                    t('form.preview.empty_schedule'),
                                )}
                            />
                        </div>
                    </section>

                    <section className="rounded-lg border bg-background p-4">
                        <h2 className="text-sm font-medium">
                            {t('form.next_steps.title')}
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {t('form.next_steps.description')}
                        </p>
                        <div className="mt-4 space-y-3">
                            <NextStep
                                icon={<BookOpen className="size-4" />}
                                title={t('form.next_steps.curriculum')}
                            />
                            <NextStep
                                icon={<UsersRound className="size-4" />}
                                title={t('form.next_steps.learners')}
                            />
                            <NextStep
                                icon={<Rocket className="size-4" />}
                                title={t('form.next_steps.activate')}
                            />
                        </div>
                    </section>
                </aside>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button asChild variant="outline">
                    <Link href={classroomsIndex()}>
                        <ArrowLeft className="size-4" />
                        {t('form.cancel')}
                    </Link>
                </Button>
                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={resetForm}
                        disabled={form.processing}
                    >
                        <RotateCcw className="size-4" />
                        {t('form.reset')}
                    </Button>
                    <Button
                        type="submit"
                        disabled={form.processing || Boolean(dateOrderError)}
                    >
                        <Save className="size-4" />
                        {t('form.save')}
                    </Button>
                </div>
            </div>
        </form>
    );
}

function SectionHeader({
    description,
    icon,
    title,
}: {
    icon: ReactNode;
    title: string;
    description: string;
}) {
    return (
        <div className="flex items-start gap-3">
            <span className="flex size-8 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                {icon}
            </span>
            <div className="min-w-0">
                <h2 className="text-sm font-medium">{title}</h2>
                <p className="mt-1 text-xs leading-5 text-muted-foreground">
                    {description}
                </p>
            </div>
        </div>
    );
}

function PreviewRow({
    label,
    mono = false,
    value,
}: {
    label: string;
    value: string;
    mono?: boolean;
}) {
    return (
        <div className="rounded-md border bg-muted/20 px-3 py-2">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div
                className={
                    mono
                        ? 'mt-1 break-all font-mono text-sm font-medium'
                        : 'mt-1 break-words text-sm font-medium'
                }
            >
                {value}
            </div>
        </div>
    );
}

function NextStep({ icon, title }: { icon: ReactNode; title: string }) {
    return (
        <div className="flex items-center gap-3 rounded-md border bg-muted/20 px-3 py-2 text-sm">
            <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-background text-muted-foreground">
                {icon}
            </span>
            <span className="min-w-0 flex-1">{title}</span>
            <CheckCircle2 className="size-4 text-muted-foreground" />
        </div>
    );
}

type FieldProps = {
    label: string;
    error?: string;
    children: ReactNode;
    className?: string;
    hint?: string;
};

function Field({ children, className, error, hint, label }: FieldProps) {
    return (
        <div className={className}>
            <Label className="mb-2 block text-sm font-medium">{label}</Label>
            {children}
            {hint ? (
                <p className="mt-1 text-xs text-muted-foreground">{hint}</p>
            ) : null}
            {error ? (
                <p className="mt-1 text-xs text-destructive">{error}</p>
            ) : null}
        </div>
    );
}

function classroomCodeFromName(value: string): string {
    return normalizeClassroomCode(value);
}

function normalizeClassroomCode(value: string): string {
    return value
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toUpperCase()
        .trim()
        .replace(/[^A-Z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function schedulePreview(startsAt: string, endsAt: string, fallback: string) {
    if (startsAt === '' && endsAt === '') {
        return fallback;
    }

    if (startsAt === '') {
        return endsAt;
    }

    if (endsAt === '') {
        return startsAt;
    }

    return `${startsAt} - ${endsAt}`;
}
