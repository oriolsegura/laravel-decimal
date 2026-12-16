<?php

declare(strict_types=1);

namespace OriolSegura\Decimal;

use OriolSegura\Decimal\Exceptions\DecimalRepresentationOverflowException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;

/**
 * @internal
 */
final class DecimalLiteralParser
{
    /**
     * @return array{numeric-string, int}
     *
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public static function parse(string $literal): array
    {
        $literal = trim($literal);

        if (! preg_match('/\A([+-]?)([0-9]++)(?:\.([0-9]++))?(?:[eE]([+-]?[0-9]++))?\z/', $literal, $parts)) {
            throw new WrongDecimalFormatException($literal);
        }

        $coefficient = $parts[2] . ($parts[3] ?? '');
        $digits      = ltrim($coefficient, characters: '0');

        if ($digits === '') {
            return ['0', 0];
        }

        $leadingZeros = strlen($coefficient) - strlen($digits);
        $digits       = rtrim($digits, '0');
        $point        = strlen($parts[2]) - $leadingZeros;
        $sign         = $parts[1] === '-' ? '-' : '';

        if (isset($parts[4])) {
            $point = self::shiftPoint($point, self::parseExponent($parts[4]));
        }

        return self::format($digits, $point, $sign);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     */
    private static function parseExponent(string $exponent): int
    {
        $negative = $exponent[0] === '-';
        $digits   = ltrim($exponent, characters: '+-0');

        if ($digits === '') {
            return 0;
        }

        $limit = $negative
            ? substr((string) PHP_INT_MIN, 1)
            : (string) PHP_INT_MAX;

        if (
            strlen($digits) > strlen($limit)
            || (
                strlen($digits) === strlen($limit)
                && strcmp($digits, $limit) > 0
            )
        ) {
            throw new DecimalRepresentationOverflowException;
        }

        return (int) ($negative ? '-' . $digits : $digits);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     */
    private static function shiftPoint(int $point, int $exponent): int
    {
        if (($exponent > 0 && $point > PHP_INT_MAX - $exponent) || ($exponent < 0 && $point < PHP_INT_MIN - $exponent)) {
            throw new DecimalRepresentationOverflowException;
        }

        return $point + $exponent;
    }

    /**
     * @return array{numeric-string, int}
     *
     * @throws DecimalRepresentationOverflowException
     */
    private static function format(string $digits, int $point, string $sign): array
    {
        $length     = strlen($digits);
        $signLength = strlen($sign);

        if ($point >= $length) {
            if ($point > PHP_INT_MAX - $signLength) {
                throw new DecimalRepresentationOverflowException;
            }

            $integer  = $digits . str_repeat('0', $point - $length);
            $fraction = '';
        } elseif ($point <= 0) {
            if ($point < $length - (PHP_INT_MAX - $signLength - 2)) {
                throw new DecimalRepresentationOverflowException;
            }

            $integer  = '0';
            $fraction = str_repeat('0', -$point) . $digits;
        } else {
            if ($length > PHP_INT_MAX - $signLength - 1) {
                throw new DecimalRepresentationOverflowException;
            }

            $integer  = substr($digits, 0, length: $point);
            $fraction = substr($digits, $point);
        }

        $scale = strlen($fraction);

        /** @var numeric-string $value */
        $value = $sign . $integer . ($scale > 0 ? '.' . $fraction : '');

        return [$value, $scale];
    }
}
