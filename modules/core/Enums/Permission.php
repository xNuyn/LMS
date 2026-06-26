<?php

namespace Modules\Core\Enums;

enum Permission: string
{
    case CompanyView = 'company.view';
    case CompanyUpdate = 'company.update';

    case UsersView = 'user.view';
    case UsersCreate = 'user.create';
    case UsersUpdate = 'user.update';
    case UsersDeactivate = 'user.suspend';
    case UsersDelete = 'user.delete';
    case UsersAssignRoles = 'user.assign_global_role';

    case ProfileView = 'profile.view';
    case ProfileUpdate = 'profile.update';
    case PasswordChange = 'password.change';

    case AdminModelSettingsView = 'admin.model_settings.view';
    case AdminModelSettingsUpdate = 'admin.model_settings.update';
    case AdminProviderCreate = 'admin.provider.create';
    case AdminProviderUpdate = 'admin.provider.update';
    case AdminProviderRotateKey = 'admin.provider.rotate_key';
    case AdminEmbeddingUpdate = 'admin.embedding.update';
    case AdminVectorIndexActivate = 'admin.vector_index.activate';
    case AdminVectorIndexRollback = 'admin.vector_index.rollback';
    case AdminSystemSettingsUpdate = 'admin.system_settings.update';

    case SecurityViewEvents = 'security.view_events';

    case LmsDashboardView = 'lms.dashboard.view';
    case LmsContentView = 'lms.content.view';
    case LmsContentCreate = 'lms.content.create';
    case LmsContentUpdate = 'lms.content.update';
    case LmsContentPublish = 'lms.content.publish';
    case LmsContentArchive = 'lms.content.archive';
    case LmsMediaManage = 'lms.media.manage';
    case LmsClassroomView = 'lms.classroom.view';
    case LmsClassroomCreate = 'lms.classroom.create';
    case LmsClassroomUpdate = 'lms.classroom.update';
    case LmsClassroomArchive = 'lms.classroom.archive';
    case LmsMemberManage = 'lms.member.manage';
    case LmsAssignmentManage = 'lms.assignment.manage';
    case LmsGradeManage = 'lms.grade.manage';
    case LmsReportTeacherView = 'lms.report.teacher.view';
    case LmsReportOrganizationView = 'lms.report.organization.view';
    case LmsAuditView = 'lms.audit.view';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
