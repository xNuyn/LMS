# LMS Requirements & Design Documents

Project: LMS Rebuild  
Document Type: Requirements and Design Document Index  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This folder contains the core requirement and design documentation set for the LMS rebuild.

The documents support Product, Business, Engineering, QA, Security, and Operations before implementation starts.

## 2. Document List

| No. | File | Purpose |
|---:|---|---|
| 00 | `00_Project-Overview.md` | High-level project overview |
| 01 | `01_BRD.md` | Business requirements |
| 02 | `02_SRS.md` | Software requirements |
| 03 | `03_Use-Case-User-Story.md` | Use cases and user stories |
| 04 | `04_Permission-Matrix.md` | Organization and classroom permissions |
| 05 | `05_Architecture-Design.md` | LMS architecture design |
| 06 | `06_ERD.md` | Data model and table design |
| 07 | `07_API-Inertia-Contract.md` | Route, props, form and action contracts |
| 08 | `08_UI-Sitemap-Screen-List.md` | Screen list and navigation |
| 09 | `09_Engagement-Learning-Support-Design.md` | Engagement support design |
| 10 | `10_Dashboard-Reporting-Design.md` | Dashboard and reporting design |
| 11 | `11_Security-Design.md` | Security and authorization design |
| 12 | `12_Deployment-Design.md` | Deployment design |
| 13 | `13_Test-Plan.md` | Test strategy and cases |
| 14 | `14_Operation-Runbook.md` | Operation runbook |
| 15 | `15_WBS.md` | Work breakdown structure |
| 16 | `16_Traceability-Matrix.md` | Requirement-to-design/test traceability |
| 17 | `17_Permission-Policy-Spec.md` | Code-ready permission and policy rules |
| 18 | `18_Lifecycle-State-Design.md` | Domain status and transition design |
| 19 | `19_Data-Dictionary-Migration-Plan.md` | Migration-ready data planning |
| 20 | `20_Route-Controller-Page-Inventory.md` | Route, controller, and Inertia page inventory |
| 21 | `21_Validation-Form-Contract.md` | Form request and validation contracts |
| 22 | `22_Test-Matrix.md` | Requirement-level automated test matrix |
| 23 | `23_MVP-Readiness-Checklist.md` | Final go/no-go checklist before coding |
| 24 | `24_Database-Seed-Tinker-Verification-Checklist.md` | Database seed, Tinker, CRUD, and interaction verification checklist |
| 25 | `25_Database-Seed-Tinker-Verification-Report.md` | Executed database seed and Tinker verification report |

Related review:

| File | Purpose |
|---|---|
| `../DESIGN_REVIEW.md` | Current design documentation review and pre-code readiness gate |
| `../Student-UI-UX-Redesign-Checklist.md` | Learner-facing UI/UX redesign system, implementation checklist, and QA gate |

## 3. Design Principle

The LMS rebuild does not redesign the existing Core platform. It uses existing users, companies, authentication, global role/permission framework, base Laravel/Inertia structure, and common infrastructure.

LMS owns only the learning domain: content, classroom, learner runtime, assignment, gradebook, engagement, and reporting.

## 4. Requirements Source of Truth

| Decision area | Source document |
|---|---|
| Feature priority and MVP scope | `02_SRS.md` |
| Permission and policy behavior | `04_Permission-Matrix.md`, then `17_Permission-Policy-Spec.md` |
| Lifecycle states and transitions | `18_Lifecycle-State-Design.md` |
| Migration order and schema gates | `19_Data-Dictionary-Migration-Plan.md` |
| Routes, controllers, page paths | `20_Route-Controller-Page-Inventory.md` |
| Form request validation | `21_Validation-Form-Contract.md` |
| Task slicing | `15_WBS.md` |
| Requirement-to-test mapping | `16_Traceability-Matrix.md`, then `22_Test-Matrix.md` |
| Required master and demo seed separation | `24_Database-Seed-Tinker-Verification-Checklist.md`, then `25_Database-Seed-Tinker-Verification-Report.md` |

Baseline MVP includes core content, quiz publishing/versioning, common quiz/question bank schema, question detail/version history, media, classroom operation, assignment/submission/simple gradebook, learner runtime with private notes/bookmarks, teacher dashboard, and security. Rubric scoring, engagement features, organization reporting, advanced question import/taxonomy UI, advanced notes/bookmarks sharing/search, and advanced media usage are `Should` scope unless explicitly promoted.

Required seed data is split from demo data. `RolePermissionSeeder` and `LmsMasterDataSeeder` own mandatory foundation data; demo users and Japanese classroom workflow records remain local/testing seed data.
