<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DivisionInvariantTest extends TestCase
{
    #[Test]
    #[DataProvider('exactQuotientProvider')]
    public function exact_quotient_reconstructs_the_original_dividend(
        string $dividend,
        string $divisor,
        string $expected,
        int $scale,
    ): void {
        $original = Decimal::from($dividend);
        $quotient = $original->dividedBy($divisor);

        self::assertSame($expected, $quotient->toString());
        self::assertSame($scale, $quotient->getScale());
        self::assertSame($original->toString(), $quotient->times($divisor)->toString());
    }

    /** @return iterable<string, array{string, string, string, int}> */
    public static function exactQuotientProvider(): iterable
    {
        // 1 / 2^128 = 5^128 / 10^128, and conversely.
        $twoTo128  = '340282366920938463463374607431768211456';
        $fiveTo128 = '293873587705571876992184134305561419454666389193021880377187926569604314863681793212890625';

        yield 'power of two' => ['1', $twoTo128, '0.' . str_repeat('0', 38) . $fiveTo128, 128];
        yield 'power of five' => ['-1', $fiveTo128, '-0.' . str_repeat('0', 89) . $twoTo128, 128];

        // At the second block boundary, automatic rounding would lose digits for either prime.
        foreach ([63, 64, 65] as $exponent) {
            $twos  = bcpow('2', (string) $exponent, 0);
            $fives = bcpow('5', (string) $exponent, 0);

            yield "reciprocal of 2^{$exponent}" => ['1', $twos, '0.' . str_pad($fives, $exponent, '0', STR_PAD_LEFT), $exponent];
            yield "reciprocal of 5^{$exponent}" => ['1', $fives, '0.' . str_pad($twos, $exponent, '0', STR_PAD_LEFT), $exponent];
        }

        yield 'power of two exceeds power of five' => ['1', '200', '0.005', 3];
        yield 'two negative operands with mixed factors' => ['-1', '-320', '0.003125', 6];
        yield 'power of five exceeds power of two' => ['1', '1250', '0.0008', 4];
        yield 'negative divisor with mixed factors' => ['1', '-12800', '-0.000078125', 9];

        // 2^128 * 5^64 = 2^64 * 10^64. Its reciprocal is 5^64 / 10^128.
        yield 'large unequal multiplicities of two and five' => [
            '1', '18446744073709551616e64',
            '0.' . str_repeat('0', 83) . '542101086242752217003726400434970855712890625', 128,
        ];
        yield 'power of ten across a 400 digit magnitude gap' => [
            '1e-200', '1e200', '0.' . str_repeat('0', 399) . '1', 400,
        ];
        yield 'common factor larger than a native integer' => [
            '3' . str_repeat('0', 79) . '3', '8' . str_repeat('0', 79) . '8', '0.375', 3,
        ];
        yield 'large quotient with a fractional part' => [
            '2' . str_repeat('0', 100) . '.25', '2', '1' . str_repeat('0', 100) . '.125', 3,
        ];
        yield 'large negative quotient with a fractional part' => [
            '2' . str_repeat('0', 100) . '.25', '-2', '-1' . str_repeat('0', 100) . '.125', 3,
        ];
    }

    #[Test]
    #[DataProvider('repeatingQuotientProvider')]
    public function repeating_quotients_preserve_automatic_precision_at_extreme_magnitudes(
        string $dividend,
        string $divisor,
        string $expected,
        int $scale,
    ): void {
        $quotient = Decimal::from($dividend)->dividedBy($divisor);

        self::assertSame($expected, $quotient->toString());
        self::assertSame($scale, $quotient->getScale());
    }

    /** @return iterable<string, array{string, string, string, int}> */
    public static function repeatingQuotientProvider(): iterable
    {
        yield 'consecutive Fibonacci numbers are coprime' => [
            '280571172992510140037611932413038677189525', // F(200)
            '453973694165307953197296969697410619233826', // F(201)
            '0.61803398875', // The twelfth fractional digit rounds to zero.
            11,
        ];
        yield 'large repeating quotient keeps twelve fractional digits' => [
            '1e100', '3', str_repeat('3', 100) . '.' . str_repeat('3', 12), 12,
        ];
        yield 'dividend scale dominates minimum significant digits' => [
            '1.' . str_repeat('0', 99) . '1', '3', '0.' . str_repeat('3', 99) . '4', 100,
        ];
        yield 'divisor scale dominates minimum significant digits' => [
            '1', '3.00000000000000001', '0.33333333333333333', 17,
        ];
        yield 'odd factor remains after removing a large power of two' => [
            '1', '1020847100762815390390123822295304634368', // 3 × 2^128
            '0.' . str_repeat('0', 39) . '979578625685', 51,
        ];
        yield 'odd factor remains after removing a large power of five' => [
            '1', '2057115113939003138945288940138929936182664724351153162640315485987230204045772552490234375', // 7 × 5^128
            '0.' . str_repeat('0', 90) . '48611766703', 101, // The 102-place result ends in zero.
        ];
        yield 'even denominator above the block power still repeats' => [
            '1', '4294967298', // 2^32 + 2
            '0.000000000232830643545', 21,
        ];
        yield 'denominator above the block power of five still repeats' => [
            '1', '23383064365386962890635', // 5^32 + 10^20 + 10
            '0.' . str_repeat('0', 22) . '427659944126', 34,
        ];
        yield 'repeating quotient below a power of ten needs one more fractional place' => [
            '29', '3e20', '0.' . str_repeat('0', 19) . '966666666667', 31,
        ];
        yield 'repeating quotient above a power of ten needs one fewer fractional place' => [
            '31', '3e20', '0.' . str_repeat('0', 18) . '103333333333', 30,
        ];
        yield 'automatic rounding carries across a power of ten and removes fractional padding' => [
            '29999999999999', '3e33', '0.' . str_repeat('0', 19) . '1', 20,
        ];
        yield 'small positive repeating quotient rounds up' => [
            '2e-100', '3e100', '0.' . str_repeat('0', 200) . '666666666667', 212,
        ];
        yield 'small repeating quotient rounds up symmetrically for a negative divisor' => [
            '2e-100', '-3e100', '-0.' . str_repeat('0', 200) . '666666666667', 212,
        ];
    }

    #[Test]
    #[DataProvider('equivalentLiteralProvider')]
    public function division_is_invariant_under_equivalent_operand_notation(
        string $left,
        string $right,
        string $fixedLeft,
        string $fixedRight,
        null|int $requestedScale,
        string $expected,
        int $expectedScale,
    ): void {
        $dividend = Decimal::from($left);
        $results  = [
            'string divisor'         => $dividend->dividedBy($right, $requestedScale),
            'preconstructed divisor' => $dividend->dividedBy(Decimal::from($right), $requestedScale),
            'fixed-point operands'   => Decimal::from($fixedLeft)->dividedBy($fixedRight, $requestedScale),
        ];

        foreach ($results as $notation => $quotient) {
            self::assertSame($expected, $quotient->toString(), $notation);
            self::assertSame($expectedScale, $quotient->getScale(), $notation);
        }
    }

    /** @return iterable<string, array{string, string, string, string, null|int, string, int}> */
    public static function equivalentLiteralProvider(): iterable
    {
        yield 'large positive exponents cancel' => [
            '1e100', '1e99', '1' . str_repeat('0', 100), '1' . str_repeat('0', 99), null, '10', 0,
        ];
        yield 'large negative exponents cancel' => [
            '1e-100', '1e-101', '0.' . str_repeat('0', 99) . '1', '0.' . str_repeat('0', 100) . '1', null, '10', 0,
        ];
        yield 'opposite exponents produce a small exact quotient' => [
            '1e-100', '1e100', '0.' . str_repeat('0', 99) . '1', '1' . str_repeat('0', 100),
            null, '0.' . str_repeat('0', 199) . '1', 200,
        ];
        yield 'positive coefficients with different significands' => [
            '2.5e100', '5e99', '25' . str_repeat('0', 99), '5' . str_repeat('0', 99), null, '5', 0,
        ];
        yield 'negative coefficient with a terminating quotient' => [
            '-2.5e-100', '5e-99', '-0.' . str_repeat('0', 99) . '25', '0.' . str_repeat('0', 98) . '5',
            null, '-0.05', 2,
        ];
        yield 'redundant zeros in both operands' => ['001.2500e3', '2.50e2', '1250', '250', null, '5', 0];
        yield 'zero exponent and division by one' => ['-1.23400E+00', '1e-0', '-1.234', '1', null, '-1.234', 3];
        yield 'scientific dividend requires significant digits far below one' => [
            '1e-100', '3', '0.' . str_repeat('0', 99) . '1', '3', null, '0.' . str_repeat('0', 100) . str_repeat('3', 12), 112,
        ];
        yield 'scientific divisor requires significant digits far below one' => [
            '1', '3e100', '1', '3' . str_repeat('0', 100), null, '0.' . str_repeat('0', 100) . str_repeat('3', 12), 112,
        ];
        $midpointDividend = '1' . str_repeat('9', 60) . '.99';
        $roundedMidpoint  = '1' . str_repeat('0', 60);

        yield 'explicit midpoint carries across a large power of ten' => [
            $midpointDividend . 'e0', '2e0', $midpointDividend, '2', 2, $roundedMidpoint, 0,
        ];
        yield 'explicit negative midpoint carries away from zero across a large power of ten' => [
            $midpointDividend . 'e0', '-2e0', $midpointDividend, '-2', 2, '-' . $roundedMidpoint, 0,
        ];
        yield 'explicit half-up rounds a negative repeating quotient' => ['-2e-5', '3e0', '-0.00002', '3', 8, '-0.00000667', 8];
        yield 'explicit half-up with a negative repeating divisor' => ['2e-5', '-3e0', '0.00002', '-3', 8, '-0.00000667', 8];
        yield 'explicit half-up with two negative operands' => ['-2e-5', '-3e0', '-0.00002', '-3', 8, '0.00000667', 8];
        yield 'explicit scale rounds a tiny repeating quotient to canonical zero' => [
            '1e-100', '3', '0.' . str_repeat('0', 99) . '1', '3', 100, '0', 0,
        ];
    }

    #[Test]
    public function division_rejects_scientific_zero_even_with_an_extreme_exponent(): void
    {
        $this->expectException(DivisionByZeroException::class);

        Decimal::from('1e100')->dividedBy('-0.00e' . str_repeat('9', 100));
    }
}
