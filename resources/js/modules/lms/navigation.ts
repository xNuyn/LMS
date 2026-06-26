import {
    IconAlertTriangle,
    IconBellRinging,
    IconBook2,
    IconBuilding,
    IconChalkboard,
    IconClipboardCheck,
    IconDashboard,
    IconFileCertificate,
    IconFileImport,
    IconLibraryPhoto,
    IconQuestionMark,
    IconReportAnalytics,
    IconSchool,
    IconSquareRoundedPlus,
    IconTags,
} from '@tabler/icons-react';

import { dashboard as lmsDashboard } from '@/routes/lms';
import {
    create as lmsClassroomsCreate,
    index as lmsClassroomsIndex,
} from '@/routes/lms/classrooms';
import {
    create as lmsCoursesCreate,
    index as lmsCoursesIndex,
} from '@/routes/lms/courses';
import { index as lmsEngagementIndex } from '@/routes/lms/engagement';
import {
    create as lmsFlashcardsCreate,
    index as lmsFlashcardsIndex,
} from '@/routes/lms/flashcards';
import { index as lmsMediaIndex } from '@/routes/lms/media';
import {
    create as lmsQuestionBankCreate,
    importMethod as lmsQuestionBankImport,
    index as lmsQuestionBankIndex,
    taxonomy as lmsQuestionBankTaxonomy,
} from '@/routes/lms/question-bank';
import {
    create as lmsQuizzesCreate,
    index as lmsQuizzesIndex,
} from '@/routes/lms/quizzes';
import { index as lmsOrganizationReportsIndex } from '@/routes/lms/reports/organization';
import { dashboard as lmsTeacherDashboard } from '@/routes/lms/teacher';
import { overdue as lmsTeacherOverdueAssignments } from '@/routes/lms/teacher/assignments';
import { index as lmsTeacherClasses } from '@/routes/lms/teacher/classes';
import { ungraded as lmsTeacherUngradedSubmissions } from '@/routes/lms/teacher/submissions';
import type { SidebarNavigation } from '@/shared/navigation/sidebar';

const teachingOperationalRoles = ['staff'];

export const lmsSidebarNavigation: SidebarNavigation = {
    main: [
        {
            key: 'lms-dashboard',
            title: 'LMS Dashboard',
            translationKey: 'common.navigation.lms_dashboard',
            href: lmsDashboard(),
            icon: IconDashboard,
            activeUrls: [lmsDashboard.url()],
            permission: 'lms.dashboard.view',
            isEnabled: true,
        },
    ],
    groups: [
        {
            key: 'lms-content',
            title: 'Content',
            translationKey: 'common.navigation.lms_content',
            items: [
                {
                    key: 'lms-courses',
                    title: 'Courses',
                    translationKey: 'common.navigation.lms_courses',
                    href: lmsCoursesIndex(),
                    icon: IconBook2,
                    activeUrls: [lmsCoursesIndex.url()],
                    permission: 'lms.content.view',
                    isEnabled: true,
                },
                {
                    key: 'lms-courses-create',
                    title: 'Create Course',
                    translationKey: 'common.navigation.lms_courses_create',
                    href: lmsCoursesCreate(),
                    icon: IconSquareRoundedPlus,
                    permission: 'lms.content.create',
                    isEnabled: true,
                },
                {
                    key: 'lms-media',
                    title: 'Media Library',
                    translationKey: 'common.navigation.lms_media_library',
                    href: lmsMediaIndex(),
                    icon: IconLibraryPhoto,
                    activeUrls: [lmsMediaIndex.url()],
                    permissionsAny: ['lms.content.view', 'lms.media.manage'],
                    isEnabled: true,
                },
            ],
        },
        {
            key: 'lms-classrooms',
            title: 'Classrooms',
            translationKey: 'common.navigation.lms_classrooms',
            items: [
                {
                    key: 'lms-classrooms',
                    title: 'Classrooms',
                    translationKey: 'common.navigation.lms_classrooms',
                    href: lmsClassroomsIndex(),
                    icon: IconChalkboard,
                    permission: 'lms.classroom.view',
                    isEnabled: true,
                },
                {
                    key: 'lms-classrooms-create',
                    title: 'Create Classroom',
                    translationKey: 'common.navigation.lms_classrooms_create',
                    href: lmsClassroomsCreate(),
                    icon: IconSquareRoundedPlus,
                    permission: 'lms.classroom.create',
                    isEnabled: true,
                },
            ],
        },
        {
            key: 'lms-assessment',
            title: 'Assessment',
            translationKey: 'common.navigation.lms_assessment',
            items: [
                {
                    key: 'lms-quizzes',
                    title: 'Quizzes',
                    translationKey: 'common.navigation.lms_quizzes',
                    href: lmsQuizzesIndex(),
                    icon: IconFileCertificate,
                    activeUrls: [lmsQuizzesIndex.url()],
                    permission: 'lms.content.view',
                    isEnabled: true,
                },
                {
                    key: 'lms-quizzes-create',
                    title: 'Create Quiz',
                    translationKey: 'common.navigation.lms_quizzes_create',
                    href: lmsQuizzesCreate(),
                    icon: IconSquareRoundedPlus,
                    permission: 'lms.content.create',
                    isEnabled: true,
                },
                {
                    key: 'lms-question-bank',
                    title: 'Question Bank',
                    translationKey: 'common.navigation.lms_question_bank',
                    href: lmsQuestionBankIndex(),
                    icon: IconQuestionMark,
                    activeUrls: [lmsQuestionBankIndex.url()],
                    permission: 'lms.content.view',
                    isEnabled: true,
                },
                {
                    key: 'lms-flashcards',
                    title: 'Flashcard Deck Library',
                    translationKey: 'common.navigation.lms_flashcards',
                    href: lmsFlashcardsIndex(),
                    icon: IconTags,
                    activeUrls: [lmsFlashcardsIndex.url()],
                    permission: 'lms.content.view',
                    isEnabled: true,
                },
                {
                    key: 'lms-flashcards-create',
                    title: 'Create Flashcard Deck',
                    translationKey: 'common.navigation.lms_flashcards_create',
                    href: lmsFlashcardsCreate(),
                    icon: IconSquareRoundedPlus,
                    permission: 'lms.content.create',
                    isEnabled: true,
                },
                {
                    key: 'lms-question-bank-create',
                    title: 'Create Question',
                    translationKey:
                        'common.navigation.lms_question_bank_create',
                    href: lmsQuestionBankCreate(),
                    icon: IconSquareRoundedPlus,
                    permission: 'lms.content.create',
                    isEnabled: true,
                },
                {
                    key: 'lms-question-bank-import',
                    title: 'Question Import',
                    translationKey: 'common.navigation.lms_question_import',
                    href: lmsQuestionBankImport(),
                    icon: IconFileImport,
                    permission: 'lms.content.create',
                    isEnabled: true,
                },
                {
                    key: 'lms-question-bank-taxonomy',
                    title: 'Question Taxonomy',
                    translationKey: 'common.navigation.lms_question_taxonomy',
                    href: lmsQuestionBankTaxonomy(),
                    icon: IconTags,
                    permission: 'lms.content.update',
                    isEnabled: true,
                },
            ],
        },
        {
            key: 'lms-teaching',
            title: 'Teaching',
            translationKey: 'common.navigation.lms_teaching',
            items: [
                {
                    key: 'lms-reports',
                    title: 'Teacher Dashboard',
                    translationKey: 'common.navigation.lms_teacher_dashboard',
                    href: lmsTeacherDashboard(),
                    icon: IconReportAnalytics,
                    permission: 'lms.report.teacher.view',
                    rolesAny: teachingOperationalRoles,
                    isEnabled: true,
                },
                {
                    key: 'lms-teacher-classes',
                    title: 'Teacher Classes',
                    translationKey: 'common.navigation.lms_teacher_classes',
                    href: lmsTeacherClasses(),
                    icon: IconSchool,
                    permission: 'lms.report.teacher.view',
                    rolesAny: teachingOperationalRoles,
                    isEnabled: true,
                },
                {
                    key: 'lms-ungraded-submissions',
                    title: 'Ungraded Submissions',
                    translationKey:
                        'common.navigation.lms_ungraded_submissions',
                    href: lmsTeacherUngradedSubmissions(),
                    icon: IconClipboardCheck,
                    permission: 'lms.report.teacher.view',
                    rolesAny: teachingOperationalRoles,
                    isEnabled: true,
                },
                {
                    key: 'lms-overdue-assignments',
                    title: 'Overdue Assignments',
                    translationKey: 'common.navigation.lms_overdue_assignments',
                    href: lmsTeacherOverdueAssignments(),
                    icon: IconAlertTriangle,
                    permission: 'lms.report.teacher.view',
                    rolesAny: teachingOperationalRoles,
                    isEnabled: true,
                },
                {
                    key: 'lms-engagement',
                    title: 'Engagement',
                    translationKey: 'common.navigation.lms_engagement',
                    href: lmsEngagementIndex(),
                    icon: IconBellRinging,
                    permissionsAny: [
                        'lms.report.teacher.view',
                        'lms.grade.manage',
                    ],
                    isEnabled: true,
                },
                {
                    key: 'lms-organization-reports',
                    title: 'Organization Reports',
                    translationKey:
                        'common.navigation.lms_organization_reports',
                    href: lmsOrganizationReportsIndex(),
                    icon: IconBuilding,
                    permission: 'lms.report.organization.view',
                    isEnabled: true,
                },
            ],
        },
    ],
};
