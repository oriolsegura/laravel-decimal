<?php

declare(strict_types=1);

namespace OriolSegura\Decimal;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use JsonSerializable;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\FractionalValueException;
use OriolSegura\Decimal\Exceptions\IntegerOverflowException;
use OriolSegura\Decimal\Exceptions\InvalidExpressionException;
use OriolSegura\Decimal\Exceptions\ScaleCannotBeNegativeException;
use OriolSegura\Decimal\Exceptions\UnknownMathematicalOperatorException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use Stringable;

/**
 * @author Oriol Segura <oriol.segura.nino@gmail.com>
 *
 * @immutable
 * An immutable Value Object for handling high-precision decimals in Laravel,
 * compatible with Eloquent casting and JSON serialization.
 * Provides a rich set of methods for arithmetic operations and comparisons while ensuring data integrity.
 */
final readonly class Decimal implements Castable, JsonSerializable, Stringable
{
    private function __construct(
        private string $value,
        private int $scale,
    ) {}

    /**
     * Create a new Decimal instance from a string, integer, or another Decimal.
     *
     * @throws WrongDecimalFormatException If the format is invalid.
     */
    public static function from(self|int|string|null $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_null($value)) {
            trigger_error('Passing null to Decimal::from() is deprecated and will throw a TypeError in future versions. Use Decimal::parse() instead.', E_USER_DEPRECATED);
            $value = 0;
        }

        [$strValue, $scale] = self::validateAndAnalyze($value);

        return new self($strValue, $scale);
    }

    /**
     * Create a new Decimal instance from a string, integer, or another Decimal.
     * Null is allowed and will return a zero-value Decimal.
     *
     * @throws WrongDecimalFormatException If the format is invalid.
     */
    public static function parse(self|int|string|null $value): self
    {
        return self::from($value ?? 0);
    }

    /**
     * Validate and normalize a decimal into its canonical representation.
     *
     * @return array{0: string, 1: int}
     *
     * @throws WrongDecimalFormatException
     */
    private static function validateAndAnalyze(int|string $value): array
    {
        if (is_int($value)) {
            return [(string) $value, 0];
        }

        $value = trim($value);

        if (! preg_match('/\A([+-]?)([0-9]+)(?:\.([0-9]+))?\z/', $value, $matches)) {
            throw new WrongDecimalFormatException($value);
        }

        $integer  = ltrim($matches[2], '0');
        $fraction = rtrim($matches[3] ?? '', '0');

        if ($integer === '') {
            $integer = '0';
        }

        if ($integer === '0' && $fraction === '') {
            return ['0', 0];
        }

        $prefix = $matches[1] === '-' ? '-' : '';
        $scale  = strlen($fraction);

        if ($scale === 0) {
            return [$prefix . $integer, 0];
        }

        return [$prefix . $integer . '.' . $fraction, $scale];
    }

    /**
     * Resolve a mathematical expression string into a Decimal instance.
     *
     * @throws InvalidExpressionException
     * @throws UnknownMathematicalOperatorException
     * @throws WrongDecimalFormatException
     */
    public static function resolve(string $expression): self
    {
        return (new ExpressionEvaluator)->evaluate($expression);
    }

    /**
     * Create a Decimal instance representing zero.
     */
    public static function zero(): self
    {
        return new self('0', 0);
    }

    /**
     * Get the caster class to use when casting from / to this cast target.
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new class implements CastsAttributes, SerializesCastableAttributes
        {
            public function get(Model $model, string $key, mixed $value, array $attributes): null|Decimal
            {
                return is_null($value) ? null : Decimal::from($value);
            }

            public function set(Model $model, string $key, mixed $value, array $attributes): null|string
            {
                return is_null($value) ? null : Decimal::from($value)->toString();
            }

            public function serialize(Model $model, string $key, mixed $value, array $attributes): null|string
            {
                return is_null($value) ? null : (string) $value;
            }
        };
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    // ──────────────────────────────
    // Accessors
    // ──────────────────────────────

    public function getScale(): int
    {
        return $this->scale;
    }

    // ──────────────────────────────
    // Comparisons
    // ──────────────────────────────

    /**
     * Return 0 if the two operands are equal, 1 if the <code>$this</code> is larger than <code>$other</code>, -1 otherwise.
     */
    public function cmp(self|int|string $other): int
    {
        $other = self::from($other);

        return bccomp(
            $this->value,
            $other->value,
            scale: max($this->scale, $other->scale),
        );
    }

    public function compare(self|int|string $other): int
    {
        return $this->cmp($other);
    }

    public function eq(self|int|string $other): bool
    {
        return $this->cmp($other) === 0;
    }

    public function equals(self|int|string $other): bool
    {
        return $this->eq($other);
    }

    public function ne(self|int|string $other): bool
    {
        return ! $this->eq($other);
    }

    public function doesNotEqual(self|int|string $other): bool
    {
        return $this->ne($other);
    }

    /**
     * @deprecated Use doesNotEqual() instead.
     */
    public function notEquals(self|int|string $other): bool
    {
        return $this->doesNotEqual($other);
    }

    /**
     * @deprecated Use doesNotEqual() to compare values or minus() to subtract.
     */
    public function diff(self|int|string $other): bool
    {
        return $this->doesNotEqual($other);
    }

    public function gt(self|int|string $other): bool
    {
        return $this->cmp($other) === 1;
    }

    public function greaterThan(self|int|string $other): bool
    {
        return $this->gt($other);
    }

    public function gte(self|int|string $other): bool
    {
        return $this->cmp($other) >= 0;
    }

    public function greaterThanOrEqual(self|int|string $other): bool
    {
        return $this->gte($other);
    }

    public function lt(self|int|string $other): bool
    {
        return $this->cmp($other) === -1;
    }

    public function lessThan(self|int|string $other): bool
    {
        return $this->lt($other);
    }

    public function lte(self|int|string $other): bool
    {
        return $this->cmp($other) <= 0;
    }

    public function lessThanOrEqual(self|int|string $other): bool
    {
        return $this->lte($other);
    }

    /**
     * @deprecated Use lessThanOrEqual() instead.
     */
    public function lessThanEqual(self|int|string $other): bool
    {
        return $this->lessThanOrEqual($other);
    }

    public function isZero(): bool
    {
        return $this->value === '0';
    }

    public function isPositive(): bool
    {
        return ! $this->isZero() && ! $this->isNegative();
    }

    public function isNegative(): bool
    {
        return $this->value[0] === '-';
    }

    public function isNonNegative(): bool
    {
        return ! $this->isNegative();
    }

    public function isNonPositive(): bool
    {
        return ! $this->isPositive();
    }

    public function isPositiveOrZero(): bool
    {
        return $this->isNonNegative();
    }

    public function isNegativeOrZero(): bool
    {
        return $this->isNonPositive();
    }

    /**
     * @deprecated Use isPositive() instead.
     */
    public function isStrictlyPositive(): bool
    {
        return $this->isPositive();
    }

    /**
     * @deprecated Use isNegative() instead.
     */
    public function isStrictlyNegative(): bool
    {
        return $this->isNegative();
    }

    public static function min(self|int|string $value, self|int|string ...$values): self
    {
        $min = self::from($value);

        foreach ($values as $val) {
            $val = self::from($val);

            if ($val->lt($min)) {
                $min = $val;
            }
        }

        return $min;
    }

    public static function max(self|int|string $value, self|int|string ...$values): self
    {
        $max = self::from($value);

        foreach ($values as $val) {
            $val = self::from($val);

            if ($val->gt($max)) {
                $max = $val;
            }
        }

        return $max;
    }

    // ──────────────────────────────
    // Arithmetic Operations
    // ──────────────────────────────

    public function plus(self|int|string $other, self|int|string ...$others): self
    {
        $other = self::from($other);
        $scale = max($this->scale, $other->scale);

        $result = self::from(bcadd(
            $this->value,
            $other->value,
            scale: $scale,
        ));

        foreach ($others as $value) {
            $result = $result->plus($value);
        }

        return $result;
    }

    public function add(self|int|string $other, self|int|string ...$others): self
    {
        return $this->plus($other, ...$others);
    }

    public function sum(self|int|string $other, self|int|string ...$others): self
    {
        return $this->plus($other, ...$others);
    }

    public function minus(self|int|string $other): self
    {
        $other = self::from($other);
        $scale = max($this->scale, $other->scale);

        return self::from(bcsub(
            $this->value,
            $other->value,
            scale: $scale,
        ));
    }

    public function take(self|int|string $other): self
    {
        return $this->minus($other);
    }

    public function subtract(self|int|string $other): self
    {
        return $this->minus($other);
    }

    public function times(self|int|string $other, self|int|string ...$others): self
    {
        $other = self::from($other);
        $scale = $this->scale + $other->scale;

        $result = self::from(bcmul(
            $this->value,
            $other->value,
            scale: $scale,
        ));

        foreach ($others as $value) {
            $result = $result->times($value);
        }

        return $result;
    }

    public function mul(self|int|string $other, self|int|string ...$others): self
    {
        return $this->times($other, ...$others);
    }

    public function multiply(self|int|string $other, self|int|string ...$others): self
    {
        return $this->times($other, ...$others);
    }

    /**
     * Divide the current value by another value.
     *
     * When no scale is provided:
     * - Terminating decimal expansions are represented exactly.
     * - Non-terminating decimal expansions are rounded using
     *   a magnitude-aware automatic scale.
     *
     * When a scale is explicitly provided, the result is
     * rounded to that scale using Half-Up Rounding.
     *
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     */
    /**
     * Divide the current value by another value.
     *
     * When no scale is provided, terminating decimal expansions
     * are represented exactly and non-terminating expansions
     * are rounded using a magnitude-aware automatic scale.
     *
     * When a scale is explicitly provided, the result is
     * rounded using Half-Up Rounding.
     *
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     */
    public function dividedBy(self|int|string $other, null|int $scale = null): self
    {
        return (new DecimalDivider)->divide(
            $this,
            self::from($other),
            scale: $scale,
        );
    }

    /**
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     */
    public function div(self|int|string $other, null|int $scale = null): self
    {
        return $this->dividedBy($other, scale: $scale);
    }

    /**
     * Return the remainder of a division truncated towards zero.
     *
     * A non-zero remainder has the same sign as the dividend.
     *
     * @throws DivisionByZeroException
     */
    public function mod(self|int|string $other): self
    {
        $other = self::from($other);

        if ($other->isZero()) {
            throw new DivisionByZeroException;
        }

        return self::from(bcmod(
            $this->value,
            $other->value,
            scale: max($this->scale, $other->scale),
        ));
    }

    /**
     * @throws DivisionByZeroException
     */
    public function modulo(self|int|string $other): self
    {
        return $this->mod($other);
    }

    /**
     * @throws DivisionByZeroException
     */
    public function remainder(self|int|string $other): self
    {
        return $this->mod($other);
    }

    // ──────────────────────────────
    // Unary Operations
    // ──────────────────────────────

    /**
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     */
    public function inverse(null|int $scale = null): self
    {
        return self::from('1')->dividedBy($this, scale: $scale);
    }

    /**
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     */
    public function inv(null|int $scale = null): self
    {
        return $this->inverse(scale: $scale);
    }

    /**
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     */
    public function reciprocal(null|int $scale = null): self
    {
        return $this->inverse(scale: $scale);
    }

    public function negate(): self
    {
        if ($this->isZero()) {
            return $this;
        }

        return new self(
            $this->isNegative()
                ? substr($this->value, 1)
                : '-' . $this->value,
            $this->scale,
        );
    }

    public function neg(): self
    {
        return $this->negate();
    }

    public function abs(): self
    {
        if ($this->isNegative()) {
            return $this->negate();
        }

        return $this;
    }

    // ──────────────────────────────
    // Rounding & Truncation
    // ──────────────────────────────

    /**
     * Round towards zero at the given scale.
     *
     * @throws ScaleCannotBeNegativeException
     */
    public function truncate(int $scale = 0): self
    {
        if ($scale < 0) {
            throw new ScaleCannotBeNegativeException($scale);
        }

        return self::from(bcadd($this->value, '0', $scale));
    }

    /**
     * Round to the given scale using Half-Up Rounding.
     *
     * @throws ScaleCannotBeNegativeException
     */
    public function round(int $scale = 0): self
    {
        if ($scale < 0) {
            throw new ScaleCannotBeNegativeException($scale);
        }

        if ($scale >= $this->scale) {
            return $this;
        }

        $modifier = '0.' . str_repeat('0', $scale) . '5';

        if ($this->isNegative()) {
            return self::from(bcsub($this->value, $modifier, $scale));
        }

        return self::from(bcadd($this->value, $modifier, $scale));
    }

    /**
     * Round towards positive infinity at the given scale.
     *
     * @throws ScaleCannotBeNegativeException
     */
    public function ceil(int $scale = 0): self
    {
        if ($scale < 0) {
            throw new ScaleCannotBeNegativeException($scale);
        }

        if ($scale >= $this->scale) {
            return $this;
        }

        $truncated = bcadd($this->value, '0', $scale);

        return match (bccomp($this->value, $truncated, $this->scale)) {
            1       => self::from(bcadd($truncated, $scale > 0 ? '0.' . str_repeat('0', $scale - 1) . '1' : '1', $scale)),
            default => self::from($truncated),
        };
    }

    /**
     * Round towards negative infinity at the given scale.
     *
     * @throws ScaleCannotBeNegativeException
     */
    public function floor(int $scale = 0): self
    {
        return $this->negate()->ceil(scale: $scale)->negate();
    }

    /**
     * @throws ScaleCannotBeNegativeException
     *
     * @deprecated Use ceil() instead.
     */
    public function roundUp(int $scale = 0): self
    {
        return $this->ceil(scale: $scale);
    }

    // ──────────────────────────────
    // Type Predicates & Conversions
    // ──────────────────────────────

    /**
     * Check if the value represents a whole number (has no significant decimals).
     *
     * Relies on validateAndAnalyze to adjust the scale correctly.
     */
    public function isInteger(): bool
    {
        return $this->scale === 0;
    }

    /**
     * Convert a whole number within the native PHP integer range.
     *
     * @throws FractionalValueException If the value has a fractional part.
     * @throws IntegerOverflowException If the value is outside the native PHP integer range.
     */
    public function toInt(): int
    {
        if (! $this->isInteger()) {
            throw new FractionalValueException($this->value);
        }

        if ($this->lt(PHP_INT_MIN) || $this->gt(PHP_INT_MAX)) {
            throw new IntegerOverflowException($this->value);
        }

        return (int) $this->value;
    }

    /**
     * Convert the value to a native PHP float.
     *
     * @warning Precision is likely to be lost due to IEEE 754 limitations. It may overflow or underflow for very large or very small values.
     */
    public function toFloat(): float
    {
        return (float) $this->value;
    }

    /**
     * Converts the value to a native PHP string.
     */
    public function toString(): string
    {
        return $this->value;
    }
}
