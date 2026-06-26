import { Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    FileQuestion,
    Save,
    Settings2,
    SlidersHorizontal,
} from 'lucide-react';
import { loadSeriesOptions } from '@/modules/lms/components/assessment/content-series-options';
import { AsyncOptionCombobox } from '@/shared/components/forms/async-option-combobox';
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
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    index as quizzesIndex,
    store as quizzesStore,
    update as quizzesUpdate,
} from '@/routes/lms/quizzes';
import type {
    QuizFormDefaults,
    QuizOptions,
    QuizSummary,
} from '@/modules/lms/types';
import type { FormEvent, ReactNode } from 'react';

type QuizFormProps = {
    mode: 'create' | 'edit';
    defaults: QuizFormDefaults;
    options: QuizOptions;
    quiz?: QuizSummary;
};

const visibilityOptions = ['private', 'company', 'organization', 'public'];
const gradingModeOptions = ['auto', 'manual', 'mixed'];
const selectionModeOptions = ['fixed', 'random_pool', 'hybrid'];
const resultPolicyOptions = [
    'after_submit',
    'after_close',
    'manual_release',
    'never',
];

export function QuizForm({ defaults, mode, options, quiz }: QuizFormProps) {
    const { t } = useTranslation();
    const form = useForm<QuizFormDefaults>(defaults);
    const isEdit = mode === 'edit';
    const isFixedSelection = form.data.question_selection_mode === 'fixed';
    const fixedQuestionCount =
        isEdit && quiz ? String(quiz.fixedItemsCount) : '';

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (isEdit && quiz) {
            form.patch(quizzesUpdate(quiz.id).url, { preserveScroll: true });

            return;
        }

        form.post(quizzesStore().url, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-5">
            {Object.keys(form.errors).length > 0 ? (
                <Alert variant="destructive">
                    <AlertTitle>{t('form.error_title')}</AlertTitle>
                    <AlertDescription>
                        {t('form.error_description')}
                    </AlertDescription>
                </Alert>
            ) : null}

            <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_24rem]">
                <div className="space-y-4">
                    <FormSection
                        icon={<FileQuestion className="size-4" />}
                        title={t('form.sections.details')}
                    >
                        <div className="grid gap-4 lg:grid-cols-2">
                            <Field
                                label={t('form.title')}
                                error={form.errors.title}
                                className="lg:col-span-2"
                            >
                                <Input
                                    value={form.data.title}
                                    onChange={(event) =>
                                        form.setData(
                                            'title',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>

                            <Field
                                label={t('form.quiz_type')}
                                error={form.errors.quiz_type}
                            >
                                <Select
                                    value={form.data.quiz_type}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'quiz_type',
                                            value ?? 'checkpoint',
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {options.quizTypes.map((type) => (
                                            <SelectItem
                                                key={type.value}
                                                value={type.value}
                                            >
                                                {type.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </Field>

                            <Field
                                label={t('form.series')}
                                error={form.errors.series_id}
                            >
                                <AsyncOptionCombobox
                                    value={form.data.series_id}
                                    onValueChange={(value) =>
                                        form.setData('series_id', value)
                                    }
                                    initialOptions={options.series}
                                    loadOptions={loadSeriesOptions}
                                    placeholder={t('form.no_series')}
                                    searchPlaceholder={t('form.search_series')}
                                    emptyText={t('form.no_series_results')}
                                    loadingText={t('form.loading_series')}
                                    clearLabel={t('form.no_series')}
                                    allowClear
                                    invalid={Boolean(form.errors.series_id)}
                                />
                            </Field>

                            <Field
                                label={t('form.visibility')}
                                error={form.errors.visibility}
                            >
                                <Select
                                    value={form.data.visibility}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'visibility',
                                            value ?? 'private',
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {visibilityOptions.map((visibility) => (
                                            <SelectItem
                                                key={visibility}
                                                value={visibility}
                                            >
                                                {t(
                                                    `form.visibility_options.${visibility}`,
                                                )}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </Field>

                            <Field
                                label={t('form.description')}
                                error={form.errors.description}
                                className="lg:col-span-2"
                            >
                                <Textarea
                                    value={form.data.description}
                                    onChange={(event) =>
                                        form.setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                    className="min-h-28"
                                />
                            </Field>
                        </div>
                    </FormSection>

                    <FormSection
                        icon={<SlidersHorizontal className="size-4" />}
                        title={t('form.sections.delivery')}
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label={t('form.time_limit_minutes')}
                                error={form.errors.time_limit_minutes}
                            >
                                <Input
                                    type="number"
                                    min="1"
                                    value={form.data.time_limit_minutes}
                                    onChange={(event) =>
                                        form.setData(
                                            'time_limit_minutes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>

                            <Field
                                label={t('form.attempt_limit')}
                                error={form.errors.attempt_limit}
                            >
                                <Input
                                    type="number"
                                    min="1"
                                    value={form.data.attempt_limit}
                                    onChange={(event) =>
                                        form.setData(
                                            'attempt_limit',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>

                            <Field
                                label={t('form.question_count')}
                                error={form.errors.question_count}
                            >
                                <Input
                                    type="number"
                                    min="1"
                                    value={
                                        isFixedSelection
                                            ? fixedQuestionCount
                                            : form.data.question_count
                                    }
                                    disabled={isFixedSelection}
                                    onChange={(event) =>
                                        form.setData(
                                            'question_count',
                                            event.target.value,
                                        )
                                    }
                                />
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {isFixedSelection
                                        ? t('form.question_count_fixed_hint')
                                        : t('form.question_count_pool_hint')}
                                </p>
                            </Field>

                            <OptionSelect
                                label={t('form.question_selection_mode')}
                                value={form.data.question_selection_mode}
                                options={selectionModeOptions}
                                labelPrefix="form.selection_mode_options"
                                onChange={(value) => {
                                    if (value === 'fixed') {
                                        form.setData({
                                            ...form.data,
                                            question_selection_mode: value,
                                            question_count: '',
                                        });

                                        return;
                                    }

                                    form.setData(
                                        'question_selection_mode',
                                        value,
                                    );
                                }}
                            />
                        </div>
                    </FormSection>
                </div>

                <div className="space-y-4">
                    <FormSection
                        icon={<Settings2 className="size-4" />}
                        title={t('form.sections.scoring')}
                    >
                        <div className="grid gap-4">
                            <Field
                                label={t('form.pass_score')}
                                error={form.errors.pass_score}
                            >
                                <Input
                                    type="number"
                                    min="0"
                                    value={form.data.pass_score}
                                    onChange={(event) =>
                                        form.setData(
                                            'pass_score',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>

                            <OptionSelect
                                label={t('form.grading_mode')}
                                value={form.data.grading_mode}
                                options={gradingModeOptions}
                                labelPrefix="form.grading_mode_options"
                                onChange={(value) =>
                                    form.setData('grading_mode', value)
                                }
                            />
                            <OptionSelect
                                label={t('form.show_result_policy')}
                                value={form.data.show_result_policy}
                                options={resultPolicyOptions}
                                labelPrefix="form.result_policy_options"
                                onChange={(value) =>
                                    form.setData('show_result_policy', value)
                                }
                            />
                        </div>
                    </FormSection>

                    <FormSection title={t('form.sections.randomization')}>
                        <div className="grid gap-3 text-sm">
                            <BooleanField
                                checked={form.data.shuffle_questions}
                                label={t('form.shuffle_questions')}
                                onCheckedChange={(checked) =>
                                    form.setData('shuffle_questions', checked)
                                }
                            />
                            <BooleanField
                                checked={form.data.shuffle_choices}
                                label={t('form.shuffle_choices')}
                                onCheckedChange={(checked) =>
                                    form.setData('shuffle_choices', checked)
                                }
                            />
                            <BooleanField
                                checked={form.data.randomize_sections}
                                label={t('form.randomize_sections')}
                                onCheckedChange={(checked) =>
                                    form.setData('randomize_sections', checked)
                                }
                            />
                        </div>
                    </FormSection>
                </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button asChild variant="outline">
                    <Link href={quizzesIndex()}>
                        <ArrowLeft className="size-4" />
                        {t('form.back')}
                    </Link>
                </Button>
                <Button type="submit" disabled={form.processing}>
                    <Save className="size-4" />
                    {t('form.submit')}
                </Button>
            </div>
        </form>
    );
}

function FormSection({
    children,
    icon,
    title,
}: {
    children: ReactNode;
    icon?: ReactNode;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background p-4">
            <div className="mb-4 flex items-center gap-2 text-sm font-semibold">
                {icon ? (
                    <span className="flex size-8 items-center justify-center rounded-md bg-muted text-muted-foreground">
                        {icon}
                    </span>
                ) : null}
                <span>{title}</span>
            </div>
            {children}
        </section>
    );
}

function OptionSelect({
    label,
    labelPrefix,
    onChange,
    options,
    value,
}: {
    label: string;
    labelPrefix: string;
    onChange: (value: string) => void;
    options: string[];
    value: string;
}) {
    const { t } = useTranslation();

    return (
        <Field label={label}>
            <Select
                value={value}
                onValueChange={(next) => onChange(next ?? '')}
            >
                <SelectTrigger className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option} value={option}>
                            {t(`${labelPrefix}.${option}`)}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
    );
}

function BooleanField({
    checked,
    label,
    onCheckedChange,
}: {
    checked: boolean;
    label: string;
    onCheckedChange: (checked: boolean) => void;
}) {
    return (
        <label className="flex items-center gap-2">
            <Checkbox
                checked={checked}
                onCheckedChange={(value) => onCheckedChange(value === true)}
            />
            {label}
        </label>
    );
}

function Field({
    children,
    className,
    error,
    label,
}: {
    children: ReactNode;
    className?: string;
    error?: string;
    label: string;
}) {
    return (
        <div className={className}>
            <Label className="mb-2 block text-sm font-medium">{label}</Label>
            {children}
            {error ? (
                <p className="mt-1 text-xs text-destructive">{error}</p>
            ) : null}
        </div>
    );
}
