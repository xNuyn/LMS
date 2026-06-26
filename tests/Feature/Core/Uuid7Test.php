<?php

use Illuminate\Support\Str;
use Modules\Core\Support\Uuid\Uuid7;

test('uuid7 helper creates stable valid seed identifiers', function () {
    $first = Uuid7::forSeed('test-seed', 'example-record');
    $second = Uuid7::forSeed('test-seed', 'example-record');
    $different = Uuid7::forSeed('test-seed', 'another-record');

    expect($first)->toBe($second)
        ->and($first)->not->toBe($different)
        ->and(Str::isUuid($first, 7))->toBeTrue();
});

test('uuid7 helper creates valid runtime identifiers', function () {
    expect(Str::isUuid(Uuid7::new(), 7))->toBeTrue();
});
