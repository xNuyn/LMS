export type LmsOption = {
    value: string;
    label: string;
};

export type LmsPaginatorMeta = {
    currentPage: number;
    lastPage: number;
    perPage: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type LmsPaginatorLinks = {
    previous: string | null;
    next: string | null;
};

export type CourseCan = {
    view: boolean;
    update: boolean;
    publish: boolean;
    archive: boolean;
};

export type CourseSummary = {
    id: string;
    title: string;
    slug: string;
    subtitle: string | null;
    language: string | null;
    difficulty: string | null;
    estimatedDurationMinutes: number | null;
    status: string;
    modulesCount: number;
    lessonsCount: number;
    revisionsCount: number;
    publishedAt: string | null;
    updatedAt: string | null;
    can: CourseCan;
};

export type CourseModuleSummary = {
    id: string;
    title: string;
    description: string | null;
    displayOrder: number;
    status: string;
    can: {
        view: boolean;
        update: boolean;
        archive: boolean;
    };
};

export type LessonSummary = {
    id: string;
    moduleId: string;
    title: string;
    slug: string;
    lessonType: string;
    displayOrder: number;
    estimatedDurationMinutes: number | null;
    isFreePreview: boolean;
    status: string;
    can: {
        view: boolean;
        update: boolean;
        archive: boolean;
    };
};

export type CourseRevisionSummary = {
    id: string;
    revisionNo: number;
    title: string;
    status: string;
    publishedAt: string | null;
    can: {
        view: boolean;
        archive: boolean;
    };
};

export type CourseDetail = CourseSummary & {
    description: string | null;
    coverMedia: {
        id: string;
        title: string | null;
        mimeType: string;
        assetType: string;
    } | null;
    modules: CourseModuleSummary[];
    lessons: LessonSummary[];
    revisions: CourseRevisionSummary[];
};

export type CoursePaginator = {
    data: CourseSummary[];
    meta: LmsPaginatorMeta;
    links: LmsPaginatorLinks;
};

export type CourseFilters = {
    q: string;
    status: string;
    language: string;
    difficulty: string;
    perPage: number;
};

export type CourseStats = {
    total: number;
    draft: number;
    published: number;
    archived: number;
};

export type CoursePageCan = {
    viewCourses: boolean;
    createCourse: boolean;
    createModule: boolean;
    createLesson: boolean;
    createRevision: boolean;
    updateThisCourse?: boolean;
    publishThisCourse?: boolean;
    archiveThisCourse?: boolean;
};

export type CourseOptions = {
    statuses: LmsOption[];
    languages: LmsOption[];
    difficulties: LmsOption[];
    lessonTypes: LmsOption[];
};

export type CourseFormDefaults = {
    title: string;
    slug: string;
    subtitle: string;
    description: string;
    language: string;
    difficulty: string;
    estimated_duration_minutes: string;
    cover_media_id: string;
    cover_image: File | null;
};

export type LessonFormDefaults = {
    module_id: string;
    title: string;
    slug: string;
    lesson_type: string;
    estimated_duration_minutes: string;
    is_free_preview: boolean;
    display_order: string;
    body_md: string;
    embed_type: string;
    embed_url: string;
    embed_title: string;
    quiz_id: string;
    quiz_version_id: string;
    flashcard_deck_id: string;
    flashcard_deck_version_id: string;
    flashcard_snapshot_json: {
        cards?: Array<{ front?: string; back?: string }>;
    };
    slides: Array<{ title: string; body_md: string }>;
};

export type LessonQuizVersionOption = LmsOption & {
    quizId: string;
    sourceTitle: string;
    versionNo: number;
    questionCount: number;
    series: LmsOption[];
};

export type LessonFlashcardVersionOption = LmsOption & {
    deckId: string;
    sourceTitle: string;
    versionNo: number;
    cardCount: number;
};

export type LessonFormOptions = {
    lessonTypes: LmsOption[];
    embedTypes: LmsOption[];
    modules: LmsOption[];
    quizVersions: LessonQuizVersionOption[];
    flashcardDeckVersions: LessonFlashcardVersionOption[];
};

export type LessonPageCourse = {
    id: string;
    title: string;
    slug: string;
};

export type LessonPreview = LessonSummary & {
    content: Record<string, unknown>;
};

export type FlashcardDeckCan = {
    view: boolean;
    update: boolean;
    publish: boolean;
    archive: boolean;
};

export type FlashcardDeckSummary = {
    id: string;
    title: string;
    slug: string;
    description: string | null;
    language: string | null;
    status: string;
    visibility: string;
    cardsCount: number;
    versionsCount: number;
    publishedAt: string | null;
    updatedAt: string | null;
    can: FlashcardDeckCan;
};

export type FlashcardCardSummary = {
    id: string;
    frontMd: string;
    backMd: string;
    hintMd: string | null;
    mediaJson: FlashcardMediaItem[];
    displayOrder: number;
    updatedAt: string | null;
};

export type FlashcardDeckVersionSummary = {
    id: string;
    versionNo: number;
    cardsCount: number;
    createdAt: string | null;
    createdBy: string | null;
    isLatest: boolean;
    lessonBindingsCount: number;
    can: {
        view: boolean;
    };
};

export type FlashcardDeckDetail = FlashcardDeckSummary & {
    builderState: {
        isLocked: boolean;
        canEdit: boolean;
        missingCards: boolean;
    };
    publishState: {
        isDraft: boolean;
        isPublished: boolean;
        canPublish: boolean;
        canPublishNow: boolean;
        blockers: string[];
        hasUnpublishedChanges: boolean;
        hasVersions: boolean;
        latestVersionNo: number | null;
        latestPublishedAt: string | null;
        nextVersionNo: number;
    };
    cards: FlashcardCardSummary[];
    versions: FlashcardDeckVersionSummary[];
};

export type FlashcardDeckPaginator = {
    data: FlashcardDeckSummary[];
    meta: LmsPaginatorMeta;
    links: LmsPaginatorLinks;
};

export type FlashcardDeckFilters = {
    q: string;
    status: string;
    visibility: string;
    structure: string;
    perPage: number;
};

export type FlashcardDeckOptions = {
    statuses: LmsOption[];
    visibility: LmsOption[];
};

export type FlashcardDeckPageCan = {
    viewFlashcards: boolean;
    createFlashcardDeck: boolean;
    updateThisDeck?: boolean;
    publishThisDeck?: boolean;
    archiveThisDeck?: boolean;
};

export type FlashcardDeckFormDefaults = {
    title: string;
    slug: string;
    description: string;
    language: string;
    visibility: string;
};

export type FlashcardCardFormDefaults = {
    front_md: string;
    back_md: string;
    hint_md: string;
    media_json: string;
    display_order: string;
};

export type FlashcardMediaItem = {
    type?: string;
    url?: string;
    media_asset_id?: string;
    title?: string;
};
