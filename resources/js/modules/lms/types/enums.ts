export const lmsContentStatuses = ['draft', 'published', 'archived'] as const;
export type LmsContentStatus = (typeof lmsContentStatuses)[number];

export const lmsCourseRevisionStatuses = [
    'active',
    'superseded',
    'archived',
] as const;
export type LmsCourseRevisionStatus =
    (typeof lmsCourseRevisionStatuses)[number];

export const lmsLessonTypes = [
    'text',
    'embed',
    'quiz',
    'flashcard',
    'slideshow',
] as const;
export type LmsLessonType = (typeof lmsLessonTypes)[number];

export const lmsQuizTypes = [
    'practice',
    'graded_quiz',
    'exam',
    'placement_test',
    'checkpoint',
    'survey',
    'homework',
] as const;
export type LmsQuizType = (typeof lmsQuizTypes)[number];

export const lmsQuestionTypes = [
    'single_choice',
    'multiple_choice',
    'true_false',
    'short_answer',
    'essay',
    'fill_blank',
    'matching',
    'ordering',
    'numeric',
    'listening',
    'audio_response',
    'file_upload',
] as const;
export type LmsQuestionType = (typeof lmsQuestionTypes)[number];

export const lmsQuizQuestionItemTypes = [
    'fixed_question',
    'question_pool',
] as const;
export type LmsQuizQuestionItemType = (typeof lmsQuizQuestionItemTypes)[number];

export const lmsClassroomStatuses = [
    'draft',
    'active',
    'closed',
    'archived',
] as const;
export type LmsClassroomStatus = (typeof lmsClassroomStatuses)[number];

export const lmsClassroomPositions = [
    'student',
    'observer',
    'assistant_teacher',
    'teacher',
    'supervisor',
    'class_monitor',
] as const;
export type LmsClassroomPosition = (typeof lmsClassroomPositions)[number];

export const lmsClassroomMemberStatuses = [
    'invited',
    'active',
    'suspended',
    'left',
    'removed',
] as const;
export type LmsClassroomMemberStatus =
    (typeof lmsClassroomMemberStatuses)[number];

export const lmsClassroomInvitationStatuses = [
    'pending',
    'accepted',
    'expired',
    'revoked',
] as const;
export type LmsClassroomInvitationStatus =
    (typeof lmsClassroomInvitationStatuses)[number];

export const lmsClassroomCourseStatuses = [
    'active',
    'closed',
    'archived',
] as const;
export type LmsClassroomCourseStatus =
    (typeof lmsClassroomCourseStatuses)[number];

export const lmsAssignmentSourceTypes = ['manual', 'quiz'] as const;
export type LmsAssignmentSourceType = (typeof lmsAssignmentSourceTypes)[number];

export const lmsLearningSourceTypes = [
    'lesson',
    'quiz',
    'classroom_course',
    'manual',
    'external',
] as const;
export type LmsLearningSourceType = (typeof lmsLearningSourceTypes)[number];

export const lmsAssignmentStatuses = [
    'draft',
    'published',
    'closed',
    'archived',
] as const;
export type LmsAssignmentStatus = (typeof lmsAssignmentStatuses)[number];

export const lmsSubmissionStatuses = [
    'draft',
    'submitted',
    'late',
    'returned',
    'resubmitted',
    'cancelled',
] as const;
export type LmsSubmissionStatus = (typeof lmsSubmissionStatuses)[number];

export const lmsAssignmentGradeStatuses = [
    'pending',
    'graded',
    'returned',
    'needs_revision',
] as const;
export type LmsAssignmentGradeStatus =
    (typeof lmsAssignmentGradeStatuses)[number];

export const lmsEnrollmentSourceTypes = ['classroom', 'direct'] as const;
export type LmsEnrollmentSourceType = (typeof lmsEnrollmentSourceTypes)[number];

export const lmsEnrollmentStatuses = [
    'active',
    'completed',
    'cancelled',
    'withdrawn',
] as const;
export type LmsEnrollmentStatus = (typeof lmsEnrollmentStatuses)[number];

export const lmsLessonAttemptStatuses = [
    'started',
    'completed',
    'cancelled',
] as const;
export type LmsLessonAttemptStatus = (typeof lmsLessonAttemptStatuses)[number];

export const lmsProgressStatuses = [
    'not_started',
    'in_progress',
    'completed',
] as const;
export type LmsProgressStatus = (typeof lmsProgressStatuses)[number];
