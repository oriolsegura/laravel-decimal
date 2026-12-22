<?php

declare(strict_types=1);

namespace OriolSegura\Decimal;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use JsonSerializable;
use OriolSegura\Decimal\Exceptions\DecimalRepresentationOverflowException;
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
    /** @param numeric-string $value */
    private function __construct(
        private string $value,
        private int $scale,
    ) {}

    /**
     * Create a Decimal from an integer or a fixed-point or scientific literal.
     * An existing Decimal is returned as-is.
     *
     * @throws DecimalRepresentationOverflowException If the literal exceeds fixed-point representation limits.
     * @throws WrongDecimalFormatException If the format is invalid.
     */
    public static function from(int|self|string $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_int($value)) {
            return new self((string) $value, 0);
        }

        [$strValue, $scale] = DecimalLiteralParser::parse($value);

        return new self($strValue, $scale);
    }

    /**
     * Create a Decimal from the same inputs as from(), or return zero for null.
     *
     * @throws DecimalRepresentationOverflowException If the literal exceeds fixed-point representation limits.
     * @throws WrongDecimalFormatException If the format is invalid.
     */
    public static function parse(null|int|self|string $value): self
    {
        return self::from($value ?? 0);
    }

    /**
     * Resolve a mathematical expression string into a Decimal instance.
     *
     * @throws DecimalRepresentationOverflowException
     * @throws DivisionByZeroException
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
     * Return the Eloquent caster for this value object. The cast has no options.
     *
     * @param  array<array-key, mixed>  $arguments  Arguments supplied by Eloquent
     * @return CastsAttributes<Decimal, Decimal|int|string>&SerializesCastableAttributes
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new /** @implements CastsAttributes<Decimal, Decimal|int|string> */ class implements CastsAttributes, SerializesCastableAttributes
        {
            /**
             * @throws \TypeError If the stored value is outside the accepted input types.
             * @throws DecimalRepresentationOverflowException
             * @throws WrongDecimalFormatException
             */
            public function get(Model $model, string $key, mixed $value, array $attributes): null|Decimal
            {
                // @phpstan-ignore argument.type (The factory enforces its native type at this boundary)
                return is_null($value) ? null : Decimal::from($value);
            }

            /**
             * @throws \TypeError If the assigned value is outside the accepted input types.
             * @throws DecimalRepresentationOverflowException
             * @throws WrongDecimalFormatException
             */
            public function set(Model $model, string $key, mixed $value, array $attributes): null|string
            {
                return is_null($value) ? null : Decimal::from($value)->toString();
            }

            public function serialize(Model $model, string $key, mixed $value, array $attributes): null|string
            {
                /** @var null|Decimal $value Eloquent passes the result of get() to the serializer */
                return is_null($value) ? null : (string) $value;
            }
        };
    }

    /** Return the canonical fixed-point string. */
    public function __toString(): string
    {
        return $this->value;
    }

    /** Return the canonical fixed-point string for JSON encoding. */
    public function jsonSerialize(): string
    {
        return $this->value;
    }

    // ──────────────────────────────
    // Accessors
    // ──────────────────────────────

    /** Return the number of fractional digits in the canonical value. */
    public function getScale(): int
    {
        return $this->scale;
    }

    // ──────────────────────────────
    // Comparisons
    // ──────────────────────────────

    /**
     * Return 0 if the two operands are equal, 1 if the <code>$this</code> is larger than <code>$other</code>, -1 otherwise.
     *
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function cmp(int|self|string $other): int
    {
        $other = self::from($other);

        return bccomp(
            $this->value,
            $other->value,
            scale: max($this->scale, $other->scale),
        );
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function compare(int|self|string $other): int
    {
        return $this->cmp($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function eq(int|self|string $other): bool
    {
        return $this->cmp($other) === 0;
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function equals(int|self|string $other): bool
    {
        return $this->eq($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function ne(int|self|string $other): bool
    {
        return ! $this->eq($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function doesNotEqual(int|self|string $other): bool
    {
        return $this->ne($other);
    }

    /**
     * @deprecated Use doesNotEqual() instead.
     *
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function notEquals(int|self|string $other): bool
    {
        return $this->doesNotEqual($other);
    }

    /**
     * @deprecated Use doesNotEqual() to compare values or minus() to subtract.
     *
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function diff(int|self|string $other): bool
    {
        return $this->doesNotEqual($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function gt(int|self|string $other): bool
    {
        return $this->cmp($other) === 1;
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function greaterThan(int|self|string $other): bool
    {
        return $this->gt($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function gte(int|self|string $other): bool
    {
        return $this->cmp($other) >= 0;
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function greaterThanOrEqual(int|self|string $other): bool
    {
        return $this->gte($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function lt(int|self|string $other): bool
    {
        return $this->cmp($other) === -1;
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function lessThan(int|self|string $other): bool
    {
        return $this->lt($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function lte(int|self|string $other): bool
    {
        return $this->cmp($other) <= 0;
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function lessThanOrEqual(int|self|string $other): bool
    {
        return $this->lte($other);
    }

    /**
     * @deprecated Use lessThanOrEqual() instead.
     *
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function lessThanEqual(int|self|string $other): bool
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

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public static function min(int|self|string $value, int|self|string ...$values): self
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

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public static function max(int|self|string $value, int|self|string ...$values): self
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

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function plus(int|self|string $other, int|self|string ...$others): self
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

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function add(int|self|string $other, int|self|string ...$others): self
    {
        return $this->plus($other, ...$others);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function sum(int|self|string $other, int|self|string ...$others): self
    {
        return $this->plus($other, ...$others);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function minus(int|self|string $other): self
    {
        $other = self::from($other);
        $scale = max($this->scale, $other->scale);

        return self::from(bcsub(
            $this->value,
            $other->value,
            scale: $scale,
        ));
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function take(int|self|string $other): self
    {
        return $this->minus($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function subtract(int|self|string $other): self
    {
        return $this->minus($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function times(int|self|string $other, int|self|string ...$others): self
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

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function mul(int|self|string $other, int|self|string ...$others): self
    {
        return $this->times($other, ...$others);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    public function multiply(int|self|string $other, int|self|string ...$others): self
    {
        return $this->times($other, ...$others);
    }

    /**
     * Divide the current value by another value.
     *
     * Automatic division preserves terminating quotients exactly. For a repeating
     * quotient, the calculation scale accounts for both operand scales, the
     * minimum fractional scale and the minimum significant-digit precision.
     * A non-negative explicit scale selects the rounding scale. Rounded results
     * use Half-Up Rounding. The returned Decimal uses its normalized scale.
     *
     * @throws DecimalRepresentationOverflowException
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     * @throws WrongDecimalFormatException
     */
    public function dividedBy(int|self|string $other, null|int $scale = null): self
    {
        return (new DecimalDivider)->divide(
            $this,
            self::from($other),
            scale: $scale,
        );
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws DivisionByZeroException
     * @throws ScaleCannotBeNegativeException
     * @throws WrongDecimalFormatException
     */
    public function div(int|self|string $other, null|int $scale = null): self
    {
        return $this->dividedBy($other, scale: $scale);
    }

    /**
     * Return the remainder of a division truncated towards zero.
     *
     * A non-zero remainder has the same sign as the dividend.
     *
     * @throws DecimalRepresentationOverflowException
     * @throws DivisionByZeroException
     * @throws WrongDecimalFormatException
     */
    public function mod(int|self|string $other): self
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
     * @throws DecimalRepresentationOverflowException
     * @throws DivisionByZeroException
     * @throws WrongDecimalFormatException
     */
    public function modulo(int|self|string $other): self
    {
        return $this->mod($other);
    }

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws DivisionByZeroException
     * @throws WrongDecimalFormatException
     */
    public function remainder(int|self|string $other): self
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

        /** @var numeric-string $negated */
        $negated = $this->isNegative() ? substr($this->value, 1) : '-' . $this->value;

        return new self($negated, $this->scale);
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

        /** @var non-falsy-string&numeric-string $modifier */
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

        if (bccomp($this->value, $truncated, $this->scale) !== 1) {
            return self::from($truncated);
        }

        /** @var non-falsy-string&numeric-string $unit */
        $unit = $scale > 0 ? '0.' . str_repeat('0', $scale - 1) . '1' : '1';

        return self::from(bcadd($truncated, $unit, $scale));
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
     * Convert to a native PHP float. This conversion can lose precision,
     * overflow to infinity or underflow to zero.
     */
    public function toFloat(): float
    {
        return (float) $this->value;
    }

    /**
     * Return the canonical fixed-point string.
     *
     * @return numeric-string
     */
    public function toString(): string
    {
        return $this->value;
    }
}
