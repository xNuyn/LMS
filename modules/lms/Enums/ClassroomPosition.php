<?php

namespace Modules\LMS\Enums;

enum ClassroomPosition: string
{
    case Student = 'student';
    case Observer = 'observer';
    case AssistantTeacher = 'assistant_teacher';
    case Teacher = 'teacher';
    case Supervisor = 'supervisor';
    case ClassMonitor = 'class_monitor';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
