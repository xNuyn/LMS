import { Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Braces,
    CheckCircle2,
    CircleHelp,
    FileJson,
    Image,
    ListChecks,
    Music2,
    Plus,
    Save,
    Settings,
    SlidersHorizontal,
    Trash2,
    Video,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { ConfirmDialog } from '@/shared/components/confirm-dialog';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Button } from '@/shared/components/ui/button';
import { Checkbox } from '@/shared/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/shared/components/ui/dialog';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import {
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@/shared/components/ui/tabs';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    index as questionIndex,
    store as questionStore,
    update as questionUpdate,
} from '@/routes/lms/question-bank';
import type {
    JsonValue,
    LmsOption,
    QuestionFormDefaults,
    QuestionMediaAssetOption,
    QuestionOptions,
    QuestionSummary,
} from '@/modules/lms/types';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    mode: 'create' | 'edit';
    defaults: QuestionFormDefaults;
    options: QuestionOptions;
    question?: QuestionSummary;
};

const visibilityOptions = ['private', 'company', 'organization', 'public'];
const gradingOptions = ['auto', 'manual', 'mixed'];
const choiceQuestionTypes = [
    'single_choice',
    'multiple_choice',
    'true_false',
    'matching',
    'ordering',
    'listening',
];

type AnswerEditorMode = 'guided' | 'json';
type PendingCriticalChange =
    | { kind: 'grading_method'; value: string }
    | { kind: 'question_type'; value: string };
type JsonSampleKind =
    | 'answer_schema'
    | 'choices'
    | 'correct_answer'
    | 'metadata'
    | 'stimulus';
type Choice = {
    key: string;
    text: string;
};
type MatchPair = {
    left: string;
    right: string;
};
type StimulusMediaType = 'audio' | 'image' | 'video';
type StimulusMediaSource = 'media_asset' | 'url';
type StimulusMediaItem = {
    type: StimulusMediaType;
    source: StimulusMediaSource;
    media_asset_id?: string;
    url?: string;
    title?: string;
    caption?: string;
    alt?: string;
    transcript?: string;
};

export function QuestionForm({ defaults, mode, options, question }: Props) {
    const { t } = useTranslation();
    const form = useForm<QuestionFormDefaults>(defaults);
    const isEdit = mode === 'edit';
    const [answerEditorMode, setAnswerEditorMode] =
        useState<AnswerEditorMode>('guided');
    const [pendingCriticalChange, setPendingCriticalChange] =
        useState<PendingCriticalChange | null>(null);
    const allowNextVisitRef = useRef(false);
    const shouldWarnAboutDataLoss =
        form.isDirty && hasMeaningfulQuestionInput(form.data);
    const shouldWarnAboutDataLossRef = useRef(shouldWarnAboutDataLoss);
    const questionTypeOptions = useMemo(
        () =>
            options.questionTypes.map((type) => ({
                ...type,
                label: t(`form.question_types.${type.value}`, {
                    fallback: type.label,
                }),
            })),
        [options.questionTypes, t],
    );
    const difficultyOptions = useMemo(
        () => ensureSelectedOption(options.difficulties, form.data.difficulty),
        [form.data.difficulty, options.difficulties],
    );
    const choices = useMemo(
        () => choicesFromJson(form.data.choices_json),
        [form.data.choices_json],
    );
    const correctAnswer = useMemo(
        () => recordFromJson(form.data.correct_answer_json),
        [form.data.correct_answer_json],
    );
    const answerSchema = useMemo(
        () => recordFromJson(form.data.answer_schema_json),
        [form.data.answer_schema_json],
    );
    const stimulusMedia = useMemo(
        () => mediaItemsFromStimulus(form.data.stimulus_json),
        [form.data.stimulus_json],
    );

    useEffect(() => {
        shouldWarnAboutDataLossRef.current = shouldWarnAboutDataLoss;
    }, [shouldWarnAboutDataLoss]);

    useEffect(() => {
        const removeBeforeVisitListener = router.on('before', (event) => {
            if (
                event.detail.visit.prefetch ||
                allowNextVisitRef.current ||
                !shouldWarnAboutDataLossRef.current
            ) {
                return;
            }

            return window.confirm(t('form.data_loss.navigation_message'));
        });

        return removeBeforeVisitListener;
    }, [t]);

    useEffect(() => {
        function handleBeforeUnload(event: BeforeUnloadEvent) {
            if (!shouldWarnAboutDataLossRef.current) {
                return;
            }

            event.preventDefault();
            event.returnValue = t('form.data_loss.navigation_message');
        }

        window.addEventListener('beforeunload', handleBeforeUnload);

        return () =>
            window.removeEventListener('beforeunload', handleBeforeUnload);
    }, [t]);

    function handleQuestionTypeChange(questionType: string) {
        form.setData({
            ...form.data,
            ...answerDefaultsForType(questionType),
            question_type: questionType,
        });
    }

    function requestCriticalChange(change: PendingCriticalChange) {
        const currentValue =
            change.kind === 'question_type'
                ? form.data.question_type
                : form.data.grading_method;

        if (change.value === currentValue) {
            return;
        }

        if (!shouldWarnAboutDataLoss) {
            applyCriticalChange(change);

            return;
        }

        setPendingCriticalChange(change);
    }

    function applyCriticalChange(change: PendingCriticalChange) {
        if (change.kind === 'question_type') {
            handleQuestionTypeChange(change.value);

            return;
        }

        form.setData('grading_method', change.value);
    }

    function confirmCriticalChange() {
        if (pendingCriticalChange) {
            applyCriticalChange(pendingCriticalChange);
        }

        setPendingCriticalChange(null);
    }

    useEffect(() => {
        if (!choiceQuestionTypes.includes(form.data.question_type)) {
            return;
        }

        if (choices.length > 0) {
            return;
        }

        const defaultChoices = defaultChoicesForType(form.data.question_type);
        form.setData('choices_json', toJson(defaultChoices));

        if (form.data.question_type === 'multiple_choice') {
            form.setData('correct_answer_json', toJson({ keys: [] }));

            return;
        }

        if (form.data.question_type === 'true_false') {
            form.setData('correct_answer_json', toJson({ value: true }));

            return;
        }

        if (form.data.question_type === 'ordering') {
            form.setData(
                'correct_answer_json',
                toJson({ order: defaultChoices.map((choice) => choice.key) }),
            );

            return;
        }

        form.setData(
            'correct_answer_json',
            toJson({ key: defaultChoices[0]?.key ?? '' }),
        );
    }, [choices.length, form, form.data.question_type]);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        allowNextVisitRef.current = true;

        if (isEdit && question) {
            form.patch(questionUpdate(question.id).url, {
                preserveScroll: true,
                onFinish: () => {
                    allowNextVisitRef.current = false;
                },
            });

            return;
        }

        form.post(questionStore().url, {
            preserveScroll: true,
            onFinish: () => {
                allowNextVisitRef.current = false;
            },
        });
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
            {shouldWarnAboutDataLoss ? (
                <Alert>
                    <AlertTitle>{t('form.data_loss.dirty_title')}</AlertTitle>
                    <AlertDescription>
                        {t('form.data_loss.dirty_description')}
                    </AlertDescription>
                </Alert>
            ) : null}

            <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-5">
                    <FormSection
                        icon={ListChecks}
                        title={t('form.sections.content')}
                    >
                        <div className="grid gap-4 lg:grid-cols-2">
                            <Field
                                label={t('form.question_type')}
                                error={form.errors.question_type}
                            >
                                <QuestionTypeSelect
                                    value={form.data.question_type}
                                    options={questionTypeOptions}
                                    onChange={(value) =>
                                        requestCriticalChange({
                                            kind: 'question_type',
                                            value,
                                        })
                                    }
                                />
                            </Field>
                            <NullableOptionSelect
                                label={t('form.difficulty')}
                                value={form.data.difficulty}
                                options={difficultyOptions}
                                onChange={(value) =>
                                    form.setData('difficulty', value)
                                }
                                error={form.errors.difficulty}
                            />
                            <Field
                                label={t('form.prompt_md')}
                                error={form.errors.prompt_md}
                                className="lg:col-span-2"
                            >
                                <Textarea
                                    value={form.data.prompt_md}
                                    onChange={(event) =>
                                        form.setData(
                                            'prompt_md',
                                            event.target.value,
                                        )
                                    }
                                    className="min-h-44 resize-y leading-6"
                                />
                            </Field>
                            <Field
                                label={t('form.explanation_md')}
                                error={form.errors.explanation_md}
                                className="lg:col-span-2"
                            >
                                <Textarea
                                    value={form.data.explanation_md}
                                    onChange={(event) =>
                                        form.setData(
                                            'explanation_md',
                                            event.target.value,
                                        )
                                    }
                                    className="min-h-28 resize-y leading-6"
                                />
                            </Field>
                        </div>
                    </FormSection>

                    <FormSection icon={Image} title={t('form.sections.media')}>
                        <StimulusMediaEditor
                            mediaAssets={options.mediaAssets}
                            mediaItems={stimulusMedia}
                            onChange={(items) =>
                                form.setData(
                                    'stimulus_json',
                                    stimulusFromMediaItems(
                                        form.data.stimulus_json,
                                        items,
                                    ),
                                )
                            }
                        />
                    </FormSection>

                    <FormSection
                        icon={CheckCircle2}
                        title={t('form.sections.answer')}
                    >
                        <Tabs
                            value={answerEditorMode}
                            onValueChange={(value) =>
                                setAnswerEditorMode(
                                    (value ?? 'guided') as AnswerEditorMode,
                                )
                            }
                        >
                            <TabsList>
                                <TabsTrigger value="guided">
                                    <SlidersHorizontal className="size-4" />
                                    {t('form.answer_modes.guided')}
                                </TabsTrigger>
                                <TabsTrigger value="json">
                                    <Braces className="size-4" />
                                    {t('form.answer_modes.json')}
                                </TabsTrigger>
                            </TabsList>
                            <TabsContent value="guided" className="mt-3">
                                <GuidedAnswerEditor
                                    answerSchema={answerSchema}
                                    choices={choices}
                                    correctAnswer={correctAnswer}
                                    questionType={form.data.question_type}
                                    onAnswerSchemaChange={(value) =>
                                        form.setData(
                                            'answer_schema_json',
                                            toJson(value),
                                        )
                                    }
                                    onChoicesChange={(value) =>
                                        form.setData(
                                            'choices_json',
                                            toJson(value),
                                        )
                                    }
                                    onCorrectAnswerChange={(value) =>
                                        form.setData(
                                            'correct_answer_json',
                                            toJson(value),
                                        )
                                    }
                                />
                            </TabsContent>
                            <TabsContent value="json" className="mt-3">
                                <div className="grid gap-4 lg:grid-cols-2">
                                    <JsonField
                                        label={t('form.choices_json')}
                                        help={t('form.json_help.choices')}
                                        sample={jsonSampleFor('choices')}
                                        value={form.data.choices_json}
                                        onChange={(value) =>
                                            form.setData('choices_json', value)
                                        }
                                        error={form.errors.choices_json}
                                    />
                                    <JsonField
                                        label={t('form.correct_answer_json')}
                                        help={t(
                                            'form.json_help.correct_answer',
                                        )}
                                        sample={jsonSampleFor('correct_answer')}
                                        value={form.data.correct_answer_json}
                                        onChange={(value) =>
                                            form.setData(
                                                'correct_answer_json',
                                                value,
                                            )
                                        }
                                        error={form.errors.correct_answer_json}
                                    />
                                    <JsonField
                                        label={t('form.answer_schema_json')}
                                        help={t('form.json_help.answer_schema')}
                                        sample={jsonSampleFor('answer_schema')}
                                        value={form.data.answer_schema_json}
                                        onChange={(value) =>
                                            form.setData(
                                                'answer_schema_json',
                                                value,
                                            )
                                        }
                                        error={form.errors.answer_schema_json}
                                    />
                                    <JsonField
                                        label={t('form.stimulus_json')}
                                        help={t('form.json_help.stimulus')}
                                        sample={jsonSampleFor('stimulus')}
                                        value={form.data.stimulus_json}
                                        onChange={(value) =>
                                            form.setData('stimulus_json', value)
                                        }
                                        error={form.errors.stimulus_json}
                                    />
                                    <JsonField
                                        label={t('form.metadata_json')}
                                        help={t('form.json_help.metadata')}
                                        sample={jsonSampleFor('metadata')}
                                        value={form.data.metadata_json}
                                        onChange={(value) =>
                                            form.setData('metadata_json', value)
                                        }
                                        error={form.errors.metadata_json}
                                        className="lg:col-span-2"
                                    />
                                </div>
                            </TabsContent>
                        </Tabs>
                    </FormSection>
                </div>

                <aside className="space-y-5 xl:sticky xl:top-24 xl:h-fit">
                    <FormSection
                        icon={FileJson}
                        title={t('form.sections.taxonomy')}
                    >
                        <div className="grid gap-4">
                            <NullableOptionSelect
                                label={t('form.subject')}
                                value={form.data.subject_id}
                                options={options.subjects}
                                onChange={(value) =>
                                    form.setData('subject_id', value)
                                }
                            />
                            <NullableOptionSelect
                                label={t('form.level')}
                                value={form.data.level_id}
                                options={options.levels}
                                onChange={(value) =>
                                    form.setData('level_id', value)
                                }
                            />
                            <NullableOptionSelect
                                label={t('form.topic')}
                                value={form.data.topic_id}
                                options={options.topics}
                                onChange={(value) =>
                                    form.setData('topic_id', value)
                                }
                            />
                        </div>
                    </FormSection>

                    <FormSection
                        icon={Settings}
                        title={t('form.sections.settings')}
                    >
                        <div className="grid gap-4">
                            <Field
                                label={t('form.points')}
                                error={form.errors.points}
                            >
                                <Input
                                    type="number"
                                    min="0"
                                    value={form.data.points}
                                    onChange={(event) =>
                                        form.setData(
                                            'points',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <OptionSelect
                                label={t('form.grading_method')}
                                value={form.data.grading_method}
                                options={gradingOptions}
                                labelPrefix="form.grading_options"
                                onChange={(value) =>
                                    requestCriticalChange({
                                        kind: 'grading_method',
                                        value,
                                    })
                                }
                            />
                            <OptionSelect
                                label={t('form.visibility')}
                                value={form.data.visibility}
                                options={visibilityOptions}
                                labelPrefix="form.visibility_options"
                                onChange={(value) =>
                                    form.setData('visibility', value)
                                }
                            />
                        </div>
                    </FormSection>
                </aside>
            </div>

            <div className="sticky bottom-0 z-10 flex flex-wrap items-center justify-between gap-3 border-t bg-background/95 py-3 backdrop-blur">
                <Button asChild variant="outline">
                    <Link href={questionIndex()}>
                        <ArrowLeft className="size-4" />
                        {t('form.back')}
                    </Link>
                </Button>
                <Button type="submit" disabled={form.processing}>
                    <Save className="size-4" />
                    {t('form.submit')}
                </Button>
            </div>
            <ConfirmDialog
                open={pendingCriticalChange !== null}
                title={t('form.data_loss.critical_title')}
                description={t(
                    pendingCriticalChange?.kind === 'question_type'
                        ? 'form.data_loss.question_type_description'
                        : 'form.data_loss.grading_method_description',
                )}
                confirmLabel={t('form.data_loss.confirm')}
                cancelLabel={t('form.data_loss.cancel')}
                destructive
                onConfirm={confirmCriticalChange}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingCriticalChange(null);
                    }
                }}
            />
        </form>
    );
}

function QuestionTypeSelect({
    onChange,
    options,
    value,
}: {
    onChange: (value: string) => void;
    options: LmsOption[];
    value: string;
}) {
    return (
        <Select
            value={value}
            onValueChange={(next) => onChange(next ?? 'single_choice')}
        >
            <SelectTrigger className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((type) => (
                    <SelectItem key={type.value} value={type.value}>
                        {type.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

function FormSection({
    children,
    icon: Icon,
    title,
}: {
    children: ReactNode;
    icon: typeof ListChecks;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background p-4">
            <div className="mb-4 flex items-center gap-2">
                <div className="flex size-8 items-center justify-center rounded-md bg-muted text-muted-foreground">
                    <Icon className="size-4" />
                </div>
                <h2 className="text-sm font-semibold tracking-normal">
                    {title}
                </h2>
            </div>
            {children}
        </section>
    );
}

function GuidedAnswerEditor({
    answerSchema,
    choices,
    correctAnswer,
    onAnswerSchemaChange,
    onChoicesChange,
    onCorrectAnswerChange,
    questionType,
}: {
    answerSchema: Record<string, unknown>;
    choices: Choice[];
    correctAnswer: Record<string, unknown>;
    onAnswerSchemaChange: (value: Record<string, unknown> | null) => void;
    onChoicesChange: (value: Choice[] | null) => void;
    onCorrectAnswerChange: (value: Record<string, unknown> | null) => void;
    questionType: string;
}) {
    const { t } = useTranslation();

    if (choiceQuestionTypes.includes(questionType)) {
        return (
            <div className="grid gap-4">
                <ChoiceListEditor
                    choices={choices}
                    onChange={onChoicesChange}
                    questionType={questionType}
                />
                <ChoiceCorrectAnswerEditor
                    choices={choices}
                    correctAnswer={correctAnswer}
                    onChange={onCorrectAnswerChange}
                    questionType={questionType}
                />
            </div>
        );
    }

    if (questionType === 'short_answer' || questionType === 'fill_blank') {
        return (
            <div className="grid gap-4 lg:grid-cols-2">
                <AcceptedAnswersEditor
                    correctAnswer={correctAnswer}
                    onChange={onCorrectAnswerChange}
                />
                <CaseSensitiveEditor
                    answerSchema={answerSchema}
                    onChange={onAnswerSchemaChange}
                />
            </div>
        );
    }

    if (questionType === 'numeric') {
        return (
            <div className="grid gap-4 lg:grid-cols-2">
                <Field label={t('form.guided.expected_value')}>
                    <Input
                        type="number"
                        value={stringValue(correctAnswer.value)}
                        onChange={(event) =>
                            onCorrectAnswerChange({
                                ...correctAnswer,
                                value: numericOrString(event.target.value),
                            })
                        }
                    />
                </Field>
                <Field label={t('form.guided.tolerance')}>
                    <Input
                        type="number"
                        min="0"
                        value={stringValue(correctAnswer.tolerance)}
                        onChange={(event) =>
                            onCorrectAnswerChange({
                                ...correctAnswer,
                                tolerance: numericOrString(event.target.value),
                            })
                        }
                    />
                </Field>
            </div>
        );
    }

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            <Field label={t('form.guided.rubric')}>
                <Textarea
                    value={stringArrayValue(answerSchema.rubric).join('\n')}
                    onChange={(event) =>
                        onAnswerSchemaChange({
                            ...answerSchema,
                            rubric: linesFromText(event.target.value),
                        })
                    }
                    className="min-h-28"
                />
            </Field>
            <div className="grid gap-4">
                <Field label={t('form.guided.max_seconds')}>
                    <Input
                        type="number"
                        min="0"
                        value={stringValue(answerSchema.max_seconds)}
                        onChange={(event) =>
                            onAnswerSchemaChange({
                                ...answerSchema,
                                max_seconds: numericOrString(
                                    event.target.value,
                                ),
                            })
                        }
                    />
                </Field>
                <Field label={t('form.guided.max_files')}>
                    <Input
                        type="number"
                        min="0"
                        value={stringValue(answerSchema.max_files)}
                        onChange={(event) =>
                            onAnswerSchemaChange({
                                ...answerSchema,
                                max_files: numericOrString(event.target.value),
                            })
                        }
                    />
                </Field>
                <Field label={t('form.guided.accepted_mime_types')}>
                    <Input
                        value={stringArrayValue(
                            answerSchema.accepted_mime_types,
                        ).join(', ')}
                        onChange={(event) =>
                            onAnswerSchemaChange({
                                ...answerSchema,
                                accepted_mime_types: csvFromText(
                                    event.target.value,
                                ),
                            })
                        }
                    />
                </Field>
            </div>
        </div>
    );
}

function ChoiceListEditor({
    choices,
    onChange,
    questionType,
}: {
    choices: Choice[];
    onChange: (value: Choice[]) => void;
    questionType: string;
}) {
    const { t } = useTranslation();
    const canRemove = questionType !== 'true_false';

    function updateChoice(index: number, key: keyof Choice, value: string) {
        onChange(
            choices.map((choice, choiceIndex) =>
                choiceIndex === index ? { ...choice, [key]: value } : choice,
            ),
        );
    }

    function removeChoice(index: number) {
        onChange(choices.filter((_, choiceIndex) => choiceIndex !== index));
    }

    function addChoice() {
        onChange([
            ...choices,
            {
                key: nextChoiceKey(choices),
                text: '',
            },
        ]);
    }

    return (
        <div className="grid gap-3">
            <div className="grid grid-cols-[5rem_minmax(0,1fr)_2.25rem] gap-2 px-1 text-xs font-medium text-muted-foreground">
                <span>{t('form.guided.choice_key')}</span>
                <span>{t('form.guided.choice_text')}</span>
                <span />
            </div>
            {choices.map((choice, index) => (
                <div
                    key={`${choice.key}-${index}`}
                    className="grid grid-cols-[5rem_minmax(0,1fr)_2.25rem] gap-2"
                >
                    <Input
                        value={choice.key}
                        onChange={(event) =>
                            updateChoice(index, 'key', event.target.value)
                        }
                        aria-label={t('form.guided.choice_key')}
                    />
                    <Input
                        value={choice.text}
                        onChange={(event) =>
                            updateChoice(index, 'text', event.target.value)
                        }
                        aria-label={t('form.guided.choice_text')}
                    />
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        disabled={!canRemove || choices.length <= 1}
                        onClick={() => removeChoice(index)}
                    >
                        <Trash2 className="size-4" />
                        <span className="sr-only">
                            {t('form.guided.remove_choice')}
                        </span>
                    </Button>
                </div>
            ))}
            {canRemove ? (
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={addChoice}
                    >
                        <Plus className="size-4" />
                        {t('form.guided.add_choice')}
                    </Button>
                </div>
            ) : null}
        </div>
    );
}

function ChoiceCorrectAnswerEditor({
    choices,
    correctAnswer,
    onChange,
    questionType,
}: {
    choices: Choice[];
    correctAnswer: Record<string, unknown>;
    onChange: (value: Record<string, unknown>) => void;
    questionType: string;
}) {
    const { t } = useTranslation();

    if (questionType === 'multiple_choice') {
        const selectedKeys = new Set(stringArrayValue(correctAnswer.keys));

        return (
            <Field label={t('form.guided.correct_keys')}>
                <div className="grid gap-2 rounded-md border bg-muted/20 p-3 sm:grid-cols-2">
                    {choices.map((choice) => (
                        <label
                            key={choice.key}
                            className="flex items-center gap-2 text-sm"
                        >
                            <Checkbox
                                checked={selectedKeys.has(choice.key)}
                                onCheckedChange={(checked) => {
                                    const nextKeys = checked
                                        ? [...selectedKeys, choice.key]
                                        : [...selectedKeys].filter(
                                              (key) => key !== choice.key,
                                          );

                                    onChange({
                                        ...correctAnswer,
                                        keys: nextKeys,
                                    });
                                }}
                            />
                            <span className="truncate">
                                {choice.key}
                                {choice.text ? ` - ${choice.text}` : ''}
                            </span>
                        </label>
                    ))}
                </div>
            </Field>
        );
    }

    if (questionType === 'true_false') {
        return (
            <Field label={t('form.guided.correct_value')}>
                <Select
                    value={correctAnswer.value === false ? 'false' : 'true'}
                    onValueChange={(value) =>
                        onChange({ ...correctAnswer, value: value === 'true' })
                    }
                >
                    <SelectTrigger className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="true">
                            {t('form.guided.true')}
                        </SelectItem>
                        <SelectItem value="false">
                            {t('form.guided.false')}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </Field>
        );
    }

    if (questionType === 'ordering') {
        return (
            <Field label={t('form.guided.correct_order')}>
                <Input
                    value={stringArrayValue(correctAnswer.order).join(', ')}
                    onChange={(event) =>
                        onChange({
                            ...correctAnswer,
                            order: csvFromText(event.target.value),
                        })
                    }
                />
            </Field>
        );
    }

    if (questionType === 'matching') {
        return (
            <MatchingPairsEditor
                pairs={pairsFromJson(correctAnswer.pairs)}
                onChange={(pairs) => onChange({ ...correctAnswer, pairs })}
            />
        );
    }

    return (
        <Field label={t('form.guided.correct_key')}>
            <Select
                value={stringValue(correctAnswer.key) || 'none'}
                onValueChange={(value) =>
                    onChange({
                        ...correctAnswer,
                        key: value === 'none' ? '' : (value ?? ''),
                    })
                }
            >
                <SelectTrigger className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">{t('form.none')}</SelectItem>
                    {choices.map((choice) => (
                        <SelectItem key={choice.key} value={choice.key}>
                            {choice.key}
                            {choice.text ? ` - ${choice.text}` : ''}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
    );
}

function AcceptedAnswersEditor({
    correctAnswer,
    onChange,
}: {
    correctAnswer: Record<string, unknown>;
    onChange: (value: Record<string, unknown>) => void;
}) {
    const { t } = useTranslation();
    const acceptedAnswers = stringArrayValue(correctAnswer.accepted);
    const editableAnswers = acceptedAnswers.length > 0 ? acceptedAnswers : [''];

    function updateAnswer(index: number, value: string) {
        onChange({
            ...correctAnswer,
            accepted: editableAnswers.map((answer, answerIndex) =>
                answerIndex === index ? value : answer,
            ),
        });
    }

    function removeAnswer(index: number) {
        onChange({
            ...correctAnswer,
            accepted: acceptedAnswers.filter(
                (_, answerIndex) => answerIndex !== index,
            ),
        });
    }

    return (
        <Field label={t('form.guided.accepted_answers')}>
            <div className="grid gap-2">
                {editableAnswers.map((answer, index) => (
                    <div key={index} className="flex gap-2">
                        <Input
                            value={answer}
                            onChange={(event) =>
                                updateAnswer(index, event.target.value)
                            }
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            disabled={editableAnswers.length <= 1}
                            onClick={() => removeAnswer(index)}
                        >
                            <Trash2 className="size-4" />
                            <span className="sr-only">
                                {t('form.guided.remove_answer')}
                            </span>
                        </Button>
                    </div>
                ))}
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            onChange({
                                ...correctAnswer,
                                accepted: [...editableAnswers, ''],
                            })
                        }
                    >
                        <Plus className="size-4" />
                        {t('form.guided.add_answer')}
                    </Button>
                </div>
            </div>
        </Field>
    );
}

function CaseSensitiveEditor({
    answerSchema,
    onChange,
}: {
    answerSchema: Record<string, unknown>;
    onChange: (value: Record<string, unknown>) => void;
}) {
    const { t } = useTranslation();

    return (
        <Field label={t('form.guided.answer_rules')}>
            <label className="flex items-center gap-2 rounded-md border bg-muted/20 p-3 text-sm">
                <Checkbox
                    checked={answerSchema.case_sensitive === true}
                    onCheckedChange={(checked) =>
                        onChange({
                            ...answerSchema,
                            case_sensitive: checked === true,
                        })
                    }
                />
                <span>{t('form.guided.case_sensitive')}</span>
            </label>
        </Field>
    );
}

function MatchingPairsEditor({
    onChange,
    pairs,
}: {
    onChange: (value: MatchPair[]) => void;
    pairs: MatchPair[];
}) {
    const { t } = useTranslation();
    const editablePairs = pairs.length > 0 ? pairs : [{ left: '', right: '' }];

    function updatePair(index: number, key: keyof MatchPair, value: string) {
        onChange(
            editablePairs.map((pair, pairIndex) =>
                pairIndex === index ? { ...pair, [key]: value } : pair,
            ),
        );
    }

    return (
        <Field label={t('form.guided.correct_pairs')}>
            <div className="grid gap-2">
                {editablePairs.map((pair, index) => (
                    <div
                        key={index}
                        className="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_2.25rem] gap-2"
                    >
                        <Input
                            value={pair.left}
                            onChange={(event) =>
                                updatePair(index, 'left', event.target.value)
                            }
                            aria-label={t('form.guided.pair_left')}
                        />
                        <Input
                            value={pair.right}
                            onChange={(event) =>
                                updatePair(index, 'right', event.target.value)
                            }
                            aria-label={t('form.guided.pair_right')}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            disabled={editablePairs.length <= 1}
                            onClick={() =>
                                onChange(
                                    editablePairs.filter(
                                        (_, pairIndex) => pairIndex !== index,
                                    ),
                                )
                            }
                        >
                            <Trash2 className="size-4" />
                            <span className="sr-only">
                                {t('form.guided.remove_pair')}
                            </span>
                        </Button>
                    </div>
                ))}
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            onChange([
                                ...editablePairs,
                                { left: '', right: '' },
                            ])
                        }
                    >
                        <Plus className="size-4" />
                        {t('form.guided.add_pair')}
                    </Button>
                </div>
            </div>
        </Field>
    );
}

function StimulusMediaEditor({
    mediaAssets,
    mediaItems,
    onChange,
}: {
    mediaAssets: QuestionMediaAssetOption[];
    mediaItems: StimulusMediaItem[];
    onChange: (items: StimulusMediaItem[]) => void;
}) {
    const { t } = useTranslation();

    function addMedia(type: StimulusMediaType) {
        onChange([
            ...mediaItems,
            {
                type,
                source: 'media_asset',
            },
        ]);
    }

    function updateMedia(index: number, value: StimulusMediaItem) {
        onChange(
            mediaItems.map((item, itemIndex) =>
                itemIndex === index ? value : item,
            ),
        );
    }

    function removeMedia(index: number) {
        onChange(mediaItems.filter((_, itemIndex) => itemIndex !== index));
    }

    return (
        <div className="grid gap-4">
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => addMedia('image')}
                >
                    <Image className="size-4" />
                    {t('form.media.add_image')}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => addMedia('audio')}
                >
                    <Music2 className="size-4" />
                    {t('form.media.add_audio')}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => addMedia('video')}
                >
                    <Video className="size-4" />
                    {t('form.media.add_video')}
                </Button>
            </div>
            {mediaItems.length === 0 ? (
                <div className="rounded-md border border-dashed bg-muted/20 p-4 text-sm text-muted-foreground">
                    {t('form.media.empty')}
                </div>
            ) : (
                <div className="grid gap-3">
                    {mediaItems.map((item, index) => (
                        <StimulusMediaCard
                            key={index}
                            item={item}
                            mediaAssets={mediaAssets}
                            onChange={(value) => updateMedia(index, value)}
                            onRemove={() => removeMedia(index)}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}

function StimulusMediaCard({
    item,
    mediaAssets,
    onChange,
    onRemove,
}: {
    item: StimulusMediaItem;
    mediaAssets: QuestionMediaAssetOption[];
    onChange: (item: StimulusMediaItem) => void;
    onRemove: () => void;
}) {
    const { t } = useTranslation();
    const compatibleAssets = mediaAssets.filter(
        (asset) => asset.assetType === item.type,
    );
    const selectedAsset = mediaAssets.find(
        (asset) => asset.id === item.media_asset_id,
    );
    const previewUrl =
        item.source === 'media_asset' ? selectedAsset?.previewUrl : item.url;

    return (
        <div className="grid gap-3 rounded-lg border bg-muted/10 p-3">
            <div className="flex items-start justify-between gap-3">
                <div className="flex items-center gap-2 text-sm font-medium">
                    {mediaTypeIcon(item.type)}
                    {t(`form.media.types.${item.type}`)}
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="icon-sm"
                    onClick={onRemove}
                >
                    <Trash2 className="size-4" />
                    <span className="sr-only">{t('form.media.remove')}</span>
                </Button>
            </div>
            <div className="grid gap-3 lg:grid-cols-3">
                <Field label={t('form.media.type')}>
                    <Select
                        value={item.type}
                        onValueChange={(type) =>
                            onChange({
                                ...item,
                                media_asset_id: '',
                                type: (type ?? 'image') as StimulusMediaType,
                            })
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {(['image', 'audio', 'video'] as const).map(
                                (type) => (
                                    <SelectItem key={type} value={type}>
                                        {t(`form.media.types.${type}`)}
                                    </SelectItem>
                                ),
                            )}
                        </SelectContent>
                    </Select>
                </Field>
                <Field label={t('form.media.source')}>
                    <Select
                        value={item.source}
                        onValueChange={(source) =>
                            onChange({
                                ...item,
                                source: (source ??
                                    'media_asset') as StimulusMediaSource,
                            })
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="media_asset">
                                {t('form.media.sources.media_asset')}
                            </SelectItem>
                            <SelectItem value="url">
                                {t('form.media.sources.url')}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </Field>
                {item.source === 'media_asset' ? (
                    <Field label={t('form.media.asset')}>
                        <Select
                            value={item.media_asset_id || 'none'}
                            onValueChange={(assetId) =>
                                onChange({
                                    ...item,
                                    media_asset_id:
                                        assetId === 'none'
                                            ? ''
                                            : (assetId ?? ''),
                                })
                            }
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    {t('form.none')}
                                </SelectItem>
                                {compatibleAssets.map((asset) => (
                                    <SelectItem key={asset.id} value={asset.id}>
                                        {asset.title ?? asset.originalName}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Field>
                ) : (
                    <Field label={t('form.media.url')}>
                        <Input
                            value={item.url ?? ''}
                            onChange={(event) =>
                                onChange({ ...item, url: event.target.value })
                            }
                            placeholder="https://..."
                        />
                    </Field>
                )}
            </div>
            <div className="grid gap-3 lg:grid-cols-2">
                <Field label={t('form.media.title')}>
                    <Input
                        value={item.title ?? ''}
                        onChange={(event) =>
                            onChange({ ...item, title: event.target.value })
                        }
                    />
                </Field>
                <Field label={t('form.media.caption')}>
                    <Input
                        value={item.caption ?? ''}
                        onChange={(event) =>
                            onChange({ ...item, caption: event.target.value })
                        }
                    />
                </Field>
                <Field label={t('form.media.alt')}>
                    <Input
                        value={item.alt ?? ''}
                        onChange={(event) =>
                            onChange({ ...item, alt: event.target.value })
                        }
                    />
                </Field>
                <Field label={t('form.media.transcript')}>
                    <Input
                        value={item.transcript ?? ''}
                        onChange={(event) =>
                            onChange({
                                ...item,
                                transcript: event.target.value,
                            })
                        }
                    />
                </Field>
            </div>
            {previewUrl ? (
                <MediaPreview
                    alt={item.alt || item.title || item.caption}
                    type={item.type}
                    url={previewUrl}
                />
            ) : null}
        </div>
    );
}

function mediaTypeIcon(type: StimulusMediaType) {
    if (type === 'audio') {
        return <Music2 className="size-4" />;
    }

    if (type === 'video') {
        return <Video className="size-4" />;
    }

    return <Image className="size-4" />;
}

function MediaPreview({
    alt,
    type,
    url,
}: {
    alt?: string;
    type: StimulusMediaType;
    url: string;
}) {
    if (type === 'image') {
        return (
            <img
                src={url}
                alt={alt ?? ''}
                className="max-h-56 w-full rounded-md border object-contain"
            />
        );
    }

    if (type === 'audio') {
        return <audio src={url} controls className="w-full" />;
    }

    return <video src={url} controls className="max-h-72 w-full rounded-md" />;
}

function NullableOptionSelect({
    error,
    label,
    onChange,
    options,
    value,
}: {
    error?: string;
    label: string;
    onChange: (value: string) => void;
    options: Array<{ value: string; label: string }>;
    value: string;
}) {
    const { t } = useTranslation();

    return (
        <Field label={label} error={error}>
            <Select
                value={value || 'none'}
                onValueChange={(next) =>
                    onChange(next === 'none' ? '' : (next ?? ''))
                }
            >
                <SelectTrigger className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">{t('form.none')}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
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

function JsonField({
    className,
    error,
    help,
    label,
    onChange,
    sample,
    value,
}: {
    className?: string;
    error?: string;
    help?: string;
    label: string;
    onChange: (value: JsonValue) => void;
    sample?: unknown;
    value: JsonValue;
}) {
    const { t } = useTranslation();
    const formattedValue = useMemo(() => formatJson(value), [value]);
    const [draft, setDraft] = useState(formattedValue);
    const [jsonError, setJsonError] = useState<string | null>(null);
    const [isFocused, setIsFocused] = useState(false);
    const textareaValue = isFocused || jsonError ? draft : formattedValue;

    return (
        <Field
            label={label}
            help={help}
            labelAction={
                sample !== undefined ? (
                    <JsonSampleDialog
                        description={help}
                        label={label}
                        sample={sample}
                    />
                ) : undefined
            }
            error={jsonError ?? error}
            className={className}
        >
            <Textarea
                value={textareaValue}
                onBlur={() => {
                    setIsFocused(false);

                    try {
                        setDraft(formatJson(JSON.parse(draft) as JsonValue));
                    } catch {
                        setJsonError(t('form.invalid_json'));
                    }
                }}
                onChange={(event) => {
                    const nextValue = event.target.value;
                    setDraft(nextValue);

                    try {
                        onChange(JSON.parse(nextValue) as JsonValue);
                        setJsonError(null);
                    } catch {
                        setJsonError(t('form.invalid_json'));
                    }
                }}
                onFocus={() => {
                    setDraft(formattedValue);
                    setJsonError(null);
                    setIsFocused(true);
                }}
                className="min-h-36 font-mono text-xs leading-5"
            />
        </Field>
    );
}

function JsonSampleDialog({
    description,
    label,
    sample,
}: {
    description?: string;
    label: string;
    sample: unknown;
}) {
    const { t } = useTranslation();

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-xs"
                    className="text-muted-foreground hover:text-foreground"
                    aria-label={t('form.json_sample.open', {
                        field: label,
                    })}
                >
                    <CircleHelp className="size-3.5" />
                </Button>
            </DialogTrigger>
            <DialogContent className="max-w-2xl gap-4">
                <DialogHeader>
                    <DialogTitle>
                        {t('form.json_sample.title', { field: label })}
                    </DialogTitle>
                    {description ? (
                        <DialogDescription>{description}</DialogDescription>
                    ) : null}
                </DialogHeader>
                <div className="grid gap-2">
                    <p className="text-xs font-medium text-muted-foreground">
                        {t('form.json_sample.example')}
                    </p>
                    <p className="text-xs leading-5 text-muted-foreground">
                        {t('form.json_sample.reference_note')}
                    </p>
                    <pre className="max-h-[55vh] overflow-auto rounded-md border bg-muted/40 p-3 font-mono text-xs leading-5 whitespace-pre-wrap text-foreground">
                        {formatJson(sample)}
                    </pre>
                </div>
            </DialogContent>
        </Dialog>
    );
}

function Field({
    children,
    className,
    error,
    help,
    label,
    labelAction,
}: {
    children: ReactNode;
    className?: string;
    error?: string;
    help?: string;
    label: string;
    labelAction?: ReactNode;
}) {
    return (
        <div className={className}>
            <div className="mb-2 flex items-center gap-1.5">
                <Label className="block text-sm font-medium">{label}</Label>
                {labelAction}
            </div>
            {help ? (
                <p className="-mt-1 mb-2 text-xs leading-5 text-muted-foreground">
                    {help}
                </p>
            ) : null}
            {children}
            {error ? (
                <p className="mt-1 text-xs text-destructive">{error}</p>
            ) : null}
        </div>
    );
}

function hasMeaningfulQuestionInput(data: QuestionFormDefaults): boolean {
    return (
        data.prompt_md.trim() !== '' ||
        data.explanation_md.trim() !== '' ||
        hasMeaningfulChoiceText(data.choices_json) ||
        hasMeaningfulCorrectAnswer(data.correct_answer_json) ||
        hasMeaningfulJsonValue(data.answer_schema_json) ||
        hasMeaningfulJsonValue(data.stimulus_json) ||
        hasMeaningfulJsonValue(data.metadata_json)
    );
}

function hasMeaningfulChoiceText(value: JsonValue): boolean {
    return choicesFromJson(value).some((choice) => choice.text.trim() !== '');
}

function hasMeaningfulCorrectAnswer(value: JsonValue): boolean {
    const record = recordFromJson(value);

    if (stringArrayValue(record.accepted).length > 0) {
        return true;
    }

    if (stringArrayValue(record.keys).length > 0) {
        return true;
    }

    if (pairsFromJson(record.pairs).some((pair) => pair.left || pair.right)) {
        return true;
    }

    if (
        record.value !== null &&
        record.value !== undefined &&
        typeof record.value !== 'boolean'
    ) {
        return stringValue(record.value).trim() !== '';
    }

    return false;
}

function hasMeaningfulJsonValue(value: JsonValue): boolean {
    if (value === null || value === undefined) {
        return false;
    }

    if (typeof value === 'string') {
        return value.trim() !== '';
    }

    if (typeof value === 'number') {
        return true;
    }

    if (typeof value === 'boolean') {
        return value;
    }

    if (Array.isArray(value)) {
        return value.some((item) => hasMeaningfulJsonValue(toJson(item)));
    }

    return Object.values(value).some((item) =>
        hasMeaningfulJsonValue(toJson(item)),
    );
}

function choicesFromJson(value: JsonValue): Choice[] {
    if (!Array.isArray(value)) {
        return [];
    }

    return value.map((item, index) => {
        if (!isRecord(item)) {
            return { key: nextAlphaKey(index), text: '' };
        }

        return {
            key: stringValue(item.key) || nextAlphaKey(index),
            text: stringValue(item.text),
        };
    });
}

function recordFromJson(value: JsonValue): Record<string, unknown> {
    return isRecord(value) ? value : {};
}

function pairsFromJson(value: unknown): MatchPair[] {
    if (!Array.isArray(value)) {
        return [];
    }

    return value.map((item) => {
        if (!isRecord(item)) {
            return { left: '', right: '' };
        }

        return {
            left: stringValue(item.left ?? item[0]),
            right: stringValue(item.right ?? item[1]),
        };
    });
}

function mediaItemsFromStimulus(value: JsonValue): StimulusMediaItem[] {
    const stimulus = recordFromJson(value);
    const media = Array.isArray(stimulus.media) ? stimulus.media : [];

    if (media.length > 0) {
        return media.filter(isRecord).map(
            (item): StimulusMediaItem => ({
                type: mediaTypeValue(item.type ?? item.media_type),
                source: item.source === 'url' ? 'url' : 'media_asset',
                media_asset_id: stringValue(item.media_asset_id),
                url: stringValue(item.url ?? item.path),
                title: stringValue(item.title),
                caption: stringValue(item.caption),
                alt: stringValue(item.alt),
                transcript: stringValue(item.transcript),
            }),
        );
    }

    if (stimulus.media_type || stimulus.path || stimulus.url) {
        return [
            {
                type: mediaTypeValue(stimulus.media_type),
                source: 'url',
                url: stringValue(stimulus.url ?? stimulus.path),
                title: stringValue(stimulus.title),
                caption: stringValue(stimulus.caption),
                alt: stringValue(stimulus.alt),
                transcript: stringValue(stimulus.transcript),
            },
        ];
    }

    return [];
}

function stimulusFromMediaItems(
    currentValue: JsonValue,
    items: StimulusMediaItem[],
): JsonValue {
    const current = recordFromJson(currentValue);
    const next = { ...current };

    delete next.media_type;
    delete next.path;
    delete next.url;
    delete next.title;
    delete next.caption;
    delete next.alt;
    delete next.transcript;

    const media = items
        .map((item) =>
            compactRecord({
                type: item.type,
                source: item.source,
                media_asset_id:
                    item.source === 'media_asset' ? item.media_asset_id : '',
                url: item.source === 'url' ? item.url : '',
                title: item.title,
                caption: item.caption,
                alt: item.alt,
                transcript: item.transcript,
            }),
        )
        .filter((item) => Object.keys(item).length >= 2);

    if (media.length > 0) {
        next.media = media;
    } else {
        delete next.media;
    }

    return Object.keys(next).length > 0 ? toJson(next) : null;
}

function mediaTypeValue(value: unknown): StimulusMediaType {
    if (value === 'audio' || value === 'video') {
        return value;
    }

    return 'image';
}

function compactRecord(
    value: Record<
        string,
        string | StimulusMediaSource | StimulusMediaType | undefined
    >,
): Record<string, string> {
    return Object.fromEntries(
        Object.entries(value).filter(
            (entry): entry is [string, string] =>
                entry[1] !== undefined && entry[1] !== '',
        ),
    );
}

function defaultChoicesForType(questionType: string): Choice[] {
    if (questionType === 'true_false') {
        return [
            { key: 'true', text: 'True' },
            { key: 'false', text: 'False' },
        ];
    }

    if (questionType === 'ordering') {
        return [
            { key: 'a', text: '' },
            { key: 'b', text: '' },
            { key: 'c', text: '' },
        ];
    }

    return [
        { key: 'a', text: '' },
        { key: 'b', text: '' },
        { key: 'c', text: '' },
        { key: 'd', text: '' },
    ];
}

function answerDefaultsForType(
    questionType: string,
): Pick<
    QuestionFormDefaults,
    'answer_schema_json' | 'choices_json' | 'correct_answer_json'
> {
    if (choiceQuestionTypes.includes(questionType)) {
        const choices = defaultChoicesForType(questionType);

        if (questionType === 'multiple_choice') {
            return {
                answer_schema_json: null,
                choices_json: choices,
                correct_answer_json: toJson({ keys: [] }),
            };
        }

        if (questionType === 'true_false') {
            return {
                answer_schema_json: null,
                choices_json: choices,
                correct_answer_json: { value: true },
            };
        }

        if (questionType === 'ordering') {
            return {
                answer_schema_json: null,
                choices_json: choices,
                correct_answer_json: toJson({
                    order: choices.map((choice) => choice.key),
                }),
            };
        }

        if (questionType === 'matching') {
            return {
                answer_schema_json: null,
                choices_json: choices,
                correct_answer_json: toJson({ pairs: [] }),
            };
        }

        return {
            answer_schema_json: null,
            choices_json: choices,
            correct_answer_json: { key: choices[0]?.key ?? '' },
        };
    }

    if (questionType === 'short_answer' || questionType === 'fill_blank') {
        return {
            answer_schema_json: { case_sensitive: false },
            choices_json: null,
            correct_answer_json: toJson({ accepted: [] }),
        };
    }

    if (questionType === 'numeric') {
        return {
            answer_schema_json: null,
            choices_json: null,
            correct_answer_json: { tolerance: 0, value: '' },
        };
    }

    return {
        answer_schema_json: null,
        choices_json: null,
        correct_answer_json: null,
    };
}

function jsonSampleFor(kind: JsonSampleKind): unknown {
    if (kind === 'choices') {
        return {
            single_choice: [
                { key: 'a', text: 'おはようございます' },
                { key: 'b', text: 'こんばんは' },
                { key: 'c', text: 'ありがとうございます' },
            ],
            true_false: [
                { key: 'true', text: 'True' },
                { key: 'false', text: 'False' },
            ],
            matching: [
                { key: 'ohayou', text: 'おはよう' },
                { key: 'morning', text: 'morning' },
            ],
            no_choices_needed: ['short_answer', 'fill_blank', 'numeric'],
        };
    }

    if (kind === 'correct_answer') {
        return {
            single_choice: { key: 'a' },
            multiple_choice: { keys: ['a', 'c'] },
            true_false: { value: true },
            short_answer: { accepted: ['ございます', 'gozaimasu'] },
            numeric: { tolerance: 0.5, value: 5 },
            matching: { pairs: [{ left: 'ohayou', right: 'morning' }] },
            ordering: { order: ['a', 'b', 'c'] },
            manual_questions: ['essay', 'audio_response', 'file_upload'],
        };
    }

    if (kind === 'answer_schema') {
        return {
            fill_blank: { blank_count: 1, case_sensitive: false },
            numeric: { tolerance: 0.5 },
            essay: { min_words: 20, rubric: ['accuracy', 'clarity'] },
            audio_response: {
                accepted_mime_types: ['audio/mpeg', 'audio/wav'],
                max_seconds: 30,
            },
            file_upload: {
                accepted_mime_types: ['image/png', 'application/pdf'],
                max_files: 1,
            },
        };
    }

    if (kind === 'stimulus') {
        return {
            media: [
                {
                    type: 'audio',
                    source: 'media_asset',
                    media_asset_id: '019e42ae-9c00-7000-8000-audioassetid',
                    transcript: 'おはようございます',
                },
                {
                    alt: 'Kana chart for hiragana practice',
                    caption: 'Read the chart before answering.',
                    source: 'url',
                    type: 'image',
                    url: 'https://example.com/media/hiragana-chart.png',
                },
            ],
        };
    }

    return {
        classification: {
            estimated_seconds: 45,
            skill: 'listening',
            tags: ['n5', 'greetings'],
        },
        source: {
            imported_from: 'JLPT N5 practice set',
            source_label: 'Lesson quiz checkpoint',
        },
    };
}

function nextChoiceKey(choices: Choice[]): string {
    const usedKeys = new Set(choices.map((choice) => choice.key));

    for (let index = 0; index < 26; index++) {
        const key = nextAlphaKey(index);

        if (!usedKeys.has(key)) {
            return key;
        }
    }

    return `choice_${choices.length + 1}`;
}

function nextAlphaKey(index: number): string {
    return String.fromCharCode(97 + index);
}

function stringValue(value: unknown): string {
    if (value === null || value === undefined) {
        return '';
    }

    return String(value);
}

function stringArrayValue(value: unknown): string[] {
    if (!Array.isArray(value)) {
        return [];
    }

    return value.map((item) => stringValue(item)).filter(Boolean);
}

function ensureSelectedOption(
    options: LmsOption[],
    value: string,
): LmsOption[] {
    if (value === '' || options.some((option) => option.value === value)) {
        return options;
    }

    return [...options, { label: value, value }];
}

function linesFromText(value: string): string[] {
    return value
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);
}

function csvFromText(value: string): string[] {
    return value
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean);
}

function numericOrString(value: string): string | number {
    if (value === '') {
        return '';
    }

    const numberValue = Number(value);

    return Number.isNaN(numberValue) ? value : numberValue;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function toJson(value: unknown): JsonValue {
    return value as JsonValue;
}

function formatJson(value: unknown): string {
    return JSON.stringify(value, null, 2);
}
