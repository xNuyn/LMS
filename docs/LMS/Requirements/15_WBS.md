# 15_WBS.md - LMS Work Breakdown Structure

Project: LMS Rebuild  
Document Type: Work Breakdown Structure  
Version: v0.3 Task-Ready Draft  
Status: Draft for Review  
Created: 2026-05-19
Updated: 2026-05-20

---

## 1. Purpose

This document updates LMS WBS to align with the v0.2 wireframe batch structure and v0.3 pre-code readiness review.

The main change is that Student Portal, Student Learning Runtime, and Student Assignment/Feedback/Progress are separated into dedicated implementation groups.

The v0.3 change is that WBS entries are now organized so Product / Engineering can create implementation tasks with clear dependencies, deliverables, acceptance criteria, and test expectations.

---

## 2. WBS Group Mapping to Wireframe Batches

| WBS Group | Scope | Related Batch |
|---|---|---|
| WBS-00 | Design readiness / pre-code gate | Cross-cutting |
| WBS-01 | Foundation / Common LMS Patterns | Batch0-1 |
| WBS-02 | LMS Dashboard / Entry Points | Batch2 |
| WBS-03 | Course / Module / Lesson Authoring | Batch3 |
| WBS-04 | Quiz / Question Bank / Media Library | Batch4 |
| WBS-05 | Classroom Management | Batch5 |
| WBS-06 | Classroom Members / Positions / Invitation | Batch6 |
| WBS-07 | Classroom Curriculum / Attach Course | Batch7 |
| WBS-08 | Assignment Management / Teacher Operation | Batch8 |
| WBS-09 | Student Portal / Onboarding | Batch9 |
| WBS-10 | Student Learning Runtime | Batch10 |
| WBS-11 | Student Assignment / Feedback / Progress | Batch11 |
| WBS-12 | Engagement & Learning Support | Batch12 |
| WBS-13 | Teacher Dashboard / Class Analytics | Batch13 |
| WBS-14 | Organization Dashboard / Reporting | Batch14 |
| WBS-15 | Error / Edge States / Functional Flows | Batch15 |
| WBS-16 | Security / authorization / audit | Cross-cutting |
| WBS-17 | Deployment / operation | Cross-cutting |

---

## 3. Task Creation Standard

Each implementation task created from this WBS must include:

| Field | Required content |
|---|---|
| Task title | Action-oriented task name using WBS ID prefix |
| Scope | Exact route, page, model, policy, service, or document artifact |
| Dependencies | Previous WBS IDs or readiness documents that must be complete |
| Deliverables | Files, migrations, routes, pages, tests, docs, or generated files |
| Acceptance criteria | User/system behavior that proves the task is done |
| Test requirement | Minimum automated tests or verification commands |
| Out of scope | Items that must not be included in the task |

Task size rule:

- One task should normally fit within 0.5 to 2 engineering days.
- Split backend, frontend, and test tasks when they can be worked independently.
- Do not create implementation tasks from WBS rows marked `Pending decision`.
- Do not start a task if its ADR, permission, lifecycle, route, or data contract is unresolved.

UI layout rule:

- Management, content manager, organization admin, and teacher/operator screens must use the existing application shadcn-based management layout and shared shadcn component conventions.
- Student portal, invitation continuation, learning runtime, submission, feedback, progress, notes, and bookmarks screens must use a dedicated student-facing UI shell. This shell can reuse Tailwind CSS tokens/utilities and suitable shadcn primitives, but it must not expose the management/teacher navigation layout.
- Shared CSS/theme decisions must stay compatible with Tailwind CSS v4 and the existing design system.

## 4. Implementation Sequence

| Phase | WBS | Purpose | Can start when |
|---|---|---|---|
| Phase 0 | WBS-00 | Resolve documentation and design blockers | Immediately |
| Phase 1 | WBS-01, WBS-16 baseline | Module scaffold, routing, permissions, policies, tests | WBS-00 blockers for architecture/permissions are resolved |
| Phase 2 | WBS-03, WBS-04 baseline, WBS-05, WBS-06 | Core content, basic quiz/question bank/media, and classroom foundation | Phase 1 complete |
| Phase 3 | WBS-07, WBS-08, WBS-09 | Curriculum, assignments, student entry | Phase 2 complete |
| Phase 4 | WBS-10, WBS-11, WBS-13 | Student runtime, submissions, teacher dashboard | Phase 3 complete |
| Phase 5 | WBS-04 advanced, WBS-12, WBS-14 | Advanced quiz/question bank/media, engagement, organization reporting if promoted | Explicit promotion decision |
| Phase 6 | WBS-15, WBS-17 | Edge states, hardening, deployment, operations | Feature groups implemented |

## 5. WBS-00 Design Readiness Tasks

These tasks must be converted into Product / Engineering review tasks before implementation tickets are opened.

| WBS ID | Task | Depends on | Deliverables | Acceptance / Test |
|---|---|---|---|---|
| WBS-00.01 | Freeze MVP scope | `DESIGN_REVIEW.md` | Final MVP list for Must/Should/Could/Later | No priority conflict remains for MVP |
| WBS-00.02 | Accept or defer ready ADRs | ADR files | Updated ADR status and concrete pros/cons | All `Ready for Acceptance` ADRs are Accepted or Deferred with reason |
| WBS-00.03 | Finalize permission policy | `17_Permission-Policy-Spec.md` | Permission names, role mapping, classroom capabilities | No MVP `Optional` policy cells remain |
| WBS-00.04 | Finalize lifecycle states | `18_Lifecycle-State-Design.md` | Approved status enums and transitions | Each transition has allowed/denied behavior |
| WBS-00.05 | Finalize data dictionary | `19_Data-Dictionary-Migration-Plan.md` | Table columns, constraints, indexes, migration order | Migrations can be written without guessing |
| WBS-00.06 | Finalize route/controller/page inventory | `20_Route-Controller-Page-Inventory.md` | Route names, controllers, page names, page/component split | Wayfinder-compatible route inventory |
| WBS-00.07 | Finalize validation contracts | `21_Validation-Form-Contract.md` | Form Request payloads and rules | Every MVP write route has a form contract |
| WBS-00.08 | Finalize test matrix | `22_Test-Matrix.md` | Requirement-to-test mapping | Every Must requirement maps to tests |
| WBS-00.09 | Approve go/no-go checklist | `23_MVP-Readiness-Checklist.md` | Done/Deferred readiness checklist | No blocker remains Pending |

---

## 6. Detailed WBS by Batch

### WBS-01 - Foundation / Common LMS Patterns

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-01.01 | Setup LMS route groups and names | Must | `lms.*` routes |
| WBS-01.02 | Setup LMS frontend module folders | Must | `resources/js/modules/lms` |
| WBS-01.03 | Setup LMS shared management AppShell integration | Must | Existing shadcn-based management/teacher navigation shell |
| WBS-01.04 | Setup shared shadcn UI patterns | Must | DataTable, ConfirmDialog, StatusBadge, PermissionGate |
| WBS-01.05 | Setup LMS enums/status constants | Must | Shared status/type definitions |
| WBS-01.06 | Setup LMS test factories | Must | Base factories |
| WBS-01.07 | Setup permission-aware navigation | Must | Role/class/student-aware menu |
| WBS-01.08 | Setup dedicated student UI shell | Must | Student portal/runtime layout without management or teacher navigation |

### WBS-02 - LMS Dashboard / Entry Points

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-02.01 | Implement lMS Home / Role-based Landing | Must | LMS Home / Role-based Landing |
| WBS-02.02 | Implement organization LMS Overview Entry | Must | Organization LMS Overview Entry |
| WBS-02.03 | Implement teacher / Class Operator Entry | Must | Teacher / Class Operator Entry |
| WBS-02.04 | Implement student / Learner Entry | Must | Student / Learner Entry |
| WBS-02.05 | Implement recent Activity / Next Actions | Must | Recent Activity / Next Actions |
| WBS-02.06 | Implement notification / Reminder Summary | Must | Notification / Reminder Summary |
| WBS-02.07 | Implement empty LMS State for New Organization | Must | Empty LMS State for New Organization |
| WBS-02.08 | Implement mixed Role User Landing | Must | Mixed Role User Landing |
| WBS-02.09 | Add tests for LMS Dashboard / Entry Points | Must | Feature/policy tests |

### WBS-03 - Course / Module / Lesson Authoring

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-03.01 | Implement course List | Must | Course List |
| WBS-03.02 | Implement create Course | Must | Create Course |
| WBS-03.03 | Implement course Detail / Overview | Must | Course Detail / Overview |
| WBS-03.04 | Implement course Builder | Must | Course Builder |
| WBS-03.05 | Implement course Module Management | Must | Course Module Management |
| WBS-03.06 | Implement course Publish Checklist | Must | Course Publish Checklist |
| WBS-03.07 | Implement course Revision History | Must | Course Revision History |
| WBS-03.08 | Implement archive Course Confirmation | Must | Archive Course Confirmation |
| WBS-03.09 | Implement lesson List within Course | Must | Lesson List within Course |
| WBS-03.10 | Implement create / Edit Lesson | Must | Create / Edit Lesson |
| WBS-03.11 | Implement lesson Content Editor | Must | Lesson Content Editor |
| WBS-03.12 | Implement lesson Preview | Must | Lesson Preview |
| WBS-03.13 | Implement remaining Course / Module / Lesson Authoring states and screens | Must | 2 additional screens |
| WBS-03.14 | Add tests for Course / Module / Lesson Authoring | Must | Feature/policy tests |

### WBS-04 - Quiz / Question Bank / Media Library

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-04.01 | Implement quiz List | Must | Quiz List |
| WBS-04.02 | Implement create / Edit Quiz | Must | Create / Edit Quiz |
| WBS-04.03 | Implement quiz Builder | Must | Quiz Builder |
| WBS-04.04 | Implement quiz Settings | Must | Quiz Settings |
| WBS-04.05 | Implement quiz Preview | Must | Quiz Preview |
| WBS-04.06 | Implement quiz Publish / Version Confirmation | Must | Quiz Publish / Version Confirmation |
| WBS-04.07 | Implement question Bank List | Must | Question Bank List |
| WBS-04.08 | Implement create / Edit Question | Must | Create / Edit Question |
| WBS-04.09 | Implement question Detail / Version History | Must | Question Detail / Version History |
| WBS-04.10 | Implement question Taxonomy Management | Should | Question Taxonomy Management |
| WBS-04.11 | Implement question Import Draft Screen | Should | Question Import Draft Screen |
| WBS-04.12 | Implement media Library List / upload / select | Must | Media Library List, upload, select dialog, access error state |
| WBS-04.13 | Implement remaining Quiz / Question Bank / Media Library states and screens | Should | 4 additional screens |
| WBS-04.14 | Add tests for Quiz / Question Bank / Media Library baseline | Must | Feature/policy/validation tests for Must scope |

### WBS-05 - Classroom Management

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-05.01 | Implement classroom List | Must | Classroom List |
| WBS-05.02 | Implement create Classroom | Must | Create Classroom |
| WBS-05.03 | Implement classroom Detail / Overview | Must | Classroom Detail / Overview |
| WBS-05.04 | Implement classroom Settings | Must | Classroom Settings |
| WBS-05.05 | Implement archive / Close Classroom Confirmation | Must | Archive / Close Classroom Confirmation |
| WBS-05.06 | Implement classroom Calendar / Schedule Overview | Must | Classroom Calendar / Schedule Overview |
| WBS-05.07 | Implement classroom Activity Summary | Must | Classroom Activity Summary |
| WBS-05.08 | Implement classroom Status Change Confirmation | Must | Classroom Status Change Confirmation |
| WBS-05.09 | Add tests for Classroom Management | Must | Feature/policy tests |

### WBS-06 - Classroom Members / Positions / Invitation

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-06.01 | Implement classroom Member List | Must | Classroom Member List |
| WBS-06.02 | Implement add Existing User to Classroom | Must | Add Existing User to Classroom |
| WBS-06.03 | Implement invite Learner by Email | Must | Invite Learner by Email |
| WBS-06.04 | Implement invitation Pending / Accepted / Expired States | Must | Invitation Pending / Accepted / Expired States |
| WBS-06.05 | Implement edit Classroom Position | Must | Edit Classroom Position |
| WBS-06.06 | Implement remove Member Confirmation | Must | Remove Member Confirmation |
| WBS-06.07 | Implement suspend / Reactivate Member | Must | Suspend / Reactivate Member |
| WBS-06.08 | Implement bulk Invite Learners | Must | Bulk Invite Learners |
| WBS-06.09 | Implement classroom Position Explanation | Must | Classroom Position Explanation |
| WBS-06.10 | Implement accept Invitation Landing | Must | Accept Invitation Landing |
| WBS-06.11 | Implement register then Accept Invitation Flow | Must | Register then Accept Invitation Flow |
| WBS-06.12 | Implement invitation Error / Expired / Already Accepted | Must | Invitation Error / Expired / Already Accepted |
| WBS-06.13 | Implement remaining Classroom Members / Positions / Invitation states and screens | Must | 1 additional screens |
| WBS-06.14 | Add tests for Classroom Members / Positions / Invitation | Must | Feature/policy tests |

### WBS-07 - Classroom Curriculum / Attach Course

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-07.01 | Implement classroom Curriculum List | Must | Classroom Curriculum List |
| WBS-07.02 | Implement attach Course to Classroom | Must | Attach Course to Classroom |
| WBS-07.03 | Implement select Published Course Revision | Must | Select Published Course Revision |
| WBS-07.04 | Implement classroom Course Detail | Must | Classroom Course Detail |
| WBS-07.05 | Implement reorder Classroom Curriculum | Must | Reorder Classroom Curriculum |
| WBS-07.06 | Implement remove Course from Classroom Confirmation | Must | Remove Course from Classroom Confirmation |
| WBS-07.07 | Implement curriculum Availability Window | Must | Curriculum Availability Window |
| WBS-07.08 | Implement curriculum Learner Visibility Preview | Must | Curriculum Learner Visibility Preview |
| WBS-07.09 | Add tests for Classroom Curriculum / Attach Course | Must | Feature/policy tests |

### WBS-08 - Assignment Management / Teacher Operation

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-08.01 | Implement assignment List | Must | Assignment List |
| WBS-08.02 | Implement create Assignment | Must | Create Assignment |
| WBS-08.03 | Implement assignment Detail for Teacher | Must | Assignment Detail for Teacher |
| WBS-08.04 | Implement assignment Source Selector | Must | Assignment Source Selector |
| WBS-08.05 | Implement publish Assignment Confirmation | Must | Publish Assignment Confirmation |
| WBS-08.06 | Implement assignment Recipient Selector | Must | Assignment Recipient Selector |
| WBS-08.07 | Implement assignment Due Date / Late Policy | Must | Assignment Due Date / Late Policy |
| WBS-08.08 | Implement assignment Close / Reopen Confirmation | Must | Assignment Close / Reopen Confirmation |
| WBS-08.09 | Implement assignment Submission Status Overview | Must | Assignment Submission Status Overview |
| WBS-08.10 | Implement assignment Teacher Comments Panel | Must | Assignment Teacher Comments Panel |
| WBS-08.11 | Implement gradebook Overview | Must | Gradebook Overview |
| WBS-08.12 | Implement submission Review / Manual Grading | Must | Submission Review / Manual Grading |
| WBS-08.13 | Implement remaining Assignment Management / Teacher Operation states and screens | Must | 4 additional screens |
| WBS-08.14 | Add tests for Assignment Management / Teacher Operation | Must | Feature/policy tests |

### WBS-09 - Student Portal / Onboarding

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-09.01 | Implement student Portal Home | Must | Student Portal Home |
| WBS-09.02 | Implement first-time Student Welcome | Must | First-time Student Welcome |
| WBS-09.03 | Implement student Profile Completion Prompt | Must | Student Profile Completion Prompt |
| WBS-09.04 | Implement my Classes | Must | My Classes |
| WBS-09.05 | Implement joined Class Card / Status | Must | Joined Class Card / Status |
| WBS-09.06 | Implement class Invitation Landing | Must | Class Invitation Landing |
| WBS-09.07 | Implement register then Join Class | Must | Register then Join Class |
| WBS-09.08 | Implement join Class Success | Must | Join Class Success |
| WBS-09.09 | Implement invitation Expired / Invalid | Must | Invitation Expired / Invalid |
| WBS-09.10 | Implement no Classes Empty State | Must | No Classes Empty State |
| WBS-09.11 | Implement student Notification Center | Must | Student Notification Center |
| WBS-09.12 | Implement student Account / Learning Preferences | Must | Student Account / Learning Preferences |
| WBS-09.13 | Add tests for Student Portal / Onboarding | Must | Feature/policy tests |

### WBS-10 - Student Learning Runtime

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-10.01 | Implement student Learning Dashboard | Must | Student Learning Dashboard |
| WBS-10.02 | Implement continue Learning Section | Must | Continue Learning Section |
| WBS-10.03 | Implement classroom Home for Student | Must | Classroom Home for Student |
| WBS-10.04 | Implement classroom Curriculum for Student | Must | Classroom Curriculum for Student |
| WBS-10.05 | Implement course Runtime | Must | Course Runtime |
| WBS-10.06 | Implement course Outline / Progress Sidebar | Must | Course Outline / Progress Sidebar |
| WBS-10.07 | Implement lesson Runtime | Must | Lesson Runtime |
| WBS-10.08 | Implement text Lesson Viewer | Must | Text Lesson Viewer |
| WBS-10.09 | Implement embed / Video Lesson Viewer | Must | Embed / Video Lesson Viewer |
| WBS-10.10 | Implement quiz Runtime | Must | Quiz Runtime |
| WBS-10.11 | Implement quiz Result / Review | Must | Quiz Result / Review |
| WBS-10.12 | Implement mark Lesson Complete | Must | Mark Lesson Complete |
| WBS-10.13 | Implement locked / not available lesson state | Must | Locked / Not Available Lesson State |
| WBS-10.14 | Implement resume learning from last position | Must | Resume Learning From Last Position |
| WBS-10.15 | Implement student notes / bookmarks | Must | Student Notes / Bookmarks |
| WBS-10.16 | Add tests for Student Learning Runtime | Must | Feature/policy tests |

### WBS-11 - Student Assignment / Feedback / Progress

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-11.01 | Implement my Assignments | Must | My Assignments |
| WBS-11.02 | Implement assignment Detail for Student | Must | Assignment Detail for Student |
| WBS-11.03 | Implement save Draft Submission | Must | Save Draft Submission |
| WBS-11.04 | Implement submit Assignment | Must | Submit Assignment |
| WBS-11.05 | Implement submission Confirmation | Must | Submission Confirmation |
| WBS-11.06 | Implement submission Detail | Must | Submission Detail |
| WBS-11.07 | Implement resubmission Flow | Must | Resubmission Flow |
| WBS-11.08 | Implement assignment Closed / Deadline Passed | Must | Assignment Closed / Deadline Passed |
| WBS-11.09 | Implement submission History | Must | Submission History |
| WBS-11.10 | Implement my Grades / Feedback | Must | My Grades / Feedback |
| WBS-11.11 | Implement feedback Detail | Must | Feedback Detail |
| WBS-11.12 | Implement rubric Result View | Should | Rubric Result View |
| WBS-11.13 | Implement returned for revision state | Must | Returned for Revision |
| WBS-11.14 | Implement feedback read confirmation | Must | Feedback Read Confirmation |
| WBS-11.15 | Implement my progress overview | Must | My Progress Overview |
| WBS-11.16 | Implement progress by class | Must | Progress by Class |
| WBS-11.17 | Implement progress by course | Must | Progress by Course |
| WBS-11.18 | Implement learning activity history | Must | Learning Activity History |
| WBS-11.19 | Add tests for Student Assignment / Feedback / Progress | Must | Feature/policy tests |

### WBS-12 - Engagement & Learning Support

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-12.01 | Implement check-in List for Teacher | Should | Check-in List for Teacher |
| WBS-12.02 | Implement create Check-in | Should | Create Check-in |
| WBS-12.03 | Implement student Check-in Response | Should | Student Check-in Response |
| WBS-12.04 | Implement check-in Result Summary | Should | Check-in Result Summary |
| WBS-12.05 | Implement participation Summary | Should | Participation Summary |
| WBS-12.06 | Implement reminder Rule / Reminder List | Should | Reminder Rule / Reminder List |
| WBS-12.07 | Implement reminder History | Should | Reminder History |
| WBS-12.08 | Implement student Reminder Card | Should | Student Reminder Card |
| WBS-12.09 | Implement feedback Template List | Should | Feedback Template List |
| WBS-12.10 | Implement use Feedback Template Dialog | Should | Use Feedback Template Dialog |
| WBS-12.11 | Implement student Next Action Suggestions | Should | Student Next Action Suggestions |
| WBS-12.12 | Implement learner Attention List | Should | Learner Attention List |
| WBS-12.13 | Implement remaining Engagement & Learning Support states and screens | Should | 2 additional screens |
| WBS-12.14 | Add tests for Engagement & Learning Support | Should | Feature/policy tests |

### WBS-13 - Teacher Dashboard / Class Analytics

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-13.01 | Implement teacher Dashboard | Must | Teacher Dashboard |
| WBS-13.02 | Implement my Teaching Classes | Must | My Teaching Classes |
| WBS-13.03 | Implement class Activity Dashboard | Must | Class Activity Dashboard |
| WBS-13.04 | Implement learner Progress Table | Must | Learner Progress Table |
| WBS-13.05 | Implement learner Progress Drilldown | Must | Learner Progress Drilldown |
| WBS-13.06 | Implement assignment / Submission Report | Must | Assignment / Submission Report |
| WBS-13.07 | Implement ungraded Submission Queue | Must | Ungraded Submission Queue |
| WBS-13.08 | Implement overdue Assignment Monitor | Must | Overdue Assignment Monitor |
| WBS-13.09 | Implement engagement / Participation Report | Should | Engagement / Participation Report |
| WBS-13.10 | Implement learner Attention List | Should | Learner Attention List |
| WBS-13.11 | Implement teacher Reminder Action | Should | Teacher Reminder Action |
| WBS-13.12 | Implement teacher Dashboard Empty State | Must | Teacher Dashboard Empty State |
| WBS-13.13 | Add tests for Teacher Dashboard / Class Analytics | Must | Feature/policy tests |

### WBS-14 - Organization Dashboard / Reporting

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-14.01 | Implement organization Dashboard | Should | Organization Dashboard |
| WBS-14.02 | Implement class Comparison Report | Should | Class Comparison Report |
| WBS-14.03 | Implement course Effectiveness Report | Should | Course Effectiveness Report |
| WBS-14.04 | Implement learner Organization-wide Report | Should | Learner Organization-wide Report |
| WBS-14.05 | Implement assignment / Submission Organization Report | Should | Assignment / Submission Organization Report |
| WBS-14.06 | Implement engagement Organization Report | Should | Engagement Organization Report |
| WBS-14.07 | Implement content Usage Report | Should | Content Usage Report |
| WBS-14.08 | Implement report Filter Panel | Should | Report Filter Panel |
| WBS-14.09 | Implement report Export Confirmation | Should | Report Export Confirmation |
| WBS-14.10 | Implement report Empty / No Data State | Should | Report Empty / No Data State |
| WBS-14.11 | Implement report Permission Denied State | Should | Report Permission Denied State |
| WBS-14.12 | Add tests for Organization Dashboard / Reporting | Should | Feature/policy tests |

### WBS-15 - Error / Edge States / Functional Flows

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-15.01 | Implement 403 Forbidden | Must | 403 Forbidden |
| WBS-15.02 | Implement 404 Not Found | Must | 404 Not Found |
| WBS-15.03 | Implement classroom Access Denied | Must | Classroom Access Denied |
| WBS-15.04 | Implement course Not Published | Must | Course Not Published |
| WBS-15.05 | Implement assignment Closed | Must | Assignment Closed |
| WBS-15.06 | Implement submission Deadline Passed | Must | Submission Deadline Passed |
| WBS-15.07 | Implement invitation Expired | Must | Invitation Expired |
| WBS-15.08 | Implement organization Scope Conflict | Must | Organization Scope Conflict |
| WBS-15.09 | Implement empty State Patterns | Must | Empty State Patterns |
| WBS-15.10 | Implement processing / Success / Failure States | Must | Processing / Success / Failure States |
| WBS-15.11 | Implement student Has No Class State | Must | Student Has No Class State |
| WBS-15.12 | Implement student Content Locked State | Must | Student Content Locked State |
| WBS-15.13 | Implement remaining Error / Edge States / Functional Flows states and screens | Must | 15 additional screens |
| WBS-15.14 | Add tests for Error / Edge States / Functional Flows | Must | Feature/policy tests |

## 7. WBS-16 Security / Authorization / Audit

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-16.01 | Implement organization content policies | Must | Course/quiz/media policies |
| WBS-16.02 | Implement classroom policies | Must | Classroom/member/curriculum policies |
| WBS-16.03 | Implement assignment/grade policies | Must | Assignment/grade access |
| WBS-16.04 | Implement student ownership policies | Must | Student portal data safety |
| WBS-16.05 | Implement invitation token security | Must | Secure invite |
| WBS-16.06 | Implement media access protection | Must | Secure media |
| WBS-16.07 | Implement audit events | Should | Audit integration |
| WBS-16.08 | Add policy/security tests | Must | Security coverage |

---

## 8. WBS-17 Deployment / Operation

| WBS ID | Task | Priority | Expected Output |
|---|---|---|---|
| WBS-17.01 | Prepare LMS migration deployment | Must | Deployment steps |
| WBS-17.02 | Prepare LMS seeders | Must | Defaults |
| WBS-17.03 | Configure queues/scheduler for LMS | Should | Worker/scheduler setup |
| WBS-17.04 | Prepare LMS smoke test checklist | Must | Smoke checklist |
| WBS-17.05 | Prepare LMS rollback plan | Must | Rollback notes |
| WBS-17.06 | Update operation runbook for student flows | Must | Runbook update |

---

## 9. Task-Ready Backlog Packages

Use these package rows to create concrete tasks in the tracker. Existing section 6 remains the scope map; this section adds dependency and completion rules.

### 9.1 Foundation Packages

| Package ID | Task title | Depends on | Deliverables | Acceptance / Test |
|---|---|---|---|---|
| WBS-01.P01 | Scaffold LMS backend module | WBS-00.05 | `modules/lms` provider, routes, base namespaces, composer autoload | Architecture test passes for module path |
| WBS-01.P02 | Register LMS provider and route prefix | WBS-01.P01 | `LMSServiceProvider`, `/lms`, `lms.` route names | `php artisan route:list --name=lms` shows expected routes |
| WBS-01.P03 | Add LMS frontend module resolver | WBS-00.06 | `resources/js/modules/lms/pages`, Inertia resolver update | A smoke LMS page resolves without Vite page error |
| WBS-01.P04 | Add management/teacher LMS navigation and module hub entry | WBS-01.P02, WBS-01.P03 | Module registry entry, sidebar items, route mapping in existing shadcn management layout | Navigation hides unauthorized LMS actions |
| WBS-01.P05 | Add shared shadcn LMS UI primitives | WBS-01.P03 | Permission gate, status badge, empty/error state, filter/table wrappers using existing shadcn conventions | Components used by first LMS management page |
| WBS-01.P06 | Add LMS enums and TypeScript types | WBS-00.04 | PHP enums and TS status/type definitions | PHP and TS enum values match lifecycle doc |
| WBS-01.P07 | Add LMS factory and test baseline | WBS-00.05 | Base factories, Pest helpers, architecture test | `php artisan test --compact --filter=LMSStructureTest` passes |
| WBS-01.P08 | Generate and verify Wayfinder routes | WBS-01.P02 | Updated `resources/js/actions` / `resources/js/routes` | Frontend imports generated helpers, no hardcoded LMS URLs |
| WBS-01.P09 | Define dedicated student UI shell | WBS-01.P03, WBS-01.P05 | Student-facing shell, navigation boundaries, responsive layout, Tailwind/shadcn reuse rules | Student screens do not expose management/teacher navigation |

### 9.2 Course / Lesson Packages

| Package ID | Task title | Depends on | Deliverables | Acceptance / Test |
|---|---|---|---|---|
| WBS-03.P01 | Create course and lesson migrations/models | WBS-00.05, WBS-01.P01 | Course/module/lesson/revision/content migrations, models, factories | Migration and factory tests pass |
| WBS-03.P02 | Implement course policies and permissions | WBS-00.03, WBS-03.P01 | Course policy, permission checks, `can` contract | Cross-company and unauthorized tests pass |
| WBS-03.P03 | Implement course list/detail backend | WBS-03.P02 | Controller, requests, resource/service, Inertia props | Feature test covers list scope and detail access |
| WBS-03.P04 | Implement course create/update/archive | WBS-03.P03, WBS-00.07 | Form Requests, mutation service, redirects/flash | Validation and lifecycle tests pass |
| WBS-03.P05 | Implement course pages | WBS-03.P03, WBS-03.P04 | Index/create/edit/show pages using Wayfinder | `pnpm types:check` and page prop tests pass |
| WBS-03.P06 | Implement module and lesson management | WBS-03.P01, WBS-03.P02 | Lesson routes, requests, services, pages | Lesson type validation and ordering tests pass |
| WBS-03.P07 | Implement course publish revision flow | WBS-00.04, WBS-03.P06 | Publish action, immutable snapshot, revision history UI | Active classroom cannot consume mutable draft |
| WBS-03.P08 | Complete course authoring test suite | WBS-03.P03..P07 | Feature, policy, validation, Inertia tests | `CourseManagementTest` passes |

### 9.2.1 Quiz / Question Bank / Media Packages

| Package ID | Task title | Depends on | Deliverables | Acceptance / Test |
|---|---|---|---|---|
| WBS-04.P01 | Create assessment, question bank, and media models | WBS-00.05, WBS-01.P01 | Quiz, question, version, setting, item, media models/factories aligned to migrations | Migration, relationship, and factory tests pass |
| WBS-04.P02 | Implement quiz policies and validation contracts | WBS-00.03, WBS-00.07, WBS-04.P01 | Quiz policies, Form Requests, `can` prop rules | Unauthorized and cross-company quiz tests pass |
| WBS-04.P03 | Implement quiz CRUD, settings, and preview backend | WBS-04.P02 | Controllers, services, Inertia props, settings validation | Quiz create/edit/settings/preview feature tests pass |
| WBS-04.P04 | Implement quiz publish and version snapshot flow | WBS-04.P03, WBS-00.04 | Publish action, immutable quiz version snapshot, publish confirmation UI | Published quiz version remains immutable after quiz edits |
| WBS-04.P05 | Implement question bank CRUD and taxonomy selectors | WBS-04.P01, WBS-04.P02 | Question list/create/edit/detail props, master taxonomy selectors/filters | Question CRUD, metadata, and taxonomy selector tests pass |
| WBS-04.P06 | Implement question detail and version history | WBS-04.P05 | Question detail page, version list/snapshot display, policy checks | Version history is visible only to authorized content users |
| WBS-04.P07 | Implement media upload/select/access baseline | WBS-04.P01, WBS-00.07, WBS-16.06 | Media list/upload/select dialog/access error state | Upload validation, attach/select, and protected access tests pass |
| WBS-04.P08 | Complete assessment and media test suite | WBS-04.P02..P07 | Feature, policy, validation, Inertia contract tests | `QuizQuestionBankTest` and `MediaLibraryTest` pass |

### 9.3 Classroom / Member / Curriculum Packages

| Package ID | Task title | Depends on | Deliverables | Acceptance / Test |
|---|---|---|---|---|
| WBS-05.P01 | Create classroom migrations/models | WBS-00.05 | Classroom/member/invitation migrations, models, factories | Migration and relationship tests pass |
| WBS-05.P02 | Implement classroom policies | WBS-00.03, WBS-05.P01 | Classroom policy and classroom position checks | Company scope and member access tests pass |
| WBS-05.P03 | Implement classroom CRUD and lifecycle | WBS-05.P02, WBS-00.04 | Routes, controllers, forms, pages | Draft/active/closed/archived transitions tested |
| WBS-06.P01 | Implement member management | WBS-05.P03 | Add existing user, change position, suspend/reactivate/remove | Duplicate active member and position tests pass |
| WBS-06.P02 | Implement invitation token flow | WBS-00.06, WBS-06.P01 | Invite, token hash, landing, accept, expire/revoke | Guest/auth/register token tests pass |
| WBS-06.P03 | Implement classroom member UI | WBS-06.P01, WBS-06.P02 | Member list, invite dialog, status states | Page/component split follows route inventory |
| WBS-07.P01 | Create classroom curriculum model | WBS-03.P07, WBS-05.P03 | `lms_classroom_courses`, model, factory | Only published revisions attach |
| WBS-07.P02 | Implement attach/reorder/remove curriculum | WBS-07.P01 | Routes, services, pages, availability windows | Snapshot, ordering, visibility tests pass |

### 9.4 Assignment / Gradebook / Student Packages

| Package ID | Task title | Depends on | Deliverables | Acceptance / Test |
|---|---|---|---|---|
| WBS-08.P01 | Create assignment/submission/grade migrations/models | WBS-00.05, WBS-05.P03 | Assignment, submission, file, grade models/factories | Migration and factory tests pass |
| WBS-08.P02 | Implement assignment policies and forms | WBS-00.03, WBS-00.07, WBS-08.P01 | Assignment Form Requests, policy, services | Unauthorized teacher/student denied |
| WBS-08.P03 | Implement teacher assignment management | WBS-08.P02 | Assignment list/create/detail/publish/close UI | Assignment lifecycle tests pass |
| WBS-08.P04 | Implement gradebook and feedback return | WBS-08.P01, WBS-08.P02 | Gradebook pages, review flow, return feedback | Learners cannot set official grade |
| WBS-09.P01 | Implement student-safe layout and home | WBS-01.P09, WBS-00.03 | Dedicated student shell, home props, no org admin/teacher menu | User with `company_id = null` can view own student portal |
| WBS-09.P02 | Implement student classes and invitation redirects | WBS-06.P02, WBS-09.P01 | My Classes, join success/error states | Multi-organization class list scoped by membership |
| WBS-10.P01 | Implement learning runtime data model | WBS-07.P02, WBS-09.P02 | Enrollment/attempt/progress models and services | Active membership required for runtime |
| WBS-10.P02 | Implement course/lesson runtime pages | WBS-10.P01, WBS-01.P09 | Student-specific course, lesson, locked state, resume position, complete action | Completion updates progress without management layout exposure |
| WBS-10.P03 | Implement learner notes and bookmarks | WBS-10.P02 | Learner-owned private note/bookmark UI, routes, validation, policies | Learner can create/update/delete only own notes/bookmarks in allowed runtime context |
| WBS-11.P01 | Implement student assignment submission | WBS-08.P03, WBS-09.P02 | Assignment detail, draft, submit, resubmit flows | Learner ownership and lifecycle tests pass |
| WBS-11.P02 | Implement student feedback and progress | WBS-08.P04, WBS-10.P02 | Feedback list/detail, progress overview, activity | Student cannot view another learner's feedback |
| WBS-11.P03 | Complete student runtime test suite | WBS-10.P03, WBS-11.P02 | Feature tests for learning runtime, notes/bookmarks, assignment submission, feedback, progress | Student runtime regression suite passes |
| WBS-13.P01 | Implement teacher dashboard MVP | WBS-08.P04, WBS-10.P02 | Teacher dashboard, class analytics, ungraded queue | Teacher sees only allowed classroom data |
| WBS-13.P02 | Complete teacher dashboard tests | WBS-13.P01 | Analytics, empty state, ungraded queue, and authorization regression tests | Teacher dashboard tests pass and deny unauthorized class data |

### 9.5 Conditional MVP Packages

These packages require explicit MVP approval before task creation.

| Package ID | Scope | Decision needed | Default status |
|---|---|---|---|
| WBS-04.C01 | Advanced quiz/question bank UI | Promote question import, advanced taxonomy management UI, and advanced version comparison workflows? | Default deferred |
| WBS-04.C02 | Media library full management | Promote advanced usage tracking and media detail workflows? | Default deferred |
| WBS-08.C01 | Rubric scoring | Promote rubric scoring into MVP? | Default deferred |
| WBS-12.C01 | Engagement check-ins/reminders | Promote engagement into MVP? | Default deferred |
| WBS-14.C01 | Organization reporting | Promote specific org reports into MVP Must? | Default deferred |

### 9.6 Hardening / Operations Packages

| Package ID | Task title | Depends on | Deliverables | Acceptance / Test |
|---|---|---|---|---|
| WBS-15.P01 | Implement reusable forbidden/not-found/locked states | WBS-01.P05 | State components and route/page handling | Safe errors do not leak resource existence |
| WBS-15.P02 | Implement empty/loading/processing/success states | Feature page packages | Shared states used across MVP pages | No page lacks empty/loading/error state |
| WBS-16.P01 | Complete policy/security regression suite | Feature packages | Cross-company, member, learner ownership, token tests | `AuthorizationPolicyTest` passes |
| WBS-16.P02 | Add LMS audit events | Accepted audit scope | Audit wrapper and event calls for high-risk actions | Audit assertions for publish, invite, grade, archive |
| WBS-17.P01 | Prepare migration deployment and rollback notes | WBS-03/05/08 migrations | Deployment checklist, rollback notes | Operation docs have exact commands |
| WBS-17.P02 | Prepare smoke test checklist | MVP feature packages | Browser/manual smoke checklist and test filters | Smoke steps cover org, teacher, student flows |
| WBS-17.P03 | Configure queues/scheduler if used | Approved jobs | Jobs, queue names, scheduler, failure handling | Queue smoke test passes if jobs exist |
| WBS-17.P04 | Final MVP regression and build verification | All MVP packages | Formatter, backend test suite, frontend lint/type/build, workflow verification, handoff notes | Release verification passes or blockers are documented |

## 10. Task Creation Checklist

Before creating a tracker task from this WBS, verify:

- The package has no `Pending decision`.
- Related ADR status is Accepted or explicitly Deferred.
- Related route/page/data/validation contract exists.
- The task has one primary ownership area: backend, frontend, test, docs, or operations.
- The task has at least one automated test or verification command.
- The task does not include unrelated refactors or dependency changes.

## 11. Acceptance Criteria

- WBS is aligned to Wireframe Batch v0.2.
- Student portal implementation is separated from teacher and organization workflows.
- Student access, learning runtime, assignment, feedback, and progress have dedicated tasks.
- Teacher dashboard and organization reporting are separated.
- Security and deployment are cross-cutting groups.
- WBS includes task-ready package rows with dependencies, deliverables, and test expectations.
- Pending product/architecture decisions are clearly blocked from implementation task creation.
