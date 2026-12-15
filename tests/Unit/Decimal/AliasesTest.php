<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AliasesTest extends TestCase
{
    /**
     * @param  array<array-key, Decimal|int|string>  $arguments
     */
    #[Test]
    #[DataProvider('decimalAliasProvider')]
    public function decimal_aliases_forward_arguments(string $alias, string $canonical, string $value, array $arguments): void
    {
        $decimal = Decimal::from($value);

        $expected = $decimal->$canonical(...$arguments);
        $actual   = $decimal->$alias(...$arguments);
        self::assertInstanceOf(Decimal::class, $expected);
        self::assertInstanceOf(Decimal::class, $actual);
        self::assertSame($expected->toString(), $actual->toString());
    }

    /**
     * @return iterable<string, array{string, string, string, array<array-key, Decimal|int|string>}>
     */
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
        yield 'round up with default scale' => ['roundUp', 'ceil', '5.2', []];
        yield 'round up with explicit scale' => ['roundUp', 'ceil', '5.21', ['scale' => 1]];
    }

    #[Test]
    #[DataProvider('comparisonAliasProvider')]
    public function comparison_aliases_forward_the_operand(string $alias, string $canonical, string $value, int $operand): void
    {
        $decimal = Decimal::from($value);

        self::assertSame($decimal->$canonical($operand), $decimal->$alias($operand));
    }

    /**
     * @return iterable<string, array{string, string, string, int}>
     */
    public static function comparisonAliasProvider(): iterable
    {
        yield 'cmp for equal operands' => ['cmp', 'compare', '10', 10];
        yield 'cmp for greater left operand' => ['cmp', 'compare', '10', 5];
        yield 'cmp for smaller left operand' => ['cmp', 'compare', '5', 10];
        yield 'eq for equal operands' => ['eq', 'equals', '10', 10];
        yield 'ne for different operands' => ['ne', 'doesNotEqual', '10', 5];
        yield 'ne for equal operands' => ['ne', 'doesNotEqual', '10', 10];
        yield 'legacy not equals for different operands' => ['notEquals', 'doesNotEqual', '10', 5];
        yield 'legacy not equals for equal operands' => ['notEquals', 'doesNotEqual', '10', 10];
        yield 'diff for different operands' => ['diff', 'doesNotEqual', '10', 5];
        yield 'diff for equal operands' => ['diff', 'doesNotEqual', '10', 10];
        yield 'gt for greater left operand' => ['gt', 'greaterThan', '10', 5];
        yield 'gte for equal operands' => ['gte', 'greaterThanOrEqual', '10', 10];
        yield 'lt for smaller left operand' => ['lt', 'lessThan', '5', 10];
        yield 'lte for smaller left operand' => ['lte', 'lessThanOrEqual', '5', 10];
        yield 'legacy inclusive comparison for smaller left operand' => ['lessThanEqual', 'lessThanOrEqual', '5', 10];
        yield 'legacy inclusive comparison for equal operands' => ['lessThanEqual', 'lessThanOrEqual', '10', 10];
    }
}
