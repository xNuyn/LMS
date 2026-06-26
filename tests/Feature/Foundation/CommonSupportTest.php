<?php

use Carbon\CarbonImmutable;
use Modules\Core\Support\Conversion\ValueConverter;
use Modules\Core\Support\Date\DateFormatter;

test('value converter normalizes common backend primitives', function () {
    expect(ValueConverter::string('  Learning Management System  '))->toBe('Learning Management System')
        ->and(ValueConverter::nullableString('   '))->toBeNull()
        ->and(ValueConverter::integer('42'))->toBe(42)
        ->and(ValueConverter::integer('42.5'))->toBeNull()
        ->and(ValueConverter::boolean('true'))->toBeTrue()
        ->and(ValueConverter::boolean('not-bool', true))->toBeTrue()
        ->and(ValueConverter::stringList('alpha, beta, 0'))->toBe(['alpha', 'beta', '0'])
        ->and(ValueConverter::slugList(['Needs Review', 'needs review', 'Done']))->toBe(['needs-review', 'done']);
});

test('date formatter normalizes dates through carbon immutable', function () {
    $dates = new DateFormatter;

    expect($dates->date('2026-05-17 10:15:00', 'Asia/Ho_Chi_Minh'))->toBe('2026-05-17')
        ->and($dates->iso(CarbonImmutable::parse('2026-05-17 10:15:00', 'Asia/Ho_Chi_Minh')))
        ->toBe('2026-05-17T03:15:00.000000Z')
        ->and($dates->parse('not-a-date'))->toBeNull();
});
