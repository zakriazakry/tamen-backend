<?php

use App\Support\LibyanNationalId;

it('accepts a valid 12-digit id starting with 1 (male)', function () {
    expect(LibyanNationalId::isValid('119900000001'))->toBeTrue()
        ->and(LibyanNationalId::gender('119900000001'))->toBe('male')
        ->and(LibyanNationalId::birthYear('119900000001'))->toBe(1990);
});

it('accepts a valid 12-digit id starting with 2 (female)', function () {
    expect(LibyanNationalId::isValid('219950000002'))->toBeTrue()
        ->and(LibyanNationalId::gender('219950000002'))->toBe('female')
        ->and(LibyanNationalId::birthYear('219950000002'))->toBe(1995);
});

it('accepts an id whose birth year is the current year', function () {
    expect(LibyanNationalId::isValid('1'.date('Y').'0000000'))->toBeTrue();
});

it('rejects an id shorter than 12 digits', function () {
    expect(LibyanNationalId::isValid('11990000001'))->toBeFalse();
});

it('rejects an id longer than 12 digits', function () {
    expect(LibyanNationalId::isValid('1199000000012'))->toBeFalse();
});

it('rejects a first digit other than 1 or 2', function (string $id) {
    expect(LibyanNationalId::isValid($id))->toBeFalse();
})->with(['019900000001', '319900000001', '919900000001']);

it('rejects ids containing letters or symbols', function (string $id) {
    expect(LibyanNationalId::isValid($id))->toBeFalse();
})->with(['11990000000A', '11990000-001', '11 900000001']);

it('rejects a future birth year', function () {
    expect(LibyanNationalId::isValid('1'.(date('Y') + 1).'0000000'))->toBeFalse();
});

it('rejects an unreasonable birth year', function (string $id) {
    expect(LibyanNationalId::isValid($id))->toBeFalse();
})->with(['100000000001', '118501234567']);

it('rejects empty and non-string values', function () {
    expect(LibyanNationalId::isValid(''))->toBeFalse()
        ->and(LibyanNationalId::isValid(null))->toBeFalse()
        ->and(LibyanNationalId::isValid([]))->toBeFalse();
});
