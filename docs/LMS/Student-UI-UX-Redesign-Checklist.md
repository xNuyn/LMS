# Student UI/UX Redesign Checklist

Project: LMS Rebuild  
Document Type: Student Experience Design System and Implementation Checklist  
Version: v0.1 Draft  
Status: Ready for Implementation Planning  
Created: 2026-05-23

---

## 1. Purpose

This document is the implementation guardrail for redesigning the learner-facing LMS screens.

Use it before and during implementation so the team does not miss layout, component, motion, responsive, accessibility, i18n, date formatting, and verification requirements.

## 2. Scope

Redesign these learner-facing Inertia pages:

| Area | Route | Current page |
|---|---|---|
| Student home | `/lms/student` | `resources/js/modules/lms/pages/student/home.tsx` |
| My classes | `/lms/student/classes` | `resources/js/modules/lms/pages/student/classes/index.tsx` |
| Class detail | `/lms/student/classes/{classroom}` | `resources/js/modules/lms/pages/student/classes/show.tsx` |
| Course runtime | `/lms/student/classes/{classroom}/courses/{course}` | `resources/js/modules/lms/pages/student/learning/course.tsx` |
| Lesson runtime | `/lms/student/classes/{classroom}/lessons/{lesson}` | `resources/js/modules/lms/pages/student/learning/lesson.tsx` |
| Assignment list | `/lms/student/assignments` | `resources/js/modules/lms/pages/student/assignments/index.tsx` |
| Assignment detail | `/lms/student/assignments/{assignment}` | `resources/js/modules/lms/pages/student/assignments/show.tsx` |
| Feedback list | `/lms/student/feedback` | `resources/js/modules/lms/pages/student/feedback/index.tsx` |
| Feedback detail | `/lms/student/feedback/{grade}` | `resources/js/modules/lms/pages/student/feedback/show.tsx` |
| Progress | `/lms/student/progress` | `resources/js/modules/lms/pages/student/progress/index.tsx` |

Shared shell:

| Area | File |
|---|---|
| Student layout | `resources/js/modules/lms/layouts/student-layout.tsx` |
| Student translations | `modules/lms/lang/{en,ja,vi}/student/**` |
| Base CSS entry | `resources/css/app.css` |
| Proposed scoped CSS | `resources/css/lms-student.css` |

## 3. Non-Goals

- Do not redesign LMS admin, teacher, classroom management, content management, auth, or Core layouts in this pass.
- Do not change backend learning logic unless a prop is clearly missing for an agreed UI state.
- Do not add new frontend dependencies without approval.
- Do not replace shadcn UI primitives. Extend the learner experience around them.
- Do not change global shadcn theme tokens for the whole app. Student-specific styling must be scoped.

## 4. Design Principles

- Learner-first: prioritize clarity, calm progress, next action, and readable lesson content.
- Friendly but serious: softer than admin screens, still suitable for repeated study use.
- Clear learning rhythm: every screen should answer "where am I?", "what is next?", and "what changed?".
- Low cognitive load: avoid dense management-dashboard patterns in student pages.
- Mobile-first runtime: lesson, assignment, feedback, and progress must be comfortable on phone screens.
- Accessible motion: animation should improve orientation, never block usage.
- Internationalized by default: Vietnamese, English, and Japanese labels and dates must fit.

## 5. Visual System Decisions

Use Tailwind CSS and shadcn UI as the base. Add a scoped learner layer:

- [x] Create `resources/css/lms-student.css`.
- [x] Import it from `resources/css/app.css`.
- [x] Add `.student-shell` to the student layout root.
- [x] Scope all custom learner CSS under `.student-shell`.
- [x] Keep global `:root`, `.dark`, and shadcn tokens unchanged unless separately approved.
- [x] Add dark-mode values for every custom learner surface.
- [x] Add reduced-motion fallbacks.

Recommended local CSS variables:

```css
.student-shell {
    --student-bg: ...;
    --student-surface: ...;
    --student-surface-strong: ...;
    --student-learning: ...;
    --student-focus: ...;
    --student-warning: ...;
    --student-feedback: ...;
    --student-success: ...;
}
```

Recommended scoped class names:

- `.student-shell`
- `.student-page`
- `.student-page-enter`
- `.student-header`
- `.student-nav`
- `.student-bottom-nav`
- `.student-hero`
- `.student-card`
- `.student-action-card`
- `.student-learning-path`
- `.student-progress-bar`
- `.student-progress-ring`
- `.student-reading-panel`
- `.student-side-panel`
- `.student-timeline`
- `.student-callout`

## 6. Motion System

Use CSS animations and the existing Tailwind setup first.

- [x] Page content enters with subtle opacity and vertical translation.
- [x] Cards use small hover lift, border tint, and shadow transition.
- [x] Active nav state has a clear animated state.
- [x] Profile menu opens with fade/scale from top-right.
- [x] Progress bars and rings animate once on mount.
- [x] Processing states use shimmer or pulse.
- [x] Success states use a short, non-repeating accent animation.
- [x] Add `@media (prefers-reduced-motion: reduce)` to disable non-essential motion.
- [x] No layout should shift when animation starts or ends.

Suggested timing:

| Motion | Duration | Easing |
|---|---:|---|
| Page enter | 180-240ms | ease-out |
| Card hover | 140-180ms | ease-out |
| Menu open | 120-160ms | ease-out |
| Progress fill | 600-900ms | ease-out |

## 7. Component Plan

Create a student-specific component folder only if at least three pages reuse the component:

```text
resources/js/modules/lms/components/student/
```

Target components:

- [x] `student-page-header.tsx`
- [x] `student-hero.tsx`
- [x] `student-stat-card.tsx`
- [x] `student-action-card.tsx`
- [x] `student-learning-card.tsx`
- [x] `student-progress.tsx`
- [x] `student-timeline.tsx`
- [x] `student-callout.tsx`
- [x] `student-reading-panel.tsx`
- [x] `student-side-panel.tsx`
- [x] `index.ts`

Component rules:

- [x] Reuse shadcn `Button`, `Card`, `Badge`, `Avatar`, `Textarea`, `Tabs`, `Tooltip`, `Skeleton`, and `Separator` where suitable.
- [x] Use lucide icons for learner-facing actions.
- [x] Use Wayfinder route helpers for links and form actions.
- [x] Keep card nesting shallow. Do not place decorative cards inside page-section cards.
- [x] Components must accept translated strings, not call unrelated translation namespaces internally unless they are page-specific.
- [x] Components must be responsive without page-specific overrides.

## 8. Layout Checklist

`resources/js/modules/lms/layouts/student-layout.tsx`

- [x] Add `.student-shell` root class.
- [x] Add desktop nav items in the header.
- [x] Preserve mobile bottom nav.
- [x] Add active state for desktop and mobile nav.
- [x] Keep profile menu custom and hydration-safe.
- [x] Add profile menu animation class.
- [x] Add safe-area padding to mobile bottom nav.
- [x] Ensure the main area has consistent page padding and bottom spacing.
- [x] Avoid hardcoded URL strings; use generated route helpers.
- [x] Verify no Base UI menu context errors return.
- [x] Verify no `createRoot()` warning returns after refresh.

## 9. Page-by-Page Checklist

### 9.1 Student Home

Route: `/lms/student`  
File: `resources/js/modules/lms/pages/student/home.tsx`

- [x] Replace plain hero with a learner dashboard hero.
- [x] Show "continue learning" as the primary action when available.
- [x] Show "view classes" only when no resume target exists.
- [x] Convert next actions into checklist-style cards.
- [x] Redesign stats with icons, short labels, and optional microcopy.
- [x] Improve onboarding profile prompt as a friendly callout.
- [x] Empty "today" state must still feel complete.
- [x] Mobile layout must keep the primary action above the fold.

### 9.2 My Classes

Route: `/lms/student/classes`  
File: `resources/js/modules/lms/pages/student/classes/index.tsx`

- [x] Replace basic cards with learner class cards.
- [x] Include class code, position, and joined date when available.
- [x] Add a clear open-class action.
- [x] Add progress preview only if the current props support it.
- [x] Use a friendly empty state for learners with no class.
- [x] Cards must align well in one-column and two-column layouts.

### 9.3 Class Detail

Route: `/lms/student/classes/{classroom}`  
File: `resources/js/modules/lms/pages/student/classes/show.tsx`

- [x] Redesign class header with code badge and progress summary.
- [x] Convert curriculum into a learning path panel.
- [x] Convert assignments into compact task cards.
- [x] Make course and assignment actions visually distinct.
- [x] Improve empty states for no curriculum and no assignments.
- [x] Keep class progress readable in all supported locales.

### 9.4 Course Runtime

Route: `/lms/student/classes/{classroom}/courses/{course}`  
File: `resources/js/modules/lms/pages/student/learning/course.tsx`

- [x] Redesign course hero with classroom context.
- [x] Show resume CTA prominently.
- [x] Convert lesson outline into a learning path.
- [x] Show completed, available, and locked states clearly.
- [x] Add progress ring or progress bar in the side panel.
- [x] Lesson rows must not shift when status changes.
- [x] Locked lessons must communicate state without disabling route behavior unexpectedly.

### 9.5 Lesson Runtime

Route: `/lms/student/classes/{classroom}/lessons/{lesson}`  
File: `resources/js/modules/lms/pages/student/learning/lesson.tsx`

- [x] Prioritize reading comfort over dashboard density.
- [x] Create a stable media/embed frame.
- [x] Improve prose spacing and text width.
- [x] Move completion CTA into a clear action area.
- [x] Keep notes and bookmarks in a side panel on desktop.
- [x] Stack notes/bookmarks below content on mobile.
- [x] Style learner notes like lightweight study notes.
- [x] Keep note submission and deletion states understandable.
- [x] Disable completion button only when `can.markComplete` is false.
- [x] Avoid changing lesson completion logic.

### 9.6 Assignment List

Route: `/lms/student/assignments`  
File: `resources/js/modules/lms/pages/student/assignments/index.tsx`

- [x] Convert rows into task cards.
- [x] Add semantic status badge colors.
- [x] Show classroom context.
- [x] Format due dates with locale-aware date helper when `dueAt` exists.
- [x] Closed assignments must be visually clear.
- [x] Empty state should explain that there is no pending work.

### 9.7 Assignment Detail

Route: `/lms/student/assignments/{assignment}`  
File: `resources/js/modules/lms/pages/student/assignments/show.tsx`

- [x] Redesign assignment header with status, submission status, and deadline.
- [x] Make the submission editor feel like a focused workspace.
- [x] Group actions into a clear action bar.
- [x] Preserve save draft, submit, and resubmit permissions.
- [x] Redesign processing, success, error, and closed states.
- [x] Convert submission history into a timeline.
- [x] Use locale-aware date formatting for submitted dates.
- [x] Do not change existing form route behavior.

### 9.8 Feedback List

Route: `/lms/student/feedback`  
File: `resources/js/modules/lms/pages/student/feedback/index.tsx`

- [x] Redesign feedback as a learning inbox.
- [x] Make unread feedback visible but not aggressive.
- [x] Show assignment and classroom context.
- [x] Use a feedback-specific accent color.
- [x] Empty state should encourage checking back after teacher review.

### 9.9 Feedback Detail

Route: `/lms/student/feedback/{grade}`  
File: `resources/js/modules/lms/pages/student/feedback/show.tsx`

- [x] Redesign score summary.
- [x] Improve feedback readability.
- [x] Make revision request a warm callout.
- [x] Redesign rubric as criteria score cards when rubric exists.
- [x] Preserve mark-read behavior.
- [x] Use locale-aware date formatting if feedback read/returned dates are added.

### 9.10 Progress

Route: `/lms/student/progress`  
File: `resources/js/modules/lms/pages/student/progress/index.tsx`

- [x] Redesign overview stats.
- [x] Add progress ring for completion rate.
- [x] Use progress bars for class and course completion.
- [x] Convert activity into a timeline.
- [x] Format activity dates with locale-aware helper when `occurredAt` exists.
- [x] Empty states should make inactive learning data feel normal, not broken.

## 10. Date and i18n Checklist

The student UI must not print raw ISO timestamps such as `2026-05-20T09:00:00.000000Z`.

- [x] Identify all student props ending with `At`, `Date`, or `time`.
- [x] Use a shared date formatting helper or hook based on `Intl.DateTimeFormat`.
- [x] Support at least `vi`, `en`, and `ja`.
- [x] Keep timezone behavior explicit. Prefer app/user locale and browser timezone unless backend provides a user timezone.
- [x] Add short date, date-time, and relative-ish labels only where the UX needs them.
- [x] Avoid formatting dates during SSR in a way that can mismatch hydration.
- [x] Keep formatted output stable between server-rendered and client-rendered markup.
- [x] Check long Japanese and Vietnamese labels in buttons, tabs, cards, and nav.
- [x] Add or update translations under `modules/lms/lang/{en,ja,vi}/student/**`.

## 11. Accessibility Checklist

- [x] Every icon-only button has an accessible label.
- [x] Interactive cards have visible focus states.
- [x] Nav active state is not color-only.
- [x] Badges use text plus color, not color alone.
- [x] Menu closes on Escape and outside click.
- [x] Mobile bottom nav items remain at least 44px high.
- [x] Text contrast remains acceptable in light and dark mode.
- [x] Motion respects `prefers-reduced-motion`.
- [x] Reading content is not trapped inside small scroll containers.
- [x] Form state messages are visible near the relevant action.

## 12. Responsive Checklist

Check at these widths:

- [x] 375px mobile
- [x] 430px large mobile
- [x] 768px tablet
- [x] 1024px small desktop
- [x] 1440px desktop

Required behavior:

- [x] Header content does not overflow.
- [x] Profile menu fits within viewport.
- [x] Bottom nav labels do not wrap into broken rows.
- [x] Course and lesson side panels stack cleanly on mobile.
- [x] Assignment editor remains usable on mobile.
- [x] Progress cards remain scannable on tablet.
- [x] No page requires horizontal scrolling.

## 13. Implementation Order

### Phase 1 - Foundation

- [x] Create scoped student CSS.
- [x] Add student CSS import.
- [x] Add layout root class.
- [x] Add local tokens, dark values, and motion utilities.
- [x] Verify no global pages visually change.

### Phase 2 - Layout

- [x] Redesign student header.
- [x] Add desktop navigation.
- [x] Improve mobile bottom nav.
- [x] Add active nav state.
- [x] Polish profile menu.

### Phase 3 - Shared Student Components

- [x] Extract reusable page header.
- [x] Extract hero component.
- [x] Extract stat/action/learning cards.
- [x] Extract progress and timeline components.
- [x] Extract callout and reading panels.

### Phase 4 - Home and Classes

- [x] Redesign student home.
- [x] Redesign class list.
- [x] Redesign class detail.

### Phase 5 - Learning Runtime

- [x] Redesign course runtime.
- [x] Redesign lesson runtime.
- [x] Polish notes/bookmarks.
- [x] Validate media/embed frames.

### Phase 6 - Assignments and Feedback

- [x] Redesign assignment list.
- [x] Redesign assignment detail.
- [x] Redesign feedback list.
- [x] Redesign feedback detail.

### Phase 7 - Progress

- [x] Redesign progress overview.
- [x] Add progress visualizations.
- [x] Add activity timeline.

### Phase 8 - i18n, Dates, and Polish

- [x] Replace raw timestamps.
- [x] Update translations.
- [x] Check label fit in all supported locales.
- [x] Check dark mode.
- [x] Check reduced motion.

### Phase 9 - Verification

- [x] Run TypeScript checks.
- [x] Run production build.
- [x] Run affected Pest tests.
- [x] Smoke test learner routes in browser.
- [x] Check console logs after refresh and interaction.

## 14. Verification Commands

Run the minimum relevant set during implementation, then the full set before handoff:

```bash
pnpm types:check
pnpm build
php artisan test --compact tests/Feature/LMS/LearnerRuntimeTest.php
```

If PHP files or translations are changed:

```bash
vendor/bin/pint --dirty --format agent
```

If Wayfinder route files become stale:

```bash
pnpm wayfinder:generate
```

## 15. Browser Smoke Checklist

For each route in scope:

- [x] Open the route directly.
- [x] Refresh the route.
- [x] Navigate to it from student nav.
- [x] Confirm no console errors.
- [x] Confirm no hydration mismatch warning.
- [x] Confirm no duplicate `createRoot()` warning.
- [x] Confirm loading/empty states if test data supports them.
- [x] Confirm primary CTA works or remains correctly disabled.
- [x] Confirm mobile viewport layout.
- [x] Confirm dark mode layout.

Core interactions:

- [x] Open and close profile menu.
- [x] Navigate using desktop nav.
- [x] Navigate using mobile bottom nav.
- [x] Continue/resume course.
- [x] Open lesson.
- [x] Add note.
- [x] Add bookmark.
- [x] Mark lesson complete.
- [x] Save assignment draft.
- [x] Submit assignment.
- [x] Mark feedback as read.

## 16. Definition of Done

A student UI redesign task is done only when:

- [x] The page follows the scoped student visual system.
- [x] It reuses student components when available.
- [x] It keeps existing Inertia props and backend behavior intact.
- [x] It uses Wayfinder helpers for routes/actions.
- [x] It supports `vi`, `en`, and `ja` labels.
- [x] It does not show raw ISO dates.
- [x] It handles empty, disabled, processing, success, and error states where relevant.
- [x] It works on mobile, tablet, and desktop.
- [x] It works in light and dark mode.
- [x] It respects reduced-motion preferences.
- [x] `pnpm types:check` passes.
- [x] `pnpm build` passes.
- [x] Affected Pest tests pass.
- [x] Browser refresh does not produce hydration or duplicate root warnings.

## 17. Handoff Notes

Before starting implementation, create tasks from this document in this order:

1. Foundation and layout.
2. Shared student components.
3. Home/classes.
4. Course/lesson runtime.
5. Assignments/feedback.
6. Progress.
7. i18n/date polish.
8. QA and browser verification.

Do not start page-by-page redesign before the scoped CSS and layout shell are merged, otherwise the pages will drift into inconsistent one-off styling.
