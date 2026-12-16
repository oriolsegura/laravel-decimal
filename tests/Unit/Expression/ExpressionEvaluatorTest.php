<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Expression;

use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\InvalidExpressionException;
use OriolSegura\Decimal\Exceptions\UnknownMathematicalOperatorException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use OriolSegura\Decimal\ExpressionEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ExpressionEvaluatorTest extends TestCase
{
    #[Test]
    #[DataProvider('associativityProvider')]
    public function equal_precedence_operators_evaluate_left_to_right(string $value, string $expected): void
    {
        self::assertSame($expected, (new ExpressionEvaluator)->evaluate($value)->toString());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function associativityProvider(): iterable
    {
        yield 'addition then addition' => ['1 + 2 + 3', '6'];
        yield 'addition then subtraction' => ['7 + 4 - 9', '2'];
        yield 'subtraction then addition' => ['1 - 2 + 3', '2'];
        yield 'subtraction then subtraction' => ['10 - 3 - 2', '5'];

        yield 'multiplication then multiplication' => ['2 * 3 * 4', '24'];
        yield 'multiplication then division' => ['7 * 2 / 3', '4.666666666667'];
        yield 'division then multiplication' => ['12 / 3 * 2', '8'];
        yield 'division then division' => ['100 / 10 / 2', '5'];
    }

    #[Test]
    #[DataProvider('validExpressionProvider')]
    public function evaluates_valid_expressions(string $expression, string $expected, int $scale): void
    {
        $decimal = (new ExpressionEvaluator)->evaluate($expression);

        self::assertSame($expected, $decimal->toString());
        self::assertSame($scale, $decimal->getScale());
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function validExpressionProvider(): iterable
    {
        yield 'unsigned exponent before addition' => ['1e3 + 2', '1002', 0];
        yield 'opposite exponent signs' => ['1e-3 * 1e3', '1', 0];
        yield 'exponent sign next to subtraction' => ['1e+3-2E2', '800', 0];
        yield 'signed scientific coefficient' => ['-2.5e2+50', '-200', 0];
        yield 'grouped scientific operands' => ['(1e2 + 2e2) / 3', '100', 0];
        yield 'subtraction and unary minus after exponent' => ['1e-3--2e-3', '0.003', 3];
        yield 'single integer' => ['42', '42', 0];
        yield 'single decimal' => ['0012.50', '12.5', 1];
        yield 'single negative decimal' => ['-04.1250', '-4.125', 3];
        yield 'single positive literal' => ['+42', '42', 0];
        yield 'single zero' => ['0', '0', 0];
        yield 'negative zero' => ['-000.00', '0', 0];
        yield 'positive zero' => ['+0.0', '0', 0];

        yield 'addition before multiplication token' => ['2 + 3 * 4', '14', 0];
        yield 'addition before division token' => ['2 + 12 / 3', '6', 0];
        yield 'subtraction before multiplication token' => ['10 - 2 * 3', '4', 0];
        yield 'subtraction before division token' => ['20 - 12 / 2', '14', 0];
        yield 'multiplication before addition token' => ['2 * 3 + 4', '10', 0];
        yield 'multiplication before subtraction token' => ['2 * 3 - 4', '2', 0];
        yield 'division before addition token' => ['12 / 3 + 2', '6', 0];
        yield 'division before subtraction token' => ['12 / 3 - 2', '2', 0];

        yield 'grouped addition before multiplication' => ['(2 + 3) * 4', '20', 0];
        yield 'grouped product as divisor' => ['12 / (2 * 3)', '2', 0];
        yield 'nested and sibling groups' => ['((10 + 5) * (2 - -1)) / (3 + 1.5)', '10', 0];
        yield 'redundant parentheses' => ['(((5)))', '5', 0];
        yield 'negative literal in parentheses' => ['(-5)', '-5', 0];
        yield 'positive literal in parentheses' => ['(+5)', '5', 0];
        yield 'negative leading operand' => ['-5 + 3', '-2', 0];
        yield 'positive leading operand' => ['+5 - 3', '2', 0];
        yield 'unary plus after addition' => ['10 + +2', '12', 0];
        yield 'unary minus after addition' => ['10 + -2', '8', 0];
        yield 'unary plus after subtraction' => ['10 - +2', '8', 0];
        yield 'unary minus after subtraction without whitespace' => ['10--2', '12', 0];
        yield 'unary minus after multiplication' => ['5 * -3', '-15', 0];
        yield 'unary plus after multiplication' => ['5*+3', '15', 0];
        yield 'unary minus after division' => ['10 / -2', '-5', 0];
        yield 'unary plus after division' => ['10 / +2', '5', 0];
        yield 'unary sign does not carry to next literal' => ['-2 + 5 * 3', '13', 0];
        yield 'unsigned group after a signed literal' => ['-5 + (2 + 6)', '3', 0];
        yield 'spaces tabs and newlines between tokens' => [" \t5 * (\n+ 03.00 -\t- 2)\r\n", '25', 0];
    }

    /**
     * @param  class-string<Throwable>  $exception
     */
    #[Test]
    #[DataProvider('malformedExpressionProvider')]
    public function evaluator_rejects_malformed_expressions(string $expression, string $exception): void
    {
        $this->expectException($exception);

        (new ExpressionEvaluator)->evaluate($expression);
    }

    /**
     * @return iterable<string, array{string, class-string<Throwable>}>
     */
    public static function malformedExpressionProvider(): iterable
    {
        yield 'adjacent binary operators' => ['5 + * 3', InvalidExpressionException::class];
        yield 'unclosed parentheses' => ['((5 + 3) * 2', InvalidExpressionException::class];
        yield 'extra closing parenthesis' => ['(5 + 3)) * 2', InvalidExpressionException::class];
        yield 'letter in expression' => ['5 + a * 2', UnknownMathematicalOperatorException::class];
        yield 'unsupported operator' => ['5 ^ 3', UnknownMathematicalOperatorException::class];
        yield 'whitespace only' => ['   ', InvalidExpressionException::class];
        yield 'adjacent numbers' => ['1 2 + 3', InvalidExpressionException::class];
        yield 'adjacent numbers separated by a tab' => ["1\t2 + 3", InvalidExpressionException::class];
        yield 'postfix operator' => ['1 2 +', InvalidExpressionException::class];
        yield 'missing operator before group' => ['2(3)', InvalidExpressionException::class];
        yield 'missing operator after group' => ['(2)3', InvalidExpressionException::class];
        yield 'adjacent groups' => ['(2)(3)', InvalidExpressionException::class];
        yield 'empty group' => ['()', InvalidExpressionException::class];
        yield 'missing right operand' => ['1 +', InvalidExpressionException::class];
        yield 'missing operand inside group' => ['(1 +)', InvalidExpressionException::class];
        yield 'signed group' => ['-(2 + 3)', InvalidExpressionException::class];
        yield 'repeated exponent sign' => ['1e--3 + 2', WrongDecimalFormatException::class];
        yield 'multiple decimal points' => ['1.2.3 + 4', WrongDecimalFormatException::class];
        yield 'missing integer digits' => ['.5 + 2', WrongDecimalFormatException::class];
        yield 'missing fractional digits' => ['1. + 2', WrongDecimalFormatException::class];
        yield 'empty expression' => ['', InvalidExpressionException::class];
        yield 'only unary plus' => ['+', InvalidExpressionException::class];
        yield 'only unary minus' => ['-', InvalidExpressionException::class];
        yield 'only multiplication operator' => ['*', InvalidExpressionException::class];
        yield 'only division operator' => ['/', InvalidExpressionException::class];
        yield 'missing left operand' => ['* 2', InvalidExpressionException::class];
        yield 'dangling unary sign' => ['1 + -', InvalidExpressionException::class];
        yield 'repeated unary plus' => ['++5', InvalidExpressionException::class];
        yield 'repeated unary minus' => ['--5', InvalidExpressionException::class];
        yield 'mixed unary signs plus minus' => ['+-5', InvalidExpressionException::class];
        yield 'mixed unary signs minus plus' => ['-+5', InvalidExpressionException::class];
        yield 'repeated unary signs after operator' => ['5 * --3', InvalidExpressionException::class];
        yield 'positive signed group' => ['+(2 + 3)', InvalidExpressionException::class];
        yield 'only opening parenthesis' => ['(', InvalidExpressionException::class];
        yield 'only closing parenthesis' => [')', InvalidExpressionException::class];
        yield 'unmatched closing parenthesis' => ['1 + 2)', InvalidExpressionException::class];
        yield 'unclosed group after operator' => ['1 + (2 * 3', InvalidExpressionException::class];
        yield 'empty group after operator' => ['1 + ()', InvalidExpressionException::class];
        yield 'operand after empty group cannot complete expression' => ['1 + () 2', InvalidExpressionException::class];
        yield 'nested empty group' => ['(())', InvalidExpressionException::class];
        yield 'unary sign inside empty group' => ['(-)', InvalidExpressionException::class];
        yield 'adjacent numbers separated by newline' => ["1\n2", InvalidExpressionException::class];
        yield 'split decimal literal' => ['1 .5', InvalidExpressionException::class];
        yield 'standalone decimal point' => ['.', WrongDecimalFormatException::class];
        yield 'signed decimal point' => ['-.', WrongDecimalFormatException::class];
        yield 'unsupported modulo operator' => ['5 % 2', UnknownMathematicalOperatorException::class];
        yield 'literal zero divisor' => ['10 / -0.00', DivisionByZeroException::class];
        yield 'adjacent numbers at end of input' => ['1 2', InvalidExpressionException::class];
        yield 'invalid syntax after division by zero' => ['1 / 0 +', InvalidExpressionException::class];
        yield 'signed group after an operator' => ['1 + -(2)', InvalidExpressionException::class];
        yield 'incomplete signed exponent' => ['3 * 2E-', WrongDecimalFormatException::class];
        yield 'fractional exponent' => ['1e2.5 + 3', WrongDecimalFormatException::class];
        yield 'second exponent marker after a complete literal' => ['1e3E2', UnknownMathematicalOperatorException::class];
        yield 'whitespace between exponent sign and digits' => ["2e-\t3", WrongDecimalFormatException::class];
        yield 'split exponent' => ['1e +3', WrongDecimalFormatException::class];
        yield 'adjacent scientific and integer literals' => ['1e3 2', InvalidExpressionException::class];
        yield 'implicit multiplication with scientific literal' => ['2(1e3)', InvalidExpressionException::class];

        yield 'malformed implicit multiplication with trailing operator' => [
            '1(2)+',
            InvalidExpressionException::class,
        ];

        yield 'misplaced operator inside adjacent group' => [
            '1(2+)',
            InvalidExpressionException::class,
        ];

        yield 'empty group after literal' => [
            '1()',
            InvalidExpressionException::class,
        ];

        yield 'empty group after complete expression' => [
            '1+2()',
            InvalidExpressionException::class,
        ];

        yield 'whitespace concatenation regression' => [
            '1+2 3',
            InvalidExpressionException::class,
        ];
    }
}
