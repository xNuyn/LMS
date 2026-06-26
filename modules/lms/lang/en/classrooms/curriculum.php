<?php

return [
    'head' => ':name Curriculum',
    'badge' => 'Curriculum operations',
    'title' => 'Classroom curriculum',
    'description' => 'Attach published course revisions to :name, control status, and manage availability windows.',
    'actions' => ['attach' => 'Attach course', 'save' => 'Save', 'reorder' => 'Save order', 'remove' => 'Remove', 'back' => 'Back to classroom', 'upgrade' => 'Upgrade'],
    'badges' => ['newer_revision' => 'New v:revision available'],
    'confirm' => [
        'upgrade' => 'Upgrade this classroom course to v:revision? Learners will see the new published snapshot.',
        'remove' => 'Remove this course from the classroom curriculum?',
    ],
    'forms' => ['attach_title' => 'Attach published revision', 'attach_description' => 'Choose the course snapshot this classroom should keep using.', 'revision' => 'Course revision', 'revision_placeholder' => 'Select course/version', 'revision_search' => 'Search by course name or version...', 'revision_empty' => 'No matching course found', 'revision_loading' => 'Searching courses...', 'revision_clear' => 'Clear selected course', 'selected_revision' => 'This snapshot will be pinned to the classroom.', 'starts_at' => 'Starts at', 'ends_at' => 'Ends at', 'status' => 'Status', 'order' => 'Order'],
    'metrics' => ['attached' => 'Attached', 'active' => 'Active', 'updates' => 'Updates'],
    'panels' => ['curriculum' => 'Curriculum path', 'curriculum_description' => 'Manage each course pinned to this classroom.', 'health' => 'Setup status', 'updates' => 'New versions'],
    'health' => ['has_curriculum' => 'Curriculum attached', 'has_active' => 'At least one course is active', 'no_updates' => 'No pending version updates'],
    'table' => ['course' => 'Course', 'revision' => 'Revision', 'availability' => 'Availability', 'status' => 'Status', 'order' => 'Order', 'actions' => 'Actions'],
    'empty' => ['curriculum' => 'No curriculum attached yet', 'curriculum_help' => 'Select a published course revision to start the classroom path.', 'updates' => 'No new versions'],
    'values' => ['empty' => '-', 'unscheduled' => 'Always available', 'revision' => 'v:revision'],
    'validation' => ['date_order' => 'End date must be after or equal to the start date.'],
    'statuses' => ['active' => 'Active', 'archived' => 'Removed', 'closed' => 'Closed', 'draft' => 'Draft', 'scheduled' => 'Scheduled'],
];
