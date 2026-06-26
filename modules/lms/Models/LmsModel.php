<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Models\Concerns\BelongsToCompany;

abstract class LmsModel extends Model
{
    /** @use HasFactory<Factory<static>> */
    use BelongsToCompany, HasFactory, HasUuids;

    /**
     * @return Factory<static>
     */
    protected static function newFactory(): Factory
    {
        $factoryClass = 'Database\\Factories\\'.class_basename(static::class).'Factory';

        return $factoryClass::new();
    }
}
