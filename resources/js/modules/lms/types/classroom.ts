import type { LmsPaginatorLinks, LmsPaginatorMeta } from './content';

export type ClassroomSummary = {
    id: string;
    name: string;
    code: string;
    status: string;
    startsAt: string | null;
    endsAt: string | null;
    updatedAt: string | null;
    membersCount?: number;
    curriculumItemsCount?: number;
    assignmentsCount?: number;
    can?: {
        view: boolean;
        update: boolean;
        archive: boolean;
    };
};

export type ClassroomPaginator = {
    data: ClassroomSummary[];
    meta: LmsPaginatorMeta;
    links: LmsPaginatorLinks;
};

export type ClassroomFilters = {
    q: string;
    status: string;
};

export type ClassroomOptions = {
    statuses: Array<{ value: string; label: string }>;
};

export type ClassroomStats = {
    total: number;
    draft: number;
    active: number;
    closed: number;
};

export type ClassroomIndexCan = {
    createClassroom: boolean;
};

export type ClassroomFormDefaults = {
    name: string;
    code: string;
    description: string;
    starts_at: string;
    ends_at: string;
};

export type ClassroomDetail = ClassroomSummary & {
    description: string | null;
    members: Array<{
        id: string;
        userId: string;
        name: string | null;
        email: string | null;
        position: string;
        status: string;
        joinedAt: string | null;
    }>;
    curriculum: Array<{
        id: string;
        courseId: string;
        courseRevisionId: string;
        title: string;
        status: string;
    }>;
    assignments: Array<{
        id: string;
        title: string;
        status: string;
        dueAt: string | null;
    }>;
};

export type ClassroomShowCan = {
    updateClassroom: boolean;
    activateClassroom: boolean;
    closeClassroom: boolean;
    archiveClassroom: boolean;
    restoreClassroom: boolean;
};

export type ClassroomMemberRow = {
    id: string;
    userId: string;
    studentCode: string | null;
    name: string | null;
    email: string | null;
    position: string;
    status: string;
    source: string;
    joinedAt: string | null;
    leftAt: string | null;
};

export type ClassroomInvitationRow = {
    id: string;
    email: string;
    position: string;
    status: string;
    expiresAt: string | null;
    acceptedAt: string | null;
};

export type ClassroomMemberOptions = {
    positions: Array<{ value: string; label: string }>;
    memberStatuses: Array<{ value: string; label: string }>;
    invitationStatuses: Array<{ value: string; label: string }>;
    users: Array<{ id: string; name: string; email: string }>;
    invitationDefaultExpirationDays: number;
};

export type ClassroomCurriculumRow = {
    id: string;
    courseId: string;
    courseRevisionId: string;
    title: string;
    revisionTitle: string | null;
    currentRevisionNo: number;
    latestRevisionNo: number;
    hasNewerRevision: boolean;
    upgradeRevisionId: string | null;
    upgradeLabel: string | null;
    displayOrder: number;
    startsAt: string | null;
    endsAt: string | null;
    status: string;
};

export type ClassroomCurriculumOptions = {
    revisions: Array<{ id: string; label: string }>;
    statuses: Array<{ value: string; label: string }>;
};

export type ClassroomAssignmentRow = {
    id: string;
    title: string;
    description: string | null;
    sourceType: string;
    dueAt: string | null;
    maxScore: string | null;
    passScore: string | null;
    status: string;
    publishedAt: string | null;
    submissionsCount: number;
    gradesCount: number;
};

export type ClassroomAssignmentOptions = {
    sourceTypes: Array<{ value: string; label: string }>;
    statuses: Array<{ value: string; label: string }>;
    quizVersions: Array<{ id: string; quizId: string; label: string }>;
};

export type ClassroomGradebookRow = {
    id: string;
    assignmentId: string;
    assignmentTitle: string | null;
    assignmentStatus: string;
    attemptNo: number | null;
    attachmentsCount: number;
    cta: string;
    dueAt: string | null;
    submissionId: string | null;
    learnerId: string;
    learnerName: string | null;
    learnerEmail: string | null;
    submissionStatus: string | null;
    submittedAt: string | null;
    quizAttemptId: string | null;
    hasQuizAttempt: boolean;
    itemType: 'assignment' | 'quiz';
    score: string | null;
    maxScore: string | null;
    passed: boolean | null;
    status: string;
    tabs: ClassroomGradebookFilter[];
    targetUrl: string | null;
    feedbackMd: string | null;
    gradedAt: string | null;
    returnedAt: string | null;
    workflowStatus: string;
};

export type ClassroomGradebookFilter =
    | 'all'
    | 'graded'
    | 'missing'
    | 'needs_review'
    | 'needs_revision'
    | 'resubmitted';

export type ClassroomGradebookSummary = {
    all: number;
    graded: number;
    missing: number;
    needsRevision: number;
    pendingReview: number;
    resubmitted: number;
};

export type ClassroomGradebookFilters = {
    assignment_id: string | null;
    assignments: Array<{ id: string; title: string }>;
    learner_id: string | null;
    learners: Array<{ id: string; name: string; email: string | null }>;
    page: number;
    per_page: number;
    search: string | null;
    tab: ClassroomGradebookFilter;
};

export type ClassroomGradebookPagination = {
    from: number | null;
    hasPages: boolean;
    lastPage: number;
    nextPage: number | null;
    page: number;
    perPage: number;
    previousPage: number | null;
    to: number | null;
    total: number;
};

export type ClassroomRubric = {
    id: string;
    assignmentId: string;
    title: string;
    maxScore: string | null;
    criteria: Array<{
        id: string;
        title: string;
        maxScore: string;
        levels: unknown[];
    }>;
};

export type ClassroomQuizReviewAttempt = {
    id: string;
    status: string;
    attemptNo: number;
    submittedAt: string | null;
    gradedAt: string | null;
    score: string | null;
    maxScore: string | null;
    passed: boolean | null;
};

export type ClassroomQuizReviewAnswer = {
    id: string;
    itemId: string | null;
    questionType: string;
    prompt: string | null;
    gradingMethod: string;
    answer: unknown;
    isAnswered: boolean;
    isCorrect: boolean | null;
    score: string | null;
    maxScore: string | null;
    feedbackMd: string | null;
    answeredAt: string | null;
};

export type ClassroomSubmissionReviewAssignment = {
    description: string | null;
    dueAt: string | null;
    id: string | null;
    maxScore: string | null;
    title: string | null;
};

export type ClassroomSubmissionReviewLearner = {
    avatarPath: string | null;
    email: string | null;
    id: string | null;
    name: string | null;
};

export type ClassroomSubmissionReviewFile = {
    downloadUrl: string;
    id: string;
    mimeType: string | null;
    name: string;
    previewUrl: string;
    size: number | null;
};

export type ClassroomSubmissionReviewSubmission = {
    attemptNo: number;
    bodyMd: string | null;
    courseTitle: string | null;
    files: ClassroomSubmissionReviewFile[];
    id: string;
    isCurrent: boolean;
    lessonTitle: string | null;
    returnedAt: string | null;
    status: string;
    submittedAt: string | null;
};

export type ClassroomSubmissionReviewHistoryRow = {
    attemptNo: number;
    id: string;
    isCurrent: boolean;
    returnedAt: string | null;
    status: string;
    submittedAt: string | null;
};

export type ClassroomSubmissionReview = {
    criterionScores: unknown[];
    id: string;
    reviewMd: string | null;
    reviewedAt: string | null;
    rubricId: string | null;
    totalScore: string | null;
};
