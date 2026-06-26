# 07_API-Inertia-Contract.md - LMS API / Inertia Contract

Project: LMS Rebuild  
Document Type: API and Inertia Contract  
Version: v1.0 Accepted Baseline
Status: Accepted
Created: 2026-05-19
Updated: 2026-05-21

---

## 1. Purpose

This document updates the LMS API/Inertia Contract for wireframe plan v0.2.

The main update is the addition of first-class student portal contracts:

- Student Portal / Onboarding
- Student Learning Runtime
- Student Assignment / Feedback / Progress

The project primarily uses Laravel + Inertia React.

---

## 2. General Contract Rules

- Every page must receive a `can` object.
- Backend authorization must enforce all sensitive actions.
- Student routes must support users where `users.company_id` is null.
- Student data must be scoped by classroom membership and learner ownership.
- List pages must support pagination and filters where appropriate.
- Form submissions must use validated Laravel Form Requests.
- Validation errors must map to field names.
- Routes should use `lms.` name prefix.
- Inertia page components should live under lowercase `resources/js/modules/lms/pages`.
- Management, organization, and teacher pages use the existing shadcn management shell.
- Student pages use the dedicated student shell and must not receive management/teacher navigation props.

---

## 3. Common Types

```ts
type Option = {
  label: string;
  value: string;
};

type LmsCommonProps = {
  auth: {
    user: {
      id: string;
      name: string;
      email: string;
      company_id?: string | null;
      roles?: string[];
      permissions?: string[];
    };
  };
  lms?: {
    currentCompanyId?: string | null;
    currentRoleSurface?: 'organization' | 'teacher' | 'student' | 'mixed';
    navigation?: LmsNavigationItem[];
  };
};

type LmsCanProps = Record<string, boolean> & {
  view?: boolean;
  create?: boolean;
  update?: boolean;
  publish?: boolean;
  archive?: boolean;
  delete?: boolean;
};
```

Every routable page receives a page-specific `can` object. Property names must describe user actions, not UI controls. Backend policy outcomes are authoritative; frontend `can` props only hide or disable actions.

---

## 4. Student Portal Contracts

### 4.1 Student Portal Home

```text
GET /lms/student
name: lms.student.home
page: resources/js/modules/lms/pages/student/home.tsx
wireframe: WF-LMS-STUDENT-001
```

```ts
type StudentHomeProps = {
  student: {
    id: string;
    name: string;
    email: string;
    profileCompleted: boolean;
  };
  summary: {
    activeClassCount: number;
    pendingAssignmentCount: number;
    overdueAssignmentCount: number;
    unreadFeedbackCount: number;
    unreadNotificationCount: number;
  };
  classes: StudentClassCard[];
  nextActions: StudentNextAction[];
  notifications: StudentNotificationCard[];
  can: {
    viewStudentPortal: boolean;
    updateLearningPreferences: boolean;
  };
};
```

### 4.2 My Classes

```text
GET /lms/student/classes
name: lms.student.classes.index
page: resources/js/modules/lms/pages/student/classes/index.tsx
wireframe: WF-LMS-STUDENT-004
```

```ts
type StudentClassesProps = {
  classes: Paginated<StudentClassRow>;
  filters: {
    keyword?: string;
    status?: 'active' | 'closed' | 'archived';
    organization_id?: string;
  };
  can: {
    viewClasses: boolean;
  };
};
```

### 4.3 Invitation Landing / Join Class

```text
GET /lms/invitations/{token}
POST /lms/invitations/{token}/accept
name: lms.invitations.show / lms.invitations.accept
wireframes:
- WF-LMS-STUDENT-006
- WF-LMS-STUDENT-007
- WF-LMS-STUDENT-008
- WF-LMS-STUDENT-009
```

```ts
type StudentInvitationProps = {
  invitation: {
    token: string;
    email: string;
    organizationName: string;
    classroomName: string;
    positionLabel: string;
    status: 'pending' | 'accepted' | 'expired' | 'revoked' | 'invalid';
    expiresAt?: string | null;
  };
  authState: 'guest' | 'authenticated';
  nextStep: 'login' | 'register' | 'accept' | 'error';
  can: {
    acceptInvitation: boolean;
  };
};
```

---

## 5. Student Learning Runtime Contracts

### 5.1 Student Learning Dashboard

```text
GET /lms/student
name: lms.student.home
page: resources/js/modules/lms/pages/student/home.tsx
wireframe: WF-LMS-LEARN-001
```

```ts
type StudentLearningDashboardProps = {
  continueLearning?: ContinueLearningItem | null;
  activeCourses: StudentCourseCard[];
  activeClasses: StudentClassCard[];
  progressSummary: {
    completedLessons: number;
    totalLessons: number;
    activeCourses: number;
    completionRate: number;
  };
  nextActions: StudentNextAction[];
  can: {
    viewLearningDashboard: boolean;
  };
};
```

### 5.2 Classroom Home for Student

```text
GET /lms/student/classes/{classroom}
name: lms.student.classes.show
page: resources/js/modules/lms/pages/student/classes/show.tsx
wireframe: WF-LMS-LEARN-003
```

```ts
type StudentClassroomHomeProps = {
  classroom: {
    id: string;
    name: string;
    organizationName: string;
    status: string;
  };
  membership: {
    position: string;
    status: string;
    joinedAt?: string | null;
  };
  curriculum: StudentClassroomCourseCard[];
  assignments: StudentAssignmentSummary[];
  progress: StudentClassProgress;
  can: {
    viewClassroom: boolean;
    viewCurriculum: boolean;
    viewAssignments: boolean;
  };
};
```

### 5.3 Course / Lesson / Quiz Runtime

```text
GET /lms/student/classes/{classroom}/courses/{course}
GET /lms/student/classes/{classroom}/lessons/{lesson}
POST /lms/student/classes/{classroom}/lessons/{lesson}/complete
GET /lms/student/classes/{classroom}/quizzes/{quiz}/attempt
PATCH /lms/student/quiz-attempts/{attempt}/answers
POST /lms/student/quiz-attempts/{attempt}/submit
GET /lms/student/quiz-attempts/{attempt}/result
```

Quiz runtime uses split draft-save and final-submit routes. The former legacy
`POST /lms/student/classes/{classroom}/quizzes/{quiz}/attempt` contract is not
used for final submission because answer autosave, stale-write protection, and
idempotent submit retries require an attempt-owned write target after start.

Key wireframes:

```text
WF-LMS-LEARN-005 to WF-LMS-LEARN-015
```

---

## 6. Student Assignment / Feedback / Progress Contracts

### 6.1 My Assignments

```text
GET /lms/student/assignments
name: lms.student.assignments.index
page: resources/js/modules/lms/pages/student/assignments/index.tsx
wireframe: WF-LMS-STUDENT-ASSIGN-001
```

```ts
type StudentAssignmentsProps = {
  assignments: Paginated<StudentAssignmentRow>;
  filters: {
    keyword?: string;
    classroom_id?: string;
    status?: 'pending' | 'submitted' | 'returned' | 'overdue' | 'closed';
    due?: 'today' | 'this_week' | 'overdue';
  };
  can: {
    viewAssignments: boolean;
  };
};
```

### 6.2 Assignment Detail / Submit / Draft

```text
GET /lms/student/assignments/{assignment}
POST /lms/student/assignments/{assignment}/draft
POST /lms/student/assignments/{assignment}/submit
POST /lms/student/assignments/{assignment}/resubmit
```

```ts
type StudentAssignmentDetailProps = {
  assignment: StudentAssignmentDetail;
  submission?: StudentSubmission | null;
  can: {
    viewAssignment: boolean;
    saveDraft: boolean;
    submit: boolean;
    resubmit: boolean;
  };
};

type StudentSubmitAssignmentPayload = {
  body_md?: string;
  file_ids?: string[];
  action: 'save_draft' | 'submit' | 'resubmit';
};
```

### 6.3 My Grades / Feedback

```text
GET /lms/student/feedback
GET /lms/student/feedback/{grade}
POST /lms/student/feedback/{grade}/read
```

```ts
type StudentFeedbackDetailProps = {
  grade: {
    id: string;
    assignmentId: string;
    score?: number | null;
    maxScore?: number | null;
    passed?: boolean | null;
    status: 'graded' | 'returned' | 'needs_revision';
    feedbackMd?: string | null;
    returnedAt?: string | null;
  };
  rubric?: StudentRubricResult | null;
  revisionRequest?: {
    required: boolean;
    dueAt?: string | null;
    message?: string | null;
  };
  can: {
    viewFeedback: boolean;
    markRead: boolean;
    startRevision: boolean;
  };
};
```

### 6.4 My Progress

```text
GET /lms/student/progress
GET /lms/student/progress/classes/{classroom}
GET /lms/student/progress/courses/{course}
GET /lms/student/activity
```

```ts
type StudentProgressProps = {
  overview: {
    activeClasses: number;
    activeCourses: number;
    completedLessons: number;
    totalLessons: number;
    completionRate: number;
    pendingAssignments: number;
    returnedFeedback: number;
  };
  byClass: StudentClassProgress[];
  byCourse: StudentCourseProgress[];
  activity: StudentLearningActivity[];
};
```

---

## 7. Teacher Dashboard Contracts

```text
GET /lms/teacher/dashboard
GET /lms/teacher/classes
GET /lms/teacher/classes/{classroom}/analytics
GET /lms/teacher/learners/{learner}
GET /lms/teacher/submissions/ungraded
GET /lms/teacher/assignments/overdue
```

Related wireframes:

```text
WF-LMS-TEACHER-DASH-001 to WF-LMS-TEACHER-DASH-012
```

---

## 7.1 Management Page Contract Baseline

Course, lesson, quiz, question bank, media, classroom, member, curriculum, assignment, and gradebook management pages follow the route inventory in `20_Route-Controller-Page-Inventory.md` and validation contract in `21_Validation-Form-Contract.md`.

Each management page must include:

- scoped resource/list props;
- filter/sort/pagination props for list pages;
- form defaults and option lists for create/edit pages;
- page-specific `can` props;
- flash/error behavior for redirects;
- empty/forbidden/error state props where applicable.

Write actions must not accept free-form lifecycle status changes. Lifecycle actions use dedicated routes/actions such as publish, archive, close, return feedback, complete lesson, or accept invitation.

---

## 8. Organization Reporting Contracts

Organization reporting is `Should` scope. Define and implement these contracts only if one or more organization reports are promoted.

```text
GET /lms/reports/organization
GET /lms/reports/organization/classes
GET /lms/reports/organization/courses
GET /lms/reports/organization/learners
GET /lms/reports/organization/assignments
GET /lms/reports/organization/engagement
POST /lms/reports/organization/export
```

Related wireframes:

```text
WF-LMS-ORG-REPORT-001 to WF-LMS-ORG-REPORT-011
```

---

## 9. Acceptance Criteria

- Student portal routes and props are explicitly defined.
- Student routes support users with `users.company_id = null`.
- Student data scope uses classroom membership and learner ownership.
- Teacher dashboard routes are separated from organization reports.
- Organization reports are company-scoped and permission-protected when promoted.
- API/Inertia contracts map to UI Sitemap v0.2 and Wireframe Batch v0.2.
- Page-specific `can` props mirror backend policy outcomes.
- Student shell props are separated from management/teacher shell props.
