<?php

use App\Support\Vin;

it('accepts a structurally valid VIN', function () {
    expect(Vin::isValid('KLAJA69EDAK739937'))->toBeTrue();
});

it('accepts a Daewoo VIN with a correct check digit when required', function () {
    expect(Vin::isValid('KLAJA69E4AK739937', requireCheckDigit: true))->toBeTrue()
        ->and(Vin::checkDigit('KLAJA69E4AK739937'))->toBe('4');
});

it('rejects a VIN shorter than 17 characters', function () {
    expect(Vin::isValid('KLAJA69EDAK73993'))->toBeFalse();
});

it('rejects a VIN longer than 17 characters', function () {
    expect(Vin::isValid('KLAJA69EDAK7399371'))->toBeFalse();
});

it('rejects a VIN containing I, O or Q', function (string $vin) {
    expect(Vin::isValid($vin))->toBeFalse();
})->with(['IAAAAAAAAAAAAAAAA', 'OAAAAAAAAAAAAAAAA', 'QAAAAAAAAAAAAAAAA']);

it('rejects a VIN with symbols or spaces', function (string $vin) {
    expect(Vin::isValid($vin))->toBeFalse();
})->with(['KLAJA69ED-K739937', 'KLAJA69ED K739937']);

it('normalizes lower-case input', function () {
    expect(Vin::normalize('klaja69edak739937'))->toBe('KLAJA69EDAK739937')
        ->and(Vin::isValid('klaja69edak739937'))->toBeTrue();
});

it('does not enforce the check digit unless requested', function () {
    expect(Vin::isValid('KLAJA69EDAK739937'))->toBeTrue()
        ->and(Vin::isValid('KLAJA69EDAK739937', requireCheckDigit: true))->toBeFalse();
});

it('rejects a VIN with a wrong check digit when required', function () {
    expect(Vin::isValid('KLAJA69E1AK739937', requireCheckDigit: true))->toBeFalse();
});

it('rejects empty values', function () {
    expect(Vin::isValid(''))->toBeFalse()
        ->and(Vin::isValid(null))->toBeFalse()
        ->and(Vin::isValid([]))->toBeFalse();
});
