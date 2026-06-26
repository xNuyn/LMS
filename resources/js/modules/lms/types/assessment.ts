import type { LmsOption, LmsPaginatorLinks, LmsPaginatorMeta } from './content';

export type JsonPrimitive = string | number | boolean | null;
export type JsonObject = Record<string, JsonPrimitive>;
export type JsonArray = JsonObject[];
export type JsonValue = JsonPrimitive | JsonObject | JsonArray;

export type QuizCan = {
    view: boolean;
    update: boolean;
    publish: boolean;
    archive: boolean;
};

export type QuizSummary = {
    id: string;
    title: string;
    description: string | null;
    quizType: string;
    status: string;
    visibility: string;
    sectionsCount: number;
    itemsCount: number;
    fixedItemsCount: number;
    versionsCount: number;
    series: LmsOption[];
    publishedAt: string | null;
    updatedAt: string | null;
    can: QuizCan;
};

export type QuizSectionSummary = {
    id: string;
    title: string;
    displayOrder: number;
};

export type QuizQuestionItemSummary = {
    id: string;
    sectionId: string | null;
    itemType: string;
    displayOrder: number;
    questionId: string | null;
    questionPrompt: string | null;
    questionType: string | null;
    questionStatus: string | null;
    mediaSummary: {
        total: number;
        types: Array<{ type: string; count: number }>;
        items: Array<{ type: string; title: string | null }>;
    };
    gradingMethod: string | null;
    points: string | number | null;
    isRequired: boolean;
};

export type QuizVersionSummary = {
    id: string;
    versionNo: number;
    createdAt: string | null;
    createdBy: string | null;
    isLatest: boolean;
    lessonBindingsCount: number;
    can: {
        view: boolean;
    };
};

export type QuizAttemptMonitorRow = {
    id: string;
    learnerName: string | null;
    learnerEmail: string | null;
    classroomName: string | null;
    assignmentTitle: string | null;
    attemptNo: number;
    sourceType: string;
    status: string;
    score: string | number | null;
    maxScore: string | number | null;
    answersCount: number;
    startedAt: string | null;
    submittedAt: string | null;
    gradedAt: string | null;
    review: {
        classroomId: string;
        gradeId: string;
    } | null;
};

export type QuizDetail = QuizSummary & {
    settings: Record<string, unknown> | null;
    builderState: {
        isLocked: boolean;
        canEdit: boolean;
        canPublish: boolean;
        missingSections: boolean;
        missingItems: boolean;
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
    attemptState: {
        summary: {
            total: number;
            inProgress: number;
            submitted: number;
            graded: number;
            expired: number;
        };
        recent: QuizAttemptMonitorRow[];
    };
    sections: QuizSectionSummary[];
    items: QuizQuestionItemSummary[];
    versions: QuizVersionSummary[];
};

export type QuizPreviewQuestionSnapshot = {
    prompt_md?: string | null;
    question_type?: string | null;
    choices_json?: Array<{ key: string; text: string }>;
    stimulus_json?: unknown;
    answer_schema_json?: unknown;
};

export type QuizPreviewSection = {
    id: string;
    title: string;
    display_order: number;
};

export type QuizPreviewItem = {
    id: string;
    section_id: string | null;
    item_type: string;
    question_id: string | null;
    question_version_id: string | null;
    question_snapshot: QuizPreviewQuestionSnapshot;
    pool_filter_json: Record<string, unknown> | null;
    draw_count: number | null;
    display_order: number;
    points: string | number | null;
    is_required: boolean;
};

export type QuizPreviewRuntime = {
    quiz: {
        id: string;
        title: string;
        description: string | null;
        quiz_type: string;
        visibility: string;
    };
    settings: Record<string, unknown> | null;
    sections: QuizPreviewSection[];
    items: QuizPreviewItem[];
};

export type QuizPreviewState = {
    isReady: boolean;
    missingSections: boolean;
    missingItems: boolean;
    missingQuestionSnapshots: boolean;
    totalItems: number;
};

export type QuizPaginator = {
    data: QuizSummary[];
    meta: LmsPaginatorMeta;
    links: LmsPaginatorLinks;
};

export type QuizQuestionPickerRow = {
    id: string;
    promptMd: string;
    questionType: string;
    points: string | number;
    difficulty: string | null;
    subject: string | null;
    level: string | null;
    topic: string | null;
    seriesNames: string[];
    versionsCount: number;
    alreadyInQuiz: boolean;
    updatedAt: string | null;
};

export type QuizQuestionPickerFilters = {
    q: string;
    questionType: string;
    subjectId: string;
    levelId: string;
    topicId: string;
    seriesId: string;
    page: number;
    perPage: number;
};

export type QuizQuestionPicker = {
    questions: {
        data: QuizQuestionPickerRow[];
        meta: LmsPaginatorMeta;
        links: LmsPaginatorLinks;
    };
    filters: QuizQuestionPickerFilters;
    options: {
        questionTypes: LmsOption[];
        subjects: LmsOption[];
        levels: LmsOption[];
        topics: LmsOption[];
        series: LmsOption[];
    };
};

export type QuizFilters = {
    q: string;
    status: string;
    quizType: string;
    seriesId: string;
    visibility: string;
    structure: string;
    perPage: number;
};

export type QuizOptions = {
    quizTypes: LmsOption[];
    statuses: LmsOption[];
    series: LmsOption[];
};

export type QuizPageCan = {
    viewQuizzes: boolean;
    createQuiz: boolean;
    updateThisQuiz?: boolean;
    publishThisQuiz?: boolean;
};

export type QuizFormDefaults = {
    title: string;
    description: string;
    quiz_type: string;
    series_id: string;
    visibility: string;
    time_limit_minutes: string;
    attempt_limit: string;
    available_from: string;
    available_until: string;
    shuffle_questions: boolean;
    shuffle_choices: boolean;
    randomize_sections: boolean;
    pass_score: string;
    grading_mode: string;
    question_selection_mode: string;
    question_count: string;
    show_result_policy: string;
    review_policy_json: null;
};

export type QuestionCan = {
    view: boolean;
    update: boolean;
    publish: boolean;
};

export type QuestionVersionSummary = {
    id: string;
    versionNo: number;
    snapshot: JsonValue;
    createdAt: string | null;
    can: {
        view: boolean;
    };
};

export type QuestionSummary = {
    id: string;
    questionType: string;
    promptMd: string;
    stimulus: JsonValue;
    subject: string | null;
    level: string | null;
    topic: string | null;
    points: string | number;
    difficulty: string | null;
    status: string;
    visibility: string;
    versionsCount: number;
    versions: QuestionVersionSummary[];
    updatedAt: string | null;
    can: QuestionCan;
};

export type QuestionPaginator = {
    data: QuestionSummary[];
    meta: LmsPaginatorMeta;
    links: LmsPaginatorLinks;
};

export type QuestionFilters = {
    q: string;
    status: string;
    questionType: string;
    subjectId: string;
    levelId: string;
    topicId: string;
    seriesId: string;
    perPage: number;
};

export type QuestionOptions = {
    difficulties: LmsOption[];
    mediaAssets: QuestionMediaAssetOption[];
    questionTypes: LmsOption[];
    statuses: LmsOption[];
    subjects: LmsOption[];
    levels: LmsOption[];
    topics: LmsOption[];
    series: LmsOption[];
};

export type QuestionMediaAssetOption = {
    id: string;
    title: string | null;
    originalName: string;
    mimeType: string;
    assetType: string;
    previewUrl: string;
};

export type QuestionPageCan = {
    viewQuestions: boolean;
    createQuestion: boolean;
    updateThisQuestion?: boolean;
    publishThisQuestion?: boolean;
};

export type QuestionTaxonomyRow = {
    id: string;
    subjectId?: string | null;
    subjectName?: string | null;
    name: string;
    code: string | null;
    description: string | null;
    displayOrder: number;
    questionsCount: number;
};

export type QuestionTaxonomyPayload = {
    subjects: QuestionTaxonomyRow[];
    levels: QuestionTaxonomyRow[];
    topics: QuestionTaxonomyRow[];
};

export type QuestionFormDefaults = {
    subject_id: string;
    level_id: string;
    topic_id: string;
    parent_question_id: string;
    question_type: string;
    prompt_md: string;
    stimulus_json: JsonValue;
    choices_json: JsonValue;
    correct_answer_json: JsonValue;
    answer_schema_json: JsonValue;
    explanation_md: string;
    points: string | number;
    difficulty: string;
    grading_method: string;
    metadata_json: JsonValue;
    visibility: string;
};
