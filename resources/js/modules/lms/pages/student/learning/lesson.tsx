import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Bookmark,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock3,
    CreditCard,
    FileQuestion,
    Pencil,
    RotateCcw,
    StickyNote,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    StudentCallout,
    StudentPageHeader,
    StudentReadingPanel,
    StudentSidePanel,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDateTime } from '@/shared/lib/date-format';
import { store as bookmarkStore } from '@/routes/lms/student/bookmarks';
import { complete as lessonComplete } from '@/routes/lms/student/classes/curriculum/lessons';
import {
    destroy as noteDestroy,
    store as noteStore,
    update as noteUpdate,
} from '@/routes/lms/student/notes';
import { attempt as quizAttempt } from '@/routes/lms/student/quizzes';
import type { BreadcrumbItem } from '@/shared/types';

type LessonRuntimeProps = {
    classroom: { id: string; name: string };
    classroomCourse: {
        id: string;
    };
    lesson: {
        id: string;
        title: string;
        lessonType: string;
        estimatedDurationMinutes?: number | null;
    };
    content: {
        textMd?: string | null;
        embedUrl?: string | null;
        embedTitle?: string | null;
        flashcards?: Flashcard[];
        quizId?: string | null;
        quiz?: {
            id: string;
            versionId?: string | null;
            title?: string | null;
            description?: string | null;
            quizType?: string | null;
            timeLimitMinutes?: number | null;
            attemptLimit?: number | null;
            questionCount: number;
        } | null;
    };
    attempt: { status: string; completedAt?: string | null };
    notes: Array<{ id: string; bodyMd: string; updatedAt?: string | null }>;
    bookmarks: Array<{ id: string; title?: string | null }>;
    navigation: {
        previous: { id: string; title: string; url: string } | null;
        next: { id: string; title: string; url: string } | null;
    };
    can: {
        markComplete: boolean;
        createNote: boolean;
        createBookmark: boolean;
    };
};

type Flashcard = {
    front?: string | null;
    back?: string | null;
};

export default function LessonRuntime({
    attempt,
    bookmarks,
    can,
    classroom,
    classroomCourse,
    content,
    lesson,
    navigation,
    notes,
}: LessonRuntimeProps) {
    const { errors } = usePage().props as any;

    useEffect(() => {
        if (errors?.attempt) {
            toast.error(errors.attempt);
        }
    }, [errors?.attempt]);

    const { locale, t } = useTranslation();
    const noteForm = useForm({ body_md: '' });
    const hasReadingContent = Boolean(content.textMd || content.embedUrl);
    const flashcards = content.flashcards ?? [];

    const [editingNoteId, setEditingNoteId] = useState<string | null>(null);
    const [editingBody, setEditingBody] = useState('');
    const [editProcessing, setEditProcessing] = useState(false);
    const editTextareaRef = useRef<HTMLTextAreaElement>(null);

    useEffect(() => {
        if (editingNoteId && editTextareaRef.current) {
            editTextareaRef.current.focus();
        }
    }, [editingNoteId]);

    const startEditing = (note: { id: string; bodyMd: string }) => {
        setEditingNoteId(note.id);
        setEditingBody(note.bodyMd);
    };

    const cancelEditing = () => {
        setEditingNoteId(null);
        setEditingBody('');
    };

    const saveEdit = (noteId: string) => {
        if (editingBody.trim() === '') {
            return;
        }

        setEditProcessing(true);
        router.patch(
            noteUpdate(noteId).url,
            { body_md: editingBody },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setEditingNoteId(null);
                    setEditingBody('');
                },
                onFinish: () => setEditProcessing(false),
            },
        );
    };

    const submitNote = () => {
        noteForm.post(noteStore([classroom.id, lesson.id]).url, {
            preserveScroll: true,
            onSuccess: () => noteForm.reset(),
        });
    };

    const completeLesson = () => {
        router.post(
            lessonComplete([classroom.id, classroomCourse.id, lesson.id]).url,
            {},
            { preserveScroll: true },
        );
    };

    const bookmarkLesson = () => {
        router.post(
            bookmarkStore([classroom.id, lesson.id]).url,
            { title: lesson.title },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={lesson.title} />
            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_23rem] lg:items-start xl:gap-8">
                <section className="space-y-5">
                    <StudentPageHeader
                        eyebrow={classroom.name}
                        title={lesson.title}
                        badge={
                            <Badge variant="outline">
                                {studentLabel(
                                    t,
                                    'lesson_type',
                                    lesson.lessonType,
                                )}
                            </Badge>
                        }
                        description={
                            lesson.estimatedDurationMinutes
                                ? t('meta.duration', {
                                      minutes: lesson.estimatedDurationMinutes,
                                  })
                                : t('meta.self_paced')
                        }
                        actions={
                            <Button
                                size="lg"
                                disabled={!can.markComplete}
                                onClick={completeLesson}
                            >
                                <CheckCircle2 className="size-4" />
                                {attempt.completedAt
                                    ? t('actions.completed')
                                    : t('actions.complete')}
                            </Button>
                        }
                    />

                    {hasReadingContent || flashcards.length === 0 ? (
                        <StudentReadingPanel
                            media={
                                content.embedUrl ? (
                                    <div className="aspect-video bg-muted">
                                        <iframe
                                            className="size-full"
                                            src={content.embedUrl}
                                            title={
                                                content.embedTitle ??
                                                t('content.embed_title')
                                            }
                                        />
                                    </div>
                                ) : null
                            }
                        >
                            <p className="whitespace-pre-line">
                                {content.textMd ?? t('content.empty')}
                            </p>
                        </StudentReadingPanel>
                    ) : null}

                    {flashcards.length > 0 ? (
                        <FlashcardDeck cards={flashcards} />
                    ) : null}

                    {content.quizId ? (
                        <StudentCallout
                            icon={FileQuestion}
                            title={
                                content.quiz?.title ?? t('content.quiz_title')
                            }
                            description={
                                <div className="space-y-2">
                                    <p>
                                        {content.quiz?.description ??
                                            t('content.quiz_handoff')}
                                    </p>
                                    {content.quiz ? (
                                        <div className="flex flex-wrap gap-2">
                                            {content.quiz.quizType ? (
                                                <Badge variant="outline">
                                                    {studentLabel(
                                                        t,
                                                        'quiz_type',
                                                        content.quiz.quizType,
                                                    )}
                                                </Badge>
                                            ) : null}
                                            <Badge variant="outline">
                                                {t(
                                                    'content.quiz_question_count',
                                                    {
                                                        count: content.quiz
                                                            .questionCount,
                                                    },
                                                )}
                                            </Badge>
                                            {content.quiz.timeLimitMinutes ? (
                                                <Badge variant="outline">
                                                    {t(
                                                        'content.quiz_time_limit',
                                                        {
                                                            minutes:
                                                                content.quiz
                                                                    .timeLimitMinutes,
                                                        },
                                                    )}
                                                </Badge>
                                            ) : null}
                                            {content.quiz.attemptLimit ? (
                                                <Badge variant="outline">
                                                    {t(
                                                        'content.quiz_attempt_limit',
                                                        {
                                                            count: content.quiz
                                                                .attemptLimit,
                                                        },
                                                    )}
                                                </Badge>
                                            ) : null}
                                        </div>
                                    ) : null}
                                </div>
                            }
                            action={
                                <Button asChild>
                                    <Link
                                        href={quizAttempt([
                                            classroom.id,
                                            content.quizId,
                                        ])}
                                    >
                                        {t('actions.start_quiz')}
                                    </Link>
                                </Button>
                            }
                            tone="feedback"
                        />
                    ) : null}

                    {navigation.previous || navigation.next ? (
                        <div className="flex items-start justify-between gap-4 border-t border-[var(--student-border)] pt-5">
                            {navigation.previous ? (
                                <Button
                                    asChild
                                    variant="outline"
                                    className="h-auto gap-2 rounded-2xl px-4 py-3 text-left"
                                >
                                    <Link href={navigation.previous.url}>
                                        <ChevronLeft className="size-4 shrink-0" />
                                        <span className="min-w-0">
                                            <span className="block text-sm font-medium">
                                                {t('navigation.previous')}
                                            </span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {navigation.previous.title}
                                            </span>
                                        </span>
                                    </Link>
                                </Button>
                            ) : (
                                <div />
                            )}
                            {navigation.next ? (
                                <Button
                                    asChild
                                    variant="outline"
                                    className="h-auto gap-2 rounded-2xl px-4 py-3 text-right"
                                >
                                    <Link href={navigation.next.url}>
                                        <span className="min-w-0">
                                            <span className="block text-sm font-medium">
                                                {t('navigation.next')}
                                            </span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {navigation.next.title}
                                            </span>
                                        </span>
                                        <ChevronRight className="size-4 shrink-0" />
                                    </Link>
                                </Button>
                            ) : (
                                <div />
                            )}
                        </div>
                    ) : null}
                </section>

                <aside className="space-y-6 lg:sticky lg:top-24 lg:h-fit">
                    <StudentSidePanel
                        icon={<Bookmark className="size-5" />}
                        title={t('bookmarks.title')}
                        description={t('bookmarks.count', {
                            count: bookmarks.length,
                        })}
                    >
                        <Button
                            className="w-full"
                            variant="secondary"
                            disabled={!can.createBookmark}
                            onClick={bookmarkLesson}
                        >
                            {t('bookmarks.add')}
                        </Button>
                    </StudentSidePanel>

                    <StudentSidePanel
                        icon={<StickyNote className="size-5" />}
                        title={t('notes.title')}
                        description={t('notes.description')}
                    >
                        <div className="space-y-4">
                            <Textarea
                                value={noteForm.data.body_md}
                                onChange={(event) =>
                                    noteForm.setData(
                                        'body_md',
                                        event.target.value,
                                    )
                                }
                                placeholder={t('notes.placeholder')}
                                rows={5}
                            />
                            <Button
                                className="w-full"
                                disabled={
                                    noteForm.processing ||
                                    noteForm.data.body_md.trim() === ''
                                }
                                onClick={submitNote}
                            >
                                {t('notes.save')}
                            </Button>
                            <div className="space-y-3">
                                {notes.map((note) => (
                                    <div
                                        key={note.id}
                                        className="rounded-3xl border border-[var(--student-border)] bg-[var(--student-warning)]/10 p-4 text-sm"
                                    >
                                        {editingNoteId === note.id ? (
                                            <div className="space-y-3">
                                                <Textarea
                                                    ref={editTextareaRef}
                                                    value={editingBody}
                                                    onChange={(e) =>
                                                        setEditingBody(
                                                            e.target.value,
                                                        )
                                                    }
                                                    rows={5}
                                                />
                                                {errors?.body_md ? (
                                                    <p className="text-sm text-destructive">
                                                        {errors.body_md}
                                                    </p>
                                                ) : null}
                                                <div className="flex gap-2">
                                                    <Button
                                                        size="sm"
                                                        disabled={
                                                            editProcessing ||
                                                            editingBody.trim() ===
                                                                ''
                                                        }
                                                        onClick={() =>
                                                            saveEdit(note.id)
                                                        }
                                                    >
                                                        {t('notes.save_edit')}
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="secondary"
                                                        disabled={
                                                            editProcessing
                                                        }
                                                        onClick={cancelEditing}
                                                    >
                                                        {t('notes.cancel_edit')}
                                                    </Button>
                                                </div>
                                            </div>
                                        ) : (
                                            <>
                                                <p className="leading-6 whitespace-pre-line">
                                                    {note.bodyMd}
                                                </p>
                                                <div className="mt-3 flex items-center justify-between gap-3">
                                                    <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                                        <Clock3 className="size-3.5" />
                                                        {formatDateTime(
                                                            note.updatedAt,
                                                            locale,
                                                        )}
                                                    </span>
                                                    <div className="flex gap-2">
                                                        <Button
                                                            className="h-auto gap-1 px-0"
                                                            variant="link"
                                                            disabled={
                                                                editProcessing
                                                            }
                                                            onClick={() =>
                                                                startEditing(
                                                                    note,
                                                                )
                                                            }
                                                        >
                                                            <Pencil className="size-3" />
                                                            {t('notes.edit')}
                                                        </Button>
                                                        <Button
                                                            className="h-auto px-0"
                                                            variant="link"
                                                            disabled={
                                                                editProcessing
                                                            }
                                                            onClick={() =>
                                                                router.delete(
                                                                    noteDestroy(
                                                                        note.id,
                                                                    ).url,
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            {t('notes.delete')}
                                                        </Button>
                                                    </div>
                                                </div>
                                            </>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </StudentSidePanel>
                </aside>
            </div>
        </>
    );
}

function FlashcardDeck({ cards }: { cards: Flashcard[] }) {
    const { t } = useTranslation();
    const [currentIndex, setCurrentIndex] = useState(0);
    const [isFlipped, setIsFlipped] = useState(false);
    const currentCard = cards[currentIndex] ?? {};

    const showPrevious = () => {
        setCurrentIndex((current) =>
            current === 0 ? cards.length - 1 : current - 1,
        );
        setIsFlipped(false);
    };

    const showNext = () => {
        setCurrentIndex((current) =>
            current === cards.length - 1 ? 0 : current + 1,
        );
        setIsFlipped(false);
    };

    return (
        <article className="student-card rounded-3xl border p-5 sm:p-6">
            <div className="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div className="flex min-w-0 gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-focus)]/10 text-[var(--student-focus)]">
                        <CreditCard className="size-5" />
                    </span>
                    <div>
                        <h2 className="text-lg font-semibold">
                            {t('content.flashcards_title')}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {t('content.flashcards_count', {
                                count: cards.length,
                            })}
                        </p>
                    </div>
                </div>
                <Badge variant="outline">
                    {t('content.flashcard_progress', {
                        current: currentIndex + 1,
                        total: cards.length,
                    })}
                </Badge>
            </div>

            <div className="[perspective:1200px]">
                <button
                    type="button"
                    className="group block w-full text-left focus-visible:ring-2 focus-visible:ring-[var(--student-focus)] focus-visible:ring-offset-2 focus-visible:outline-none"
                    aria-pressed={isFlipped}
                    onClick={() => setIsFlipped((current) => !current)}
                >
                    <div
                        className={`relative min-h-72 rounded-3xl transition-transform duration-500 [transform-style:preserve-3d] sm:min-h-80 ${
                            isFlipped ? '[transform:rotateY(180deg)]' : ''
                        }`}
                    >
                        <div className="absolute inset-0 flex flex-col justify-between rounded-3xl border border-[var(--student-border)] bg-background/70 p-6 shadow-sm [backface-visibility:hidden] sm:p-8">
                            <div className="flex items-center justify-between gap-3">
                                <span className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                    {t('content.flashcard_front')}
                                </span>
                                <RotateCcw className="size-4 text-muted-foreground transition-transform group-hover:rotate-12" />
                            </div>
                            <p className="text-center text-3xl leading-12 font-semibold sm:text-4xl">
                                {currentCard.front ??
                                    t('content.flashcard_empty')}
                            </p>
                            <span className="text-center text-sm text-muted-foreground">
                                {t('content.flashcard_flip')}
                            </span>
                        </div>

                        <div className="absolute inset-0 flex [transform:rotateY(180deg)] flex-col justify-between rounded-3xl border border-[var(--student-learning)]/30 bg-[var(--student-learning)]/10 p-6 shadow-sm [backface-visibility:hidden] sm:p-8">
                            <div className="flex items-center justify-between gap-3">
                                <span className="text-xs font-medium tracking-wide text-[var(--student-learning)] uppercase">
                                    {t('content.flashcard_back')}
                                </span>
                                <RotateCcw className="size-4 text-[var(--student-learning)] transition-transform group-hover:-rotate-12" />
                            </div>
                            <p className="text-center text-3xl leading-12 font-semibold sm:text-4xl">
                                {currentCard.back ??
                                    t('content.flashcard_empty')}
                            </p>
                            <span className="text-center text-sm text-muted-foreground">
                                {t('content.flashcard_flip_back')}
                            </span>
                        </div>
                    </div>
                </button>
            </div>

            <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
                <Button
                    type="button"
                    variant="secondary"
                    onClick={showPrevious}
                    disabled={cards.length < 2}
                >
                    <ChevronLeft className="size-4" />
                    {t('content.flashcard_previous')}
                </Button>
                <div className="flex items-center gap-2">
                    {cards.map((card, index) => (
                        <button
                            key={`${card.front ?? index}-dot-${index}`}
                            type="button"
                            className={`size-2.5 rounded-full transition ${
                                index === currentIndex
                                    ? 'bg-[var(--student-focus)]'
                                    : 'bg-muted-foreground/30 hover:bg-muted-foreground/60'
                            }`}
                            aria-label={t('content.flashcard_go_to', {
                                number: index + 1,
                            })}
                            onClick={() => {
                                setCurrentIndex(index);
                                setIsFlipped(false);
                            }}
                        />
                    ))}
                </div>
                <Button
                    type="button"
                    variant="secondary"
                    onClick={showNext}
                    disabled={cards.length < 2}
                >
                    {t('content.flashcard_next')}
                    <ChevronRight className="size-4" />
                </Button>
            </div>
        </article>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Lesson', href: '#' }];

LessonRuntime.layout = { breadcrumbs };
