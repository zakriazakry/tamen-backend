<?php

use App\Support\Money;

it('normalizes amounts to three decimals as strings', function () {
    expect(Money::normalize('5'))->toBe('5.000')
        ->and(Money::normalize('5.5'))->toBe('5.500')
        ->and(Money::normalize('5.5678'))->toBe('5.568')
        ->and(Money::normalize(10))->toBe('10.000');
});

it('adds and subtracts without floating point error', function () {
    expect(Money::add('0.1', '0.2'))->toBe('0.300')
        ->and(Money::sub('10.000', '3.333'))->toBe('6.667');
});

it('compares and classifies amounts', function () {
    expect(Money::compare('25.000', '25.000'))->toBe(0)
        ->and(Money::compare('24.999', '25.000'))->toBe(-1)
        ->and(Money::isPositive('0.001'))->toBeTrue()
        ->and(Money::isZero('0.000'))->toBeTrue()
        ->and(Money::isNegative('-0.001'))->toBeTrue();
});

it('rejects non-numeric amounts', function () {
    expect(fn () => Money::normalize('abc'))->toThrow(InvalidArgumentException::class);
});
