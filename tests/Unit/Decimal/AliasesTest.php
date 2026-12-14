<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AliasesTest extends TestCase
{
    #[Test]
    #[DataProvider('decimalAliasProvider')]
    public function decimal_aliases_forward_arguments(string $alias, string $canonical, string $value, array $arguments): void
    {
        $decimal = Decimal::from($value);

        self::assertSame($decimal->$canonical(...$arguments)->toString(), $decimal->$alias(...$arguments)->toString());
    }

    public static function decimalAliasProvider(): iterable
    {
        yield 'add with one operand' => ['add', 'plus', '10', [5]];
        yield 'sum with one operand' => ['sum', 'plus', '10', [5]];
        yield 'add with variadic operands' => ['add', 'plus', '10.5', [2, '3.05', Decimal::from('1.2')]];
        yield 'sum with variadic operands' => ['sum', 'plus', '10.5', ['2', 3, Decimal::from('2.000')]];
        yield 'take with one operand' => ['take', 'minus', '10', [5]];
        yield 'subtract with one operand' => ['subtract', 'minus', '10', [5]];
        yield 'mul with one operand' => ['mul', 'times', '10', [5]];
        yield 'multiply with one operand' => ['multiply', 'times', '10', [5]];
        yield 'mul with variadic operands' => ['mul', 'times', '2.5', [2, '1.5', Decimal::from('3.10')]];
        yield 'multiply with variadic operands' => ['multiply', 'times', '2.5', ['2', Decimal::from('0.5'), 4]];
        yield 'div with one operand' => ['div', 'dividedBy', '10', [5]];
        yield 'div with explicit scale' => ['div', 'dividedBy', '2', [3, 2]];
        yield 'modulo with one operand' => ['modulo', 'mod', '10', [6]];
        yield 'remainder with one operand' => ['remainder', 'mod', '10', [6]];
        yield 'inv with default arguments' => ['inv', 'inverse', '2', []];
        yield 'reciprocal with default arguments' => ['reciprocal', 'inverse', '2', []];
        yield 'inv with explicit scale' => ['inv', 'inverse', '6', [2]];
        yield 'reciprocal with explicit scale' => ['reciprocal', 'inverse', '6', [2]];
        yield 'neg with default arguments' => ['neg', 'negate', '5', []];
        yield 'ceil with default arguments' => ['ceil', 'roundUp', '5.2', []];
    }

    #[Test]
    #[DataProvider('comparisonAliasProvider')]
    public function comparison_aliases_forward_the_operand(string $alias, string $canonical, string $value, int $operand): void
    {
        $decimal = Decimal::from($value);

        self::assertSame($decimal->$canonical($operand), $decimal->$alias($operand));
    }

    public static function comparisonAliasProvider(): iterable
    {
        yield 'compare for equal operands' => ['compare', 'cmp', '10', 10];
        yield 'compare for greater left operand' => ['compare', 'cmp', '10', 5];
        yield 'compare for smaller left operand' => ['compare', 'cmp', '5', 10];
        yield 'equals for equal operands' => ['equals', 'eq', '10', 10];
        yield 'notequals for greater left operand' => ['notEquals', 'ne', '10', 5];
        yield 'diff for greater left operand' => ['diff', 'ne', '10', 5];
        yield 'greaterthan for greater left operand' => ['greaterThan', 'gt', '10', 5];
        yield 'greaterthanorequal for equal operands' => ['greaterThanOrEqual', 'gte', '10', 10];
        yield 'lessthan for smaller left operand' => ['lessThan', 'lt', '5', 10];
        yield 'lessthanequal for smaller left operand' => ['lessThanEqual', 'lte', '5', 10];
    }
}
