<?php

namespace Modules\Core\Enums;

enum SampleItemStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Blocked = 'blocked';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
