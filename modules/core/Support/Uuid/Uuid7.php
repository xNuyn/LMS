<?php

namespace Modules\Core\Support\Uuid;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Str;
use UnexpectedValueException;

class Uuid7
{
    /**
     * Fixed timestamp used so seeded UUIDs remain stable across environments.
     */
    private const DEFAULT_SEED_TIME = '2026-05-20 00:00:00 UTC';

    public static function new(?DateTimeInterface $time = null): string
    {
        return (string) Str::uuid7($time);
    }

    public static function forSeed(string $namespace, string $key, ?DateTimeInterface $baseTime = null): string
    {
        $time = $baseTime ?? new DateTimeImmutable(self::DEFAULT_SEED_TIME);
        $milliseconds = ((int) $time->format('U') * 1000) + intdiv((int) $time->format('u'), 1000);
        $timestamp = str_pad(dechex($milliseconds), 12, '0', STR_PAD_LEFT);
        $hash = hash('sha256', "{$namespace}:{$key}");

        $timeHighAndVersion = str_pad(dechex(0x7000 | (hexdec(substr($hash, 0, 3)) & 0x0FFF)), 4, '0', STR_PAD_LEFT);
        $variantAndSequence = str_pad(dechex(0x8000 | (hexdec(substr($hash, 3, 4)) & 0x3FFF)), 4, '0', STR_PAD_LEFT);
        $node = substr($hash, 7, 12);

        $uuid = sprintf(
            '%s-%s-%s-%s-%s',
            substr($timestamp, 0, 8),
            substr($timestamp, 8, 4),
            $timeHighAndVersion,
            $variantAndSequence,
            $node,
        );

        if (! Str::isUuid($uuid, 7)) {
            throw new UnexpectedValueException('Generated seed UUID is not a valid UUIDv7.');
        }

        return $uuid;
    }
}
