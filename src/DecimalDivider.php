<?php

declare(strict_types=1);

namespace OriolSegura\Decimal;

use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\ScaleCannotBeNegativeException;

use const OriolSegura\DIV_PRECISION;
use const OriolSegura\DIV_SCALE;

/**
 * Performs exact and rounded decimal division using arbitrary-precision arithmetic.
 *
 * @internal
 */
final class DecimalDivider
{
    /**
     * Divide two decimal values.
     *
     * When no scale is provided, terminating decimal expansions
     * are represented exactly and non-terminating expansions
     * are rounded using a magnitude-aware automatic scale.
     *
     * When a scale is explicitly provided, the quotient is
     * rounded to that scale using Half-Up Rounding.
     *
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     */
    public function divide(
        Decimal $dividend,
        Decimal $divisor,
        null|int $scale = null,
    ): Decimal {
        if ($scale !== null && $scale < 0) {
            throw new ScaleCannotBeNegativeException($scale);
        }

        if ($divisor->isZero()) {
            throw new DivisionByZeroException;
        }

        if ($dividend->isZero()) {
            return $dividend;
        }

        if (
            $divisor->equals(1)
            && ($scale === null || $scale >= $dividend->getScale())
        ) {
            return $dividend;
        }

        if ($scale !== null) {
            return $this->divideRounded(
                $dividend,
                $divisor,
                $scale,
            );
        }

        $exactScale = $this->terminatingDivisionScale(
            $dividend,
            $divisor,
        );

        if ($exactScale !== null) {
            return $this->divideExact(
                $dividend,
                $divisor,
                $exactScale,
            );
        }

        return $this->divideRounded(
            $dividend,
            $divisor,
            $this->automaticDivisionScale($dividend, $divisor),
        );
    }

    /**
     * Divide two decimals at a scale known to represent
     * their quotient exactly.
     */
    private function divideExact(
        Decimal $dividend,
        Decimal $divisor,
        int $scale,
    ): Decimal {
        return Decimal::from(bcdiv(
            $dividend->toString(),
            $divisor->toString(),
            scale: $scale,
        ));
    }

    /**
     * Divide two decimals using Half-Up Rounding.
     *
     * One additional fractional digit is calculated
     * to determine the rounding direction.
     */
    private function divideRounded(
        Decimal $dividend,
        Decimal $divisor,
        int $scale,
    ): Decimal {
        $quotient = bcdiv(
            $dividend->toString(),
            $divisor->toString(),
            scale: $scale + 1,
        );

        return Decimal::from($quotient)->round(scale: $scale);
    }

    /**
     * Determine the exact fractional scale of a terminating
     * quotient, or return null if its expansion is non-terminating.
     *
     * A reduced fraction has a terminating decimal expansion
     * if and only if its denominator has no prime factors
     * other than two and five.
     */
    private function terminatingDivisionScale(
        Decimal $dividend,
        Decimal $divisor,
    ): null|int {
        $numerator   = $this->unsignedCoefficient($dividend);
        $denominator = $this->unsignedCoefficient($divisor);

        $gcd = $this->greatestCommonDivisor($numerator, $denominator);

        $denominator = bcdiv($denominator, $gcd, scale: 0);

        // Remove common powers of two and five.
        $remaining = rtrim($denominator, characters: '0');
        $tens      = strlen($denominator) - strlen($remaining);

        [$remaining, $twos]  = $this->extractPrimeFactors($remaining, '2');
        [$remaining, $fives] = $this->extractPrimeFactors($remaining, '5');

        if ($remaining !== '1') {
            return null;
        }

        return max(
            0,
            $tens + max($twos, $fives)
            + $dividend->getScale()
            - $divisor->getScale(),
        );
    }

    /**
     * Determine the automatic scale of a non-terminating
     * quotient, preserving both the minimum fractional scale
     * and the minimum significant-digit precision.
     */
    private function automaticDivisionScale(
        Decimal $dividend,
        Decimal $divisor,
    ): int {
        $minimumScale = max(
            $dividend->getScale(),
            $divisor->getScale(),
            DIV_SCALE,
        );

        $quotientExponent = $this->quotientExponent(
            $dividend,
            $divisor,
        );

        return max(
            $minimumScale,
            DIV_PRECISION - $quotientExponent - 1,
        );
    }

    /**
     * Determine the base-ten scientific exponent of
     * the absolute quotient without performing division.
     *
     * Both operands must be non-zero.
     */
    private function quotientExponent(
        Decimal $dividend,
        Decimal $divisor,
    ): int {
        [$dividendExponent, $dividendSignificand] = $this->scientificComponents($dividend);
        [$divisorExponent, $divisorSignificand]   = $this->scientificComponents($divisor);

        $exponent = $dividendExponent - $divisorExponent;

        // A significand ratio below one requires normalization by shifting the quotient exponent one place lower.
        if (strcmp($dividendSignificand, $divisorSignificand) < 0) {
            $exponent--;
        }

        return $exponent;
    }

    /**
     * Return the scientific exponent and significand digits
     * of a non-zero decimal's absolute value.
     *
     * Trailing zeros are removed from the significand so
     * lexicographic comparison is equivalent to comparing
     * significands with implicit right padding.
     *
     * @return array{int, string}
     */
    private function scientificComponents(Decimal $decimal): array
    {
        $coefficient = $this->unsignedCoefficient($decimal);

        return [
            strlen($coefficient) - $decimal->getScale() - 1,
            rtrim($coefficient, characters: '0'),
        ];
    }

    /**
     * Return the unsigned integer coefficient of a decimal,
     * without leading zeros.
     *
     * @return numeric-string
     */
    private function unsignedCoefficient(Decimal $decimal): string
    {
        $coefficient = ltrim(
            str_replace('.', '', $decimal->toString()),
            characters: '-0',
        );

        /** @var numeric-string $digits */
        $digits = $coefficient === '' ? '0' : $coefficient;

        return $digits;
    }

    /**
     * Compute the greatest common divisor of two non-negative
     * integers using the Euclidean algorithm.
     *
     * @param  numeric-string  $a
     * @param  numeric-string  $b
     * @return numeric-string
     */
    private function greatestCommonDivisor(
        string $a,
        string $b,
    ): string {
        while (bccomp($b, '0', scale: 0) !== 0) {
            [$a, $b] = [$b, bcmod($a, $b, scale: 0)];
        }

        return $a;
    }

    /**
     * Remove all occurrences of a prime factor from a
     * positive integer.
     *
     * Return the remaining integer and the multiplicity
     * of the extracted prime factor.
     *
     * @return array{string, int}
     */
    private function extractPrimeFactors(
        string $value,
        string $prime,
    ): array {
        $exponent = 0;

        while (bcmod($value, $prime, scale: 0) === '0') {
            $value = bcdiv($value, $prime, scale: 0);
            $exponent++;
        }

        return [$value, $exponent];
    }
}
