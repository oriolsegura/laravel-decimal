# Laravel Decimal

[![Latest Version on Packagist](https://img.shields.io/packagist/v/oriolsegura/laravel-decimal.svg?style=flat-square&color=blue)](https://packagist.org/packages/oriolsegura/laravel-decimal)
![PHP Version](https://img.shields.io/badge/PHP-%E2%89%A58.2-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel Version](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-FF2D20?style=flat-square&logo=laravel)
![License](https://img.shields.io/packagist/l/oriolsegura/laravel-decimal.svg?style=flat-square)
[![Tests](https://img.shields.io/github/actions/workflow/status/oriolsegura/laravel-decimal/tests.yml?style=flat-square&branch=master&label=tests)](https://github.com/oriolsegura/laravel-decimal/actions)
[![Code Coverage](https://img.shields.io/codecov/c/github/oriolsegura/laravel-decimal?style=flat-square&logo=codecov)](https://codecov.io/gh/oriolsegura/laravel-decimal)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat-square&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Foriolsegura%2Flaravel-decimal%2Fmaster)](https://dashboard.stryker-mutator.io/reports/github.com/oriolsegura/laravel-decimal/master)
[![Total Downloads](https://img.shields.io/packagist/dt/oriolsegura/laravel-decimal.svg?style=flat-square)](https://packagist.org/packages/oriolsegura/laravel-decimal)

**A lightweight, immutable Value Object for high-precision decimal arithmetic in Laravel.**

Uses `bcmath` internally to guarantee numerical correctness — essential for financial applications where floating-point errors are unacceptable.

## 🚀 Why This Package Matters

Floating-point arithmetic is fundamentally imprecise. This library solves that problem cleanly:

- **Financial-grade precision**: Perfect for money, pricing, accounting, and market data.
- **Immutable & Type-Safe**: Designed with Value Object principles in mind.
- **Production-focused**: Built with rigorous quality practices.

Featured on [Laravel News](https://laravel-news.com).

### Quality & Correctness Pipeline
- **Mutation Testing** with [Infection](https://github.com/infection/infection).

## ⚠️ The Problem with Floats

Floating-point arithmetic is not precise because IEEE 754 standard cannot represent all decimal fractions exactly.

Some examples of this issue:

```php
echo sprintf("%.17f", 0.1 + 0.2); // 0.30000000000000004 ❌

echo var_dump(0.3 === (0.1 + 0.2)); // bool(false) ❌
````

## 🛠️ Requirements

- PHP 8.2+
- Laravel 11.0+ / 12.0+ / 13.0+
- `ext-bcmath`

## Installation

```bash
composer require oriolsegura/laravel-decimal
```

## Eloquent Integration

This package shines when used with Eloquent models. You can store values as precise decimals (or strings) in your database and work with Decimal objects automatically in your code.

```php
use Illuminate\Database\Eloquent\Model;
use OriolSegura\Decimal\Decimal;

class Product extends Model
{
    protected $casts = [
        'price' => Decimal::class, // <-- Automatic casting
    ];
}


// Enjoy seamless precision!

$product = Product::create([
    'price' => '19.99',
]);

$product->price = $product->price->add('5.50');
$product->save();
```

## Usage Highlights

### Creation & Arithmetic

You can create a Decimal from a string, integer or another Decimal. Strings
accept a signed or unsigned integer or fixed-point coefficient, optionally
followed by `e` or `E` and a signed or unsigned integer exponent. For example,
`Decimal::from('12.50e-1')->toString()` returns `'1.25'`.
Scientific notation expands to a canonical fixed-point string. Arithmetic,
Eloquent casts, and JSON serialization preserve that representation.

Decimal values can exceed the native PHP integer range. For a nonzero
coefficient, the exponent, decimal point position, scale, and fixed-point
string length must fit in native integers. If one of these calculations exceeds
that range, construction throws `DecimalRepresentationOverflowException`.
A valid zero coefficient normalizes directly to `0` for any exponent.
Malformed literals throw `WrongDecimalFormatException`.

A short literal can expand into a very large string. A representable length
does not guarantee that PHP can allocate the result or its temporary strings.
For untrusted input, enforce limits on both the input length and the expanded
fixed-point length before constructing a Decimal.

```php
$val = Decimal::from('10.50');

$result = $val->plus('5.50')
              ->minus(2)  // you could also use the string "2" but using integers when
              ->times(2); // possible is a good practice because they are parsed faster

echo $val; // "10.5" (original value remains unchanged)
echo $result; // "28" (new Decimal instance with the result)
```

Additionally, a `Decimal::zero()` static method is available for convenience.

#### Migrating nullable construction to v1.0.0

Starting in v1.0.0, `Decimal::from(null)` throws a `TypeError`. Replace
`Decimal::from($value)` with `Decimal::parse($value)` wherever a nullable input
should produce zero. Nullable Eloquent attributes cast to `Decimal` continue
to preserve `null`.

### Safe Expression Evaluator

Laravel Decimal includes a robust, zero-dependency mathematical expression parser based on the [Shunting yard algorithm](https://en.wikipedia.org/wiki/Shunting_yard_algorithm).

```php
echo Decimal::resolve('(10.5 + 2) * -1.5 / 2'); // '-9.375'
```

Expressions use decimal literals, parentheses, and the binary operators `+`,
`-`, `*`, and `/`. Multiplication and division bind more tightly than
addition and subtraction. Operators at the same precedence evaluate from left
to right.

A literal has one or more digits (`0`–`9`), optionally followed by a decimal
point and one or more digits. A single unary `+` or `-` may precede a literal,
including after a binary operator (`10 - -2`). Whitespace can separate tokens,
including a unary sign and its literal. A scientific literal such as `1e-3`
must keep its exponent and exponent sign together with the coefficient. Repeated unary
signs, signed groups such as `-(2 + 3)`, implicit multiplication, and function
calls are unsupported.

Thanks to the `__toString()` implementation, you can even interpolate existing Decimal instances directly into your expression strings for ultimate readability:

```php
$base    = Decimal::from('100');
$taxRate = Decimal::from('0.21');

echo Decimal::resolve("$base + ($base * $taxRate)"); // '121'
```

### Division & Rounding

Automatic division returns an exact result whenever the quotient terminates. For example, dividing `1` by `1099511627776` (2⁴⁰) returns `0.0000000000009094947017729282379150390625` with a scale of 40.

For repeating quotients, automatic division starts with the largest of the two operand scales and `OriolSegura\DIV_SCALE` (12). It increases that scale when needed to retain `OriolSegura\DIV_PRECISION` significant digits (12). For a quotient smaller than one in magnitude, this means allowing for any leading fractional zeros before counting significant digits. For example, `1 / 30000000000000` has 13 leading fractional zeros, so it uses 25 decimal places and rounds half up.

A nonzero quotient stays nonzero with automatic precision. A zero dividend returns canonical zero, and `getScale()` reports the normalized result scale after trailing zeros are removed.

Automatic division reduces the integer coefficients with BCMath and checks the reduced denominator for factors other than 2 and 5. This determines the exact scale for terminating quotients. The scale grows with the denominator's factor counts and the difference in operand scales. For repeating quotients, the magnitude calculation scans the operand strings and BCMath computes one extra quotient digit for rounding. The calculation uses one division of the original operands and has no separate fixed scale cap.

Pass `$scale` explicitly to select the rounding scale yourself. A small nonzero quotient can round to zero at an explicit scale.

```php
echo Decimal::from(2)->div(3, scale: 2); // "0.67"
echo Decimal::from(1)->dividedBy('10000000000000'); // "0.0000000000001"
echo Decimal::from(1)->dividedBy('10000000000000', scale: 12); // "0"
```

#### Migrating automatic division to v1.0.0

Small repeating quotients may gain digits or become nonzero, and terminating quotients may gain digits at any magnitude. This applies to `dividedBy()`, `div()`, the reciprocal methods, and division in `Decimal::resolve()`. For a direct division call that needs the pre-v1.0.0 rounding behavior, pass the old calculation scale explicitly with `scale: max($dividend->getScale(), $divisor->getScale(), \OriolSegura\DIV_SCALE)`. Division expressions use automatic precision.

### Canonical methods and supported aliases

Prefer the canonical names in new code. Arithmetic names read naturally with an operand, such as `plus()` and `dividedBy()`. Comparisons use descriptive names and symmetric pairs, such as `greaterThanOrEqual()` and `lessThanOrEqual()`.

#### Arithmetic and transformations

- `plus(int|self|string $other, int|self|string ...$others)` (aliases: `add`, `sum`)
- `minus(int|self|string $other)` (aliases: `take`, `subtract`)
- `times(int|self|string $other, int|self|string ...$others)` (aliases: `mul`, `multiply`)
- `dividedBy(int|self|string $other, null|int $scale = null)` (alias: `div`)
- `inverse(null|int $scale = null)` (aliases: `inv`, `reciprocal`)
- `mod(int|self|string $other)` (aliases: `modulo`, `remainder`)
- `negate()` (alias: `neg`)
- `abs()`

#### Comparisons and sign predicates

- `cmp(int|self|string $other)` (alias: `compare`)
- `eq(int|self|string $other)` (alias: `equals`)
- `ne(int|self|string $other)` (alias: `doesNotEqual`)
- `gt(int|self|string $other)` (alias: `greaterThan`)
- `gte(int|self|string $other)` (alias: `greaterThanOrEqual`)
- `lt(int|self|string $other)` (alias: `lessThan`)
- `lte(int|self|string $other)` (alias: `lessThanOrEqual`)
- `isZero()`
- `isPositive()`
- `isNegative()`
- `isNonNegative()` (alias: `isPositiveOrZero`)
- `isNonPositive()` (alias: `isNegativeOrZero`)
- `Decimal::min(int|self|string $value, int|self|string ...$values)`
- `Decimal::max(int|self|string $value, int|self|string ...$values)`

#### Truncation and rounding

- `truncate(int $scale = 0)`
- `round(int $scale = 0)`
- `floor(int $scale = 0)`
- `ceil(int $scale = 0)`

### Migrating deprecated aliases

The aliases below remain callable with their existing behavior. PHPDoc deprecations let IDEs and static analyzers suggest replacements. Any removal requires a future major release.

| Deprecated call | Replacement |
| --- | --- |
| `$decimal->roundUp($scale)` | `$decimal->ceil($scale)` |
| `$decimal->lessThanEqual($other)` | `$decimal->lessThanOrEqual($other)` |
| `$decimal->notEquals($other)` | `$decimal->doesNotEqual($other)` |
| `$decimal->diff($other)` | `$decimal->doesNotEqual($other)` for the same boolean result |
| `$decimal->isStrictlyPositive()` | `$decimal->isPositive()` |
| `$decimal->isStrictlyNegative()` | `$decimal->isNegative()` |

Use `$decimal->minus($other)` when you need the arithmetic difference as a `Decimal`.

### Migrating sign predicates in the next major release

`isPositive()` now means greater than zero, and `isNegative()` means less than zero. Both return `false` for zero, including inputs such as `'-0.000'`.

If your code relied on zero being included, use these replacements when upgrading.

| Previous call | Replacement that includes zero |
| --- | --- |
| `$decimal->isPositive()` | `$decimal->isNonNegative()` or `$decimal->isPositiveOrZero()` |
| `$decimal->isNegative()` | `$decimal->isNonPositive()` or `$decimal->isNegativeOrZero()` |

### Operate with Collections

Both the sum and multiplication methods leverage PHP's variadic arguments, making them incredibly easy to apply to collections:

```php
$sum = $initial->sum(...$collection->pluck('value'));
// or if no initial value is needed:
$sum = Decimal::zero()->sum(...$collection->pluck('value'));
```

This clean syntax completely replaces the traditional, much more verbose `reduce` pattern:

```php
$sum = $collection->reduce(function (Decimal $carry, $item): Decimal {
    return $carry->plus($item->value);
}, initial: $initial);
```

Which can be even simpler thanks to the helper function:

```php
use function OriolSegura\sum;
$sum = sum($collection->pluck('value'));
$sum = sum($collection->pluck('value'), initial: 64);
```

## Testing

- `tests/Unit` covers Decimal operations, expression evaluation, caster contracts, exception messages, and pure helpers with PHPUnit.
- `tests/Integration` covers Eloquent assignment, serialization, dirty tracking, persistence, and helpers that accept Illuminate types. Only persistence boots Testbench and creates an in-memory SQLite schema.
- `tests/Fixtures` contains the shared model and DTO.

Use final test classes and public snake_case methods returning `void` with PHPUnit's `#[Test]` attribute. For independent cases, use `#[DataProvider]` with a public static camelCase method ending in `Provider` that yields named datasets. Use explicit expected decimal strings, strict assertions, and deterministic inputs. Reserve object identity assertions for intentional instance reuse.

```bash
composer test
vendor/bin/phpunit --list-tests
vendor/bin/phpunit --testsuite Unit
vendor/bin/phpunit --testsuite Integration
composer test-f division_by_one_reuses_existing_instance
composer test-c
composer test-i
composer lint
composer analyse
composer test-matrix
```

Run `composer analyse` after installing the development dependencies to check source, helpers, and tests at PHPStan level 10. Larastan checks the Eloquent contracts, and the analysis targets PHP 8.2.

Run `composer benchmark` for the performance suite. See the [benchmarking guide](docs/benchmarking.md) for filters, reports, and baseline comparisons.

The SQLite persistence fixture uses TEXT affinity so a fresh query returns the decimal string accepted by the caster. A SQLite column with NUMERIC affinity, including `DECIMAL`, can return fractional values as floats. The current caster passes those floats to `Decimal::from()`, which throws `TypeError`. The round-trip assertions cover text-backed storage.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE).
