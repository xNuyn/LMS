# LMS Functional Wireframe Batches v0.2

Project: LMS Rebuild  
Document Type: Functional Wireframe Index  
Version: v0.2 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This folder contains the rewritten LMS functional wireframe batches based on the updated v0.2 plan.

The main change from v0.1 is that **Student / Learner Portal** is now treated as a first-class product surface.

## 2. Batch List

| File | Batch | Scope | Wireframes |
|---|---|---|---:|
| `Batch0-1.md` | Batch 0-1 | Foundation / Common LMS Patterns | 20 |
| `Batch2.md` | Batch 2 | LMS Dashboard / Entry Points | 8 |
| `Batch3.md` | Batch 3 | Course / Module / Lesson Authoring | 14 |
| `Batch4.md` | Batch 4 | Quiz / Question Bank / Media Library | 16 |
| `Batch5.md` | Batch 5 | Classroom Management | 8 |
| `Batch6.md` | Batch 6 | Classroom Members / Positions / Invitation | 13 |
| `Batch7.md` | Batch 7 | Classroom Curriculum / Attach Course | 8 |
| `Batch8.md` | Batch 8 | Assignment Management / Teacher Operation | 16 |
| `Batch9.md` | Batch 9 | Student Portal / Onboarding | 12 |
| `Batch10.md` | Batch 10 | Student Learning Runtime | 15 |
| `Batch11.md` | Batch 11 | Student Assignment / Feedback / Progress | 18 |
| `Batch12.md` | Batch 12 | Engagement & Learning Support | 14 |
| `Batch13.md` | Batch 13 | Teacher Dashboard / Class Analytics | 12 |
| `Batch14.md` | Batch 14 | Organization Dashboard / Reporting | 11 |
| `Batch15.md` | Batch 15 | Error / Edge States / Functional Flows | 27 |
| `IMPLEMENTATION_MATRIX.md` | Curated matrix | Page/component/flow split, priority overrides, merge/defer decisions | - |


## 3. Summary

Total batches: **15**  
Total raw wireframes / flows: **212**

The raw batch files are detailed functional references. `IMPLEMENTATION_MATRIX.md` is the task-creation overlay that decides which wireframes become pages, components, dialogs, states, or test flows.

## 4. Student-Focused Batches

| Batch | Purpose |
|---|---|
| Batch 9 | Student Portal / Onboarding |
| Batch 10 | Student Learning Runtime |
| Batch 11 | Student Assignment / Feedback / Progress |

## 5. Core Rules

- Core user/company/auth/role systems are reused.
- LMS focuses on learning domain only.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student access is based on classroom membership and learner ownership.
- Student can join classes from multiple organizations.
- Student screens must not expose organization management functions.
- Backend policy is mandatory for sensitive actions.

## 6. Traceability

Each wireframe should map to:

- ADR
- SRS
- Use Case/User Story
- Permission Matrix
- ERD
- API/Inertia Contract
- UI Sitemap
- WBS
- Test Plan

## 7. Source of Truth

When creating implementation tasks:

1. Use `../Requirements/08_UI-Sitemap-Screen-List.md` for screen priority.
2. Use `IMPLEMENTATION_MATRIX.md` for page/component/flow decisions.
3. Use `../Requirements/20_Route-Controller-Page-Inventory.md` for route, controller, and page path.
4. Use raw `Batch*.md` files only as behavior/reference detail.

Raw batch `Route` and `Page component` lines are not task-ready by themselves. If they conflict with the implementation matrix or route inventory, use the matrix/inventory and treat the batch text as functional behavior only.

## 8. Current Logic Review Notes

- Batch 4: quiz publishing/version confirmation and question detail/version history are baseline. Question taxonomy selectors/filters must use master data; taxonomy management/import remains conditional.
- Batch 7: classroom curriculum availability window is baseline because classroom-course scheduling fields exist in the data model.
- Batch 9: invitation landing/error/success use `/lms/invitations/{token}`, not `/lms/student`; after acceptance the user redirects to student home.
- Batch 10: learning runtime uses classroom/course scoped routes under `/lms/student/classes/{classroom}/courses/{course}`. Simple learner-owned notes/bookmarks are baseline.
- Batch 15: error states are reusable route-owned states and functional flows are acceptance/test scenarios, not standalone page tasks.
