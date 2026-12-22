<?php

declare(strict_types=1);

namespace OriolSegura\Decimal;

use OriolSegura\Decimal\Exceptions\DecimalRepresentationOverflowException;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\InvalidExpressionException;
use OriolSegura\Decimal\Exceptions\UnknownMathematicalOperatorException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;

/**
 * @internal
 */
final readonly class ExpressionEvaluator
{
    private const PRECEDENCE = [
        '+' => 1,
        '-' => 1,
        '*' => 2,
        '/' => 2,
    ];

    /**
     * @throws DecimalRepresentationOverflowException
     * @throws DivisionByZeroException
     * @throws InvalidExpressionException
     * @throws UnknownMathematicalOperatorException
     * @throws WrongDecimalFormatException
     */
    public function evaluate(string $expression): Decimal
    {
        $tokens = $this->tokenize($expression);
        $rpn    = $this->toReversePolishNotation($tokens);

        return $this->evaluateRpn($rpn);
    }

    /**
     * @return list<non-empty-string>
     */
    private function tokenize(string $expression): array
    {
        preg_match_all('/[0-9.]++(?:[eE][+-]?[0-9.]*)?|\S/', $expression, $matches);

        /** @var list<non-empty-string> */
        return $matches[0];
    }

    /**
     * @param  list<non-empty-string>  $tokens
     * @return non-empty-list<Decimal|key-of<self::PRECEDENCE>>
     *
     * @throws DecimalRepresentationOverflowException
     * @throws InvalidExpressionException
     * @throws UnknownMathematicalOperatorException
     * @throws WrongDecimalFormatException
     */
    private function toReversePolishNotation(array $tokens): array
    {
        $output        = [];
        $operators     = [];
        $expectOperand = true;
        $sign          = '';

        foreach ($tokens as $token) {
            if (str_contains('0123456789.', $token[0])) {
                if (! $expectOperand) {
                    throw new InvalidExpressionException;
                }

                $output[]      = Decimal::from($sign . $token);
                $expectOperand = false;
                $sign          = '';
            } elseif ($expectOperand && ($token === '+' || $token === '-') && $sign === '') {
                $sign = $token;
            } elseif ($token === '(') {
                if (! $expectOperand || $sign !== '') {
                    throw new InvalidExpressionException;
                }

                $operators[] = $token;
            } elseif ($token === ')') {
                if ($expectOperand) {
                    throw new InvalidExpressionException;
                }

                while (count($operators) > 0 && end($operators) !== '(') {
                    $output[] = array_pop($operators);
                }
                if (count($operators) === 0) {
                    throw new InvalidExpressionException;
                }
                array_pop($operators);
            } elseif (isset(self::PRECEDENCE[$token])) {
                if ($expectOperand) {
                    throw new InvalidExpressionException;
                }

                while (
                    count($operators) > 0
                    && end($operators) !== '('
                    && self::PRECEDENCE[end($operators)] >= self::PRECEDENCE[$token]
                ) {
                    $output[] = array_pop($operators);
                }
                $operators[]   = $token;
                $expectOperand = true;
            } else {
                throw new UnknownMathematicalOperatorException($token);
            }
        }

        if ($expectOperand) {
            throw new InvalidExpressionException;
        }

        while (count($operators) > 0) {
            $op = array_pop($operators);
            if ($op === '(') {
                throw new InvalidExpressionException;
            }
            $output[] = $op;
        }

        /** @var non-empty-list<Decimal|key-of<self::PRECEDENCE>> $output */
        return $output;
    }

    /**
     * @param  non-empty-list<Decimal|key-of<self::PRECEDENCE>>  $rpnTokens
     *
     * @throws DivisionByZeroException
     */
    private function evaluateRpn(array $rpnTokens): Decimal
    {
        /** @var list<Decimal> $stack */
        $stack = [];

        foreach ($rpnTokens as $token) {
            if ($token instanceof Decimal) {
                $stack[] = $token;

                continue;
            }

            /** @var Decimal $right */
            $right = array_pop($stack);
            /** @var Decimal $left */
            $left = array_pop($stack);

            $stack[] = match ($token) {
                '+' => $left->plus($right),
                '-' => $left->minus($right),
                '*' => $left->mul($right),
                '/' => $left->div($right),
            };
        }

        return $stack[0];
    }
}
