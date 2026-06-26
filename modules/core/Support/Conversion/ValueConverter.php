<?php

namespace Modules\Core\Support\Conversion;

final class ValueConverter
{
    private function __construct() {}

    public static function string(mixed $value, string $default = ''): string
    {
        if (is_string($value) || is_numeric($value) || is_bool($value)) {
            return trim((string) $value);
        }

        return $default;
    }

    public static function nullableString(mixed $value): ?string
    {
        $string = self::string($value);

        return $string === '' ? null : $string;
    }

    public static function integer(mixed $value, ?int $default = null): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) || is_float($value)) {
            $filtered = filter_var($value, FILTER_VALIDATE_INT);

            return $filtered === false ? $default : $filtered;
        }

        return $default;
    }

    public static function boolean(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return is_bool($filtered) ? $filtered : $default;
    }

    /**
     * @return list<string>
     */
    public static function stringList(mixed $value, string $separator = ','): array
    {
        $separator = $separator === '' ? ',' : $separator;
        $items = is_array($value)
            ? $value
            : explode($separator, self::string($value));

        /** @var list<string> $strings */
        $strings = collect($items)
            ->filter(fn (mixed $item): bool => is_string($item) || is_numeric($item))
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '')
            ->values()
            ->all();

        return $strings;
    }

    /**
     * @return list<string>
     */
    public static function slugList(mixed $value, string $separator = ','): array
    {
        /** @var list<string> $strings */
        $strings = collect(self::stringList($value, $separator))
            ->map(fn (string $item): string => str($item)->lower()->replace(' ', '-')->toString())
            ->filter(fn (string $item): bool => $item !== '')
            ->unique()
            ->values()
            ->all();

        return $strings;
    }
}
