<?php

namespace Modules\Core\Support\Date;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Throwable;

class DateFormatter
{
    public function parse(mixed $value, ?string $timezone = null): ?CarbonImmutable
    {
        if ($value instanceof CarbonImmutable) {
            return $timezone === null ? $value : $value->setTimezone($timezone);
        }

        if ($value instanceof DateTimeInterface) {
            $date = CarbonImmutable::instance($value);

            return $timezone === null ? $date : $date->setTimezone($timezone);
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, $timezone);
        } catch (Throwable) {
            return null;
        }
    }

    public function date(mixed $value, ?string $timezone = null): ?string
    {
        return $this->parse($value, $timezone)?->toDateString();
    }

    public function iso(mixed $value, ?string $timezone = null): ?string
    {
        return $this->parse($value, $timezone)?->toISOString();
    }
}
