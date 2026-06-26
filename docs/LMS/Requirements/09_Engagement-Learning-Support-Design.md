# 09_Engagement-Learning-Support-Design.md - Engagement and Learning Support Design

Project: LMS Rebuild  
Document Type: Engagement Design  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines engagement and active learning support for the LMS.

The goal is to help learners maintain learning rhythm, receive timely feedback, and know what to do next. It also helps teachers identify learners needing support.

This feature is not AI and not gamification in MVP.

## 2. Goals

| ID | Goal |
|---|---|
| ENG-GOAL-001 | Help learners continue learning regularly. |
| ENG-GOAL-002 | Make learners feel supported. |
| ENG-GOAL-003 | Give teachers signals about learners needing attention. |
| ENG-GOAL-004 | Provide simple, actionable next steps. |
| ENG-GOAL-005 | Reduce manual tracking burden for teachers. |

## 3. What This Feature Is Not

- Not AI assistant.
- Not AI grading.
- Not social network.
- Not gamification/leaderboard in MVP.
- Not replacement for teacher judgment.
- Not a compliance/discipline system.

## 4. Engagement Mechanisms

### 4.1 Check-in

Check-ins can be used for:

- Attendance.
- Mood/confidence.
- Understanding level.
- End-of-lesson reflection.
- Quick survey.

Possible check-in contexts:

```text
classroom
classroom session/date
lesson
assignment
standalone activity
```

### 4.2 Reminder

Reminder triggers:

- Not started course.
- Lesson not completed.
- Assignment due soon.
- Assignment overdue.
- Submission returned and needs review.
- No activity for configured period.
- Manual teacher reminder.

### 4.3 Participation Tracking

Participation signals:

- Login/activity date.
- Lesson started/completed.
- Quiz attempted.
- Assignment submitted.
- Check-in responded.
- Feedback viewed.
- Reminder sent/opened if available.

### 4.4 Quick Feedback Templates

Teachers can use feedback templates for common situations:

- Good work.
- Need revision.
- Missing explanation.
- Late submission.
- Please review lesson X.
- Score-specific comments.

### 4.5 Next-Action Suggestions

Learner dashboard should answer:

- What should I do next?
- What is due soon?
- What feedback should I review?
- Which lesson should I continue?
- What should I retry or revise?

### 4.6 Teacher Attention List

Attention list identifies learners who may need support:

- Overdue assignments.
- Low quiz/assignment performance.
- No recent activity.
- Repeated missed check-ins.
- Submission returned multiple times.
- Low completion progress.

## 5. Data Model Candidates

```text
lms_engagement_events
lms_checkins
lms_checkin_responses
lms_reminders
lms_feedback_templates
lms_learner_engagement_summaries
lms_learning_recommendations
```

Optional later:

```text
lms_engagement_rules
lms_engagement_alerts
```

## 6. Engagement Event Model

Suggested event fields:

```text
id
company_id
classroom_id nullable
user_id
event_type
source_type nullable
source_id nullable
occurred_at
metadata_json
created_at
```

Event examples:

```text
lesson.started
lesson.completed
assignment.submitted
feedback.viewed
checkin.responded
reminder.sent
quiz.completed
```

## 7. Reminder Design

### 7.1 Reminder Types

| Type | Example |
|---|---|
| due_soon | Assignment due tomorrow |
| overdue | Assignment overdue |
| inactivity | No activity for 7 days |
| feedback_available | Teacher returned feedback |
| manual | Teacher sends reminder |
| next_action | Continue lesson or review feedback |

### 7.2 Reminder Channels

MVP options:

- In-app notification.
- Email if platform notification supports it.
- Both if configuration allows.

### 7.3 Reminder Safety Rules

- Do not spam learners.
- Avoid duplicate reminders for same trigger.
- Store reminder history.
- Allow teacher to see reminder log.
- Respect notification preferences if available.

## 8. Learner Engagement Summary

Suggested metrics:

```text
last_activity_at
lessons_completed_count
assignments_submitted_count
assignments_overdue_count
checkins_missed_count
feedback_unread_count
participation_score optional
risk_level optional
```

Risk levels:

```text
normal
watch
needs_attention
critical
```

Risk level should be rule-based and explainable.

## 9. Teacher View

Teacher should see:

- Class activity overview.
- Learners needing attention.
- Assignment/submission status.
- Check-in response summary.
- Reminder history.
- Suggested follow-up actions.

## 10. Learner View

Learner should see:

- Next action.
- Due soon items.
- Feedback to review.
- Check-ins to answer.
- Progress summary.
- Encouraging reminders.

## 11. Permission Rules

| Data | Who can view |
|---|---|
| Own engagement summary | Learner |
| Class engagement summary | Teacher/class operator |
| Organization engagement report | Organization manager/admin |
| Reminder history for class | Teacher/class operator |
| Feedback template management | Organization users with permission |

## 12. Scope Decision

Engagement is `Should` scope by default. Implement these only if Product / Engineering promotes engagement into MVP:

- Check-in.
- Reminder history.
- Basic participation events.
- Learner next-action list.
- Teacher attention list.
- Feedback templates.

Always defer:

- Advanced rule builder.
- Gamification.
- AI-generated recommendations.
- Complex behavioral scoring.
