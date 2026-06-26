import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    CalendarClock,
    Layers3,
    Pencil,
    Plus,
    Rocket,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import {
    LmsConfirmDialog,
    LmsEmptyState,
    LmsStatusBadge,
} from '@/modules/lms/components/common';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@/shared/components/ui/alert';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { Textarea } from '@/shared/components/ui/textarea';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import {
    archive as flashcardsArchive,
    edit as flashcardsEdit,
    publish as flashcardsPublish,
} from '@/routes/lms/flashcards';
import {
    destroy as cardsDestroy,
    reorder as cardsReorder,
    store as cardsStore,
    update as cardsUpdate,
} from '@/routes/lms/flashcards/cards';
import type {
    FlashcardCardFormDefaults,
    FlashcardCardSummary,
    FlashcardDeckDetail,
    FlashcardDeckPageCan,
} from '@/modules/lms/types';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    deck: FlashcardDeckDetail;
    cardDefaults: FlashcardCardFormDefaults;
    can: FlashcardDeckPageCan;
};

export default function FlashcardShow({ can, cardDefaults, deck }: Props) {
    const { t } = useTranslation();
    const [publishOpen, setPublishOpen] = useState(false);
    const [archiveOpen, setArchiveOpen] = useState(false);
    const [publishErrors, setPublishErrors] = useState<string[]>([]);

    function publishDeck() {
        setPublishErrors([]);

        router.post(
            flashcardsPublish(deck.id).url,
            { confirm_publish: true },
            {
                preserveScroll: true,
                onError: (errors) =>
                    setPublishErrors(errorMessagesFrom(errors)),
                onSuccess: () => setPublishErrors([]),
                onFinish: () => setPublishOpen(false),
            },
        );
    }

    function archiveDeck() {
        router.post(
            flashcardsArchive(deck.id).url,
            {},
            {
                preserveScroll: true,
                onFinish: () => setArchiveOpen(false),
            },
        );
    }

    return (
        <>
            <Head title={deck.title} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <Header
                    can={can}
                    deck={deck}
                    onArchive={() => setArchiveOpen(true)}
                    onPublish={() => setPublishOpen(true)}
                />
                <ValidationErrorAlert messages={publishErrors} />
                <BuilderState deck={deck} />
                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <CardEditor
                        cardDefaults={cardDefaults}
                        canEdit={Boolean(can.updateThisDeck)}
                        deck={deck}
                    />
                    <VersionPanel deck={deck} />
                </div>
            </div>

            <LmsConfirmDialog
                open={publishOpen}
                title={t('dialogs.publish_title', {
                    version: deck.publishState.nextVersionNo,
                })}
                description={t('dialogs.publish_description', {
                    version: deck.publishState.nextVersionNo,
                })}
                confirmLabel={t('dialogs.publish_confirm')}
                onConfirm={publishDeck}
                onOpenChange={setPublishOpen}
            />
            <LmsConfirmDialog
                open={archiveOpen}
                title={t('dialogs.archive_title')}
                description={t('dialogs.archive_description')}
                confirmLabel={t('dialogs.archive_confirm')}
                onConfirm={archiveDeck}
                onOpenChange={setArchiveOpen}
            />
        </>
    );
}

function Header({
    can,
    deck,
    onArchive,
    onPublish,
}: {
    can: FlashcardDeckPageCan;
    deck: FlashcardDeckDetail;
    onArchive: () => void;
    onPublish: () => void;
}) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div className="max-w-3xl space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant="outline" className="rounded-md">
                        {t('badge')}
                    </Badge>
                    <LmsStatusBadge status={deck.status} />
                </div>
                <h1 className="text-2xl font-semibold tracking-normal">
                    {deck.title}
                </h1>
                <p className="text-sm leading-6 text-muted-foreground">
                    {deck.description ?? t('fallback_description')}
                </p>
                <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <Badge variant="secondary" className="rounded-md">
                        {t(`visibility_options.${deck.visibility}`)}
                    </Badge>
                    {deck.language ? (
                        <Badge variant="outline" className="rounded-md">
                            {deck.language}
                        </Badge>
                    ) : null}
                    <span className="inline-flex items-center gap-1">
                        <CalendarClock className="size-3.5" />
                        {dates.dateTime(deck.updatedAt, '-')}
                    </span>
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                {can.updateThisDeck ? (
                    <Button asChild variant="outline">
                        <Link href={flashcardsEdit(deck.id)}>
                            <Pencil className="size-4" />
                            {t('actions.edit')}
                        </Link>
                    </Button>
                ) : null}
                {can.archiveThisDeck ? (
                    <Button type="button" variant="outline" onClick={onArchive}>
                        <Trash2 className="size-4" />
                        {t('actions.archive')}
                    </Button>
                ) : null}
                {can.publishThisDeck ? (
                    <Button
                        type="button"
                        disabled={!deck.publishState.canPublishNow}
                        onClick={onPublish}
                    >
                        <Rocket className="size-4" />
                        {t('actions.publish_version', {
                            version: deck.publishState.nextVersionNo,
                        })}
                    </Button>
                ) : null}
            </div>
        </div>
    );
}

function BuilderState({ deck }: { deck: FlashcardDeckDetail }) {
    const { t } = useTranslation();

    return (
        <div className="grid gap-3 md:grid-cols-3">
            <Metric label={t('metrics.cards')} value={deck.cardsCount} />
            <Metric label={t('metrics.versions')} value={deck.versionsCount} />
            <Metric
                label={t('metrics.publish_state')}
                value={
                    deck.publishState.hasUnpublishedChanges
                        ? t('publish.unpublished_changes')
                        : t('publish.published_clean')
                }
            />
        </div>
    );
}

function Metric({ label, value }: { label: string; value: number | string }) {
    return (
        <div className="rounded-lg border bg-background p-4">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="mt-1 text-lg font-semibold">{value}</div>
        </div>
    );
}

function CardEditor({
    canEdit,
    cardDefaults,
    deck,
}: {
    canEdit: boolean;
    cardDefaults: FlashcardCardFormDefaults;
    deck: FlashcardDeckDetail;
}) {
    const { t } = useTranslation();
    const addForm = useForm<FlashcardCardFormDefaults>(cardDefaults);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        addForm.post(cardsStore(deck.id).url, {
            preserveScroll: true,
            onSuccess: () => addForm.reset(),
        });
    }

    return (
        <div className="space-y-4">
            {canEdit ? (
                <form
                    onSubmit={submit}
                    className="grid gap-3 rounded-lg border bg-background p-4"
                >
                    <div className="flex items-center gap-2 text-sm font-medium">
                        <Plus className="size-4" />
                        {t('cards.add_title')}
                    </div>
                    <CardFields
                        data={addForm.data}
                        errors={addForm.errors}
                        onChange={addForm.setData}
                    />
                    <div>
                        <Button type="submit" disabled={addForm.processing}>
                            <Plus className="size-4" />
                            {t('actions.add_card')}
                        </Button>
                    </div>
                </form>
            ) : null}

            <div className="rounded-lg border bg-background">
                <div className="border-b p-4">
                    <h2 className="font-semibold">{t('panels.cards')}</h2>
                </div>
                {deck.cards.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.cards')}
                        description={t('empty.cards_description')}
                    />
                ) : (
                    <div className="divide-y">
                        {deck.cards.map((card, index) => (
                            <CardRow
                                canEdit={canEdit}
                                card={card}
                                cards={deck.cards}
                                deckId={deck.id}
                                index={index}
                                key={card.id}
                                total={deck.cards.length}
                            />
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}

function CardRow({
    canEdit,
    card,
    cards,
    deckId,
    index,
    total,
}: {
    canEdit: boolean;
    card: FlashcardCardSummary;
    cards: FlashcardCardSummary[];
    deckId: string;
    index: number;
    total: number;
}) {
    const { t } = useTranslation();
    const form = useForm<FlashcardCardFormDefaults>({
        front_md: card.frontMd,
        back_md: card.backMd,
        hint_md: card.hintMd ?? '',
        media_json: JSON.stringify(card.mediaJson ?? [], null, 2),
        display_order: String(card.displayOrder),
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.patch(cardsUpdate({ deck: deckId, card: card.id }).url, {
            preserveScroll: true,
        });
    }

    function remove() {
        router.delete(cardsDestroy({ deck: deckId, card: card.id }).url, {
            preserveScroll: true,
        });
    }

    function move(delta: -1 | 1) {
        const targetIndex = index + delta;
        const target = cards[targetIndex];

        if (!target) {
            return;
        }

        const reordered = cards.map((item) => {
            if (item.id === card.id) {
                return { id: item.id, display_order: target.displayOrder };
            }

            if (item.id === target.id) {
                return { id: item.id, display_order: card.displayOrder };
            }

            return { id: item.id, display_order: item.displayOrder };
        });

        router.patch(
            cardsReorder(deckId).url,
            { cards: reordered },
            { preserveScroll: true },
        );
    }

    return (
        <form onSubmit={submit} className="grid gap-3 p-4">
            <CardFields
                data={form.data}
                errors={form.errors}
                onChange={form.setData}
            />
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        disabled={!canEdit || index === 0}
                        onClick={() => move(-1)}
                        aria-label={t('actions.move_up')}
                    >
                        <ArrowUp className="size-4" />
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        disabled={!canEdit || index === total - 1}
                        onClick={() => move(1)}
                        aria-label={t('actions.move_down')}
                    >
                        <ArrowDown className="size-4" />
                    </Button>
                </div>
                <div className="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={!canEdit}
                        onClick={remove}
                    >
                        <Trash2 className="size-4" />
                        {t('actions.delete_card')}
                    </Button>
                    <Button
                        type="submit"
                        disabled={!canEdit || form.processing}
                    >
                        {t('actions.save_card')}
                    </Button>
                </div>
            </div>
        </form>
    );
}

function CardFields({
    data,
    errors,
    onChange,
}: {
    data: FlashcardCardFormDefaults;
    errors: Partial<Record<keyof FlashcardCardFormDefaults, string>>;
    onChange: <K extends keyof FlashcardCardFormDefaults>(
        key: K,
        value: FlashcardCardFormDefaults[K],
    ) => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="grid gap-3 md:grid-cols-2">
            <Field label={t('labels.front')} error={errors.front_md}>
                <Textarea
                    value={data.front_md}
                    onChange={(event) =>
                        onChange('front_md', event.target.value)
                    }
                    className="min-h-24"
                />
            </Field>
            <Field label={t('labels.back')} error={errors.back_md}>
                <Textarea
                    value={data.back_md}
                    onChange={(event) =>
                        onChange('back_md', event.target.value)
                    }
                    className="min-h-24"
                />
            </Field>
            <Field label={t('labels.hint')} error={errors.hint_md}>
                <Textarea
                    value={data.hint_md}
                    onChange={(event) =>
                        onChange('hint_md', event.target.value)
                    }
                    className="min-h-20"
                />
            </Field>
            <Field label={t('labels.media_json')} error={errors.media_json}>
                <Textarea
                    value={data.media_json}
                    onChange={(event) =>
                        onChange('media_json', event.target.value)
                    }
                    className="min-h-20 font-mono text-xs"
                    placeholder='[{"type":"image","url":"https://..."}]'
                />
            </Field>
            <Field label={t('labels.order')} error={errors.display_order}>
                <Input
                    type="number"
                    min="0"
                    value={data.display_order}
                    onChange={(event) =>
                        onChange('display_order', event.target.value)
                    }
                />
            </Field>
        </div>
    );
}

function VersionPanel({ deck }: { deck: FlashcardDeckDetail }) {
    const { t } = useTranslation();
    const dates = useDateFormatter();

    return (
        <div className="rounded-lg border bg-background">
            <div className="border-b p-4">
                <h2 className="font-semibold">{t('panels.versions')}</h2>
            </div>
            {deck.versions.length === 0 ? (
                <LmsEmptyState
                    title={t('empty.versions')}
                    description={t('empty.versions_description')}
                />
            ) : (
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('labels.version')}</TableHead>
                            <TableHead>{t('labels.cards')}</TableHead>
                            <TableHead>{t('labels.published_at')}</TableHead>
                            <TableHead>{t('labels.usage')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {deck.versions.map((version) => (
                            <TableRow key={version.id}>
                                <TableCell>
                                    <div className="flex items-center gap-2">
                                        <Layers3 className="size-4 text-muted-foreground" />
                                        v{version.versionNo}
                                        {version.isLatest ? (
                                            <Badge
                                                variant="outline"
                                                className="rounded-md"
                                            >
                                                {t('values.latest')}
                                            </Badge>
                                        ) : null}
                                    </div>
                                </TableCell>
                                <TableCell>{version.cardsCount}</TableCell>
                                <TableCell>
                                    {dates.dateTime(version.createdAt, '-')}
                                </TableCell>
                                <TableCell>
                                    {t('values.lesson_bindings', {
                                        count: version.lessonBindingsCount,
                                    })}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </div>
    );
}

function Field({
    children,
    error,
    label,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div>
            <Label className="mb-2 block text-sm font-medium">{label}</Label>
            {children}
            {error ? (
                <p className="mt-1 text-xs text-destructive">{error}</p>
            ) : null}
        </div>
    );
}

function ValidationErrorAlert({ messages }: { messages: string[] }) {
    const { t } = useTranslation();

    if (messages.length === 0) {
        return null;
    }

    return (
        <Alert variant="destructive">
            <AlertTitle>{t('publish.validation_error_title')}</AlertTitle>
            <AlertDescription>
                <ul className="list-disc space-y-1 pl-4">
                    {messages.map((message, index) => (
                        <li key={`${index}-${message}`}>{message}</li>
                    ))}
                </ul>
            </AlertDescription>
        </Alert>
    );
}

function errorMessagesFrom(
    errors: Record<string, string | string[]>,
): string[] {
    return Object.values(errors).flatMap((message) =>
        Array.isArray(message) ? message : [message],
    );
}
