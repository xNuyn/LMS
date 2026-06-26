import { useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import InputError from '@/modules/core/components/forms/input-error';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Button } from '@/shared/components/ui/button';
import { Checkbox } from '@/shared/components/ui/checkbox';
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
import { Textarea } from '@/shared/components/ui/textarea';
import { store as sampleStore, update as sampleUpdate } from '@/routes/sample';
import type {
    SampleFormDefaults,
    SampleItem,
    SampleOptions,
} from '@/modules/core/types/sample';
import type { FormEvent, ReactNode } from 'react';

type SampleFormProps = {
    defaults?: SampleFormDefaults;
    item?: SampleItem | null;
    mode: 'create' | 'update';
    options: SampleOptions;
    redirectTo?: 'detail' | 'list' | 'workbench';
    labels: {
        validationTitle: string;
        submit: string;
        submitting: string;
        reset: string;
        detailsSection: string;
        planningSection: string;
        visibilitySection: string;
    };
    fields: Record<string, string>;
    placeholders: Record<string, string>;
};

type SampleFormData = {
    sample_code: string;
    title: string;
    summary: string;
    status: string;
    priority: string;
    category: string;
    owner_name: string;
    due_date: string;
    estimate_hours: string;
    is_public: boolean;
    tag_list: string;
    return_to: 'detail' | 'list' | 'workbench';
};

export function SampleForm({
    defaults,
    item,
    mode,
    options,
    redirectTo = 'detail',
    labels,
    fields,
    placeholders,
}: SampleFormProps) {
    const form = useForm<SampleFormData>({
        sample_code: item?.sampleCode ?? defaults?.sample_code ?? '',
        title: item?.title ?? defaults?.title ?? '',
        summary: item?.summary ?? defaults?.summary ?? '',
        status: item?.status ?? defaults?.status ?? 'draft',
        priority: item?.priority ?? defaults?.priority ?? 'medium',
        category: item?.category ?? defaults?.category ?? 'operations',
        owner_name: item?.ownerName ?? defaults?.owner_name ?? '',
        due_date: item?.dueDate ?? defaults?.due_date ?? '',
        estimate_hours: item?.estimateHours ?? defaults?.estimate_hours ?? '0',
        is_public: item?.isPublic ?? defaults?.is_public ?? false,
        tag_list: item?.tags.join(', ') ?? defaults?.tag_list ?? '',
        return_to: redirectTo,
    });
    const formErrors = form.errors as Partial<Record<string, string>>;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (mode === 'update' && item) {
            form.patch(sampleUpdate(item.sampleCode).url, {
                preserveScroll: true,
            });

            return;
        }

        form.post(sampleStore().url, {
            preserveScroll: true,
        });
    }

    return (
        <form onSubmit={submit} className="grid gap-5">
            {form.hasErrors && (
                <Alert variant="destructive" className="rounded-lg">
                    <AlertTitle>{labels.validationTitle}</AlertTitle>
                    <AlertDescription>
                        {Object.values(form.errors)[0]}
                    </AlertDescription>
                </Alert>
            )}

            <section className="grid gap-4 rounded-lg border bg-card p-4 md:p-5">
                <div>
                    <h2 className="text-base font-medium">
                        {labels.detailsSection}
                    </h2>
                </div>
                <div className="grid gap-4 md:grid-cols-2">
                    <FieldGroup
                        id="sample_code"
                        label={fields.sample_code}
                        error={form.errors.sample_code}
                    >
                        <Input
                            id="sample_code"
                            value={form.data.sample_code}
                            onChange={(event) =>
                                form.setData('sample_code', event.target.value)
                            }
                            placeholder={placeholders.sample_code}
                            aria-invalid={Boolean(form.errors.sample_code)}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="title"
                        label={fields.title}
                        error={form.errors.title}
                    >
                        <Input
                            id="title"
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                            placeholder={placeholders.title}
                            aria-invalid={Boolean(form.errors.title)}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="owner_name"
                        label={fields.owner_name}
                        error={form.errors.owner_name}
                    >
                        <Input
                            id="owner_name"
                            value={form.data.owner_name}
                            onChange={(event) =>
                                form.setData('owner_name', event.target.value)
                            }
                            placeholder={placeholders.owner_name}
                            aria-invalid={Boolean(form.errors.owner_name)}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="category"
                        label={fields.category}
                        error={form.errors.category}
                    >
                        <Select
                            value={form.data.category}
                            onValueChange={(value) => {
                                if (value !== null) {
                                    form.setData('category', value);
                                }
                            }}
                        >
                            <SelectTrigger
                                id="category"
                                className="w-full rounded-md bg-background"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {options.categories.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FieldGroup>
                    <FieldGroup
                        id="summary"
                        label={fields.summary}
                        error={form.errors.summary}
                        className="md:col-span-2"
                    >
                        <Textarea
                            id="summary"
                            value={form.data.summary}
                            onChange={(event) =>
                                form.setData('summary', event.target.value)
                            }
                            placeholder={placeholders.summary}
                            aria-invalid={Boolean(form.errors.summary)}
                            className="min-h-28 rounded-md bg-background"
                        />
                    </FieldGroup>
                </div>
            </section>

            <section className="grid gap-4 rounded-lg border bg-card p-4 md:p-5">
                <h2 className="text-base font-medium">
                    {labels.planningSection}
                </h2>
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <FieldGroup
                        id="status"
                        label={fields.status}
                        error={form.errors.status}
                    >
                        <Select
                            value={form.data.status}
                            onValueChange={(value) => {
                                if (value !== null) {
                                    form.setData('status', value);
                                }
                            }}
                        >
                            <SelectTrigger
                                id="status"
                                className="w-full rounded-md bg-background"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {options.statuses.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FieldGroup>
                    <FieldGroup
                        id="priority"
                        label={fields.priority}
                        error={form.errors.priority}
                    >
                        <Select
                            value={form.data.priority}
                            onValueChange={(value) => {
                                if (value !== null) {
                                    form.setData('priority', value);
                                }
                            }}
                        >
                            <SelectTrigger
                                id="priority"
                                className="w-full rounded-md bg-background"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {options.priorities.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FieldGroup>
                    <FieldGroup
                        id="due_date"
                        label={fields.due_date}
                        error={form.errors.due_date}
                    >
                        <Input
                            id="due_date"
                            type="date"
                            value={form.data.due_date}
                            onChange={(event) =>
                                form.setData('due_date', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.due_date)}
                        />
                    </FieldGroup>
                    <FieldGroup
                        id="estimate_hours"
                        label={fields.estimate_hours}
                        error={form.errors.estimate_hours}
                    >
                        <Input
                            id="estimate_hours"
                            type="number"
                            min="0"
                            step="0.25"
                            value={form.data.estimate_hours}
                            onChange={(event) =>
                                form.setData(
                                    'estimate_hours',
                                    event.target.value,
                                )
                            }
                            aria-invalid={Boolean(form.errors.estimate_hours)}
                        />
                    </FieldGroup>
                </div>
            </section>

            <section className="grid gap-4 rounded-lg border bg-card p-4 md:p-5">
                <h2 className="text-base font-medium">
                    {labels.visibilitySection}
                </h2>
                <div className="grid gap-4 md:grid-cols-[1fr_auto] md:items-end">
                    <FieldGroup
                        id="tag_list"
                        label={fields.tag_list}
                        error={formErrors.tags ?? form.errors.tag_list}
                    >
                        <Input
                            id="tag_list"
                            value={form.data.tag_list}
                            onChange={(event) =>
                                form.setData('tag_list', event.target.value)
                            }
                            placeholder={placeholders.tag_list}
                            aria-invalid={Boolean(
                                formErrors.tags ?? form.errors.tag_list,
                            )}
                        />
                    </FieldGroup>
                    <label className="flex min-h-9 items-center gap-3 rounded-md border bg-background px-3 text-sm">
                        <Checkbox
                            checked={form.data.is_public}
                            onCheckedChange={(checked) =>
                                form.setData('is_public', checked === true)
                            }
                        />
                        <span>{fields.is_public}</span>
                    </label>
                </div>
            </section>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button
                    type="button"
                    variant="outline"
                    disabled={form.processing}
                    onClick={() => form.reset()}
                >
                    {labels.reset}
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {form.processing ? (
                        <Spinner />
                    ) : (
                        <Save className="size-4" />
                    )}
                    {form.processing ? labels.submitting : labels.submit}
                </Button>
            </div>
        </form>
    );
}

function FieldGroup({
    id,
    label,
    error,
    className,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={className ? `grid gap-2 ${className}` : 'grid gap-2'}>
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
