<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Benchmarks;

use LogicException;
use OriolSegura\Decimal\Decimal;
use PhpBench\Attributes as Bench;

/**
 * @phpstan-type DivisionCase array{left: string, right: string, scale: int}
 * @phpstan-type NotationCase array{fixedLeft: string, fixedRight: string, scientificLeft: string, scientificRight: string}
 */
#[Bench\Iterations(7)]
final class DivisionBenchmark
{
    private Decimal $dividend;

    private Decimal $divisor;

    private int $calculationScale;

    #[Bench\ParamProviders('representativeCases')]
    #[Bench\BeforeMethods('prepareDivision')]
    #[Bench\Revs(2_000)]
    #[Bench\Warmup(200)]
    public function benchRepresentativeAutomatic(): void
    {
        $this->dividend->dividedBy($this->divisor);
    }

    #[Bench\ParamProviders('representativeCases')]
    #[Bench\BeforeMethods('prepareDivision')]
    #[Bench\Revs(2_000)]
    #[Bench\Warmup(200)]
    public function benchRepresentativeExplicit(): void
    {
        $this->dividend->dividedBy($this->divisor, $this->calculationScale);
    }

    #[Bench\ParamProviders('extremeCases')]
    #[Bench\BeforeMethods('prepareDivision')]
    #[Bench\Revs(80)]
    #[Bench\Warmup(5)]
    public function benchExtremeAutomatic(): void
    {
        $this->dividend->dividedBy($this->divisor);
    }

    #[Bench\ParamProviders('extremeCases')]
    #[Bench\BeforeMethods('prepareDivision')]
    #[Bench\Revs(1_000)]
    #[Bench\Warmup(100)]
    public function benchExtremeExplicit(): void
    {
        $this->dividend->dividedBy($this->divisor, $this->calculationScale);
    }

    /** @param NotationCase $case */
    #[Bench\ParamProviders('notationCases')]
    #[Bench\BeforeMethods('verifyEquivalentNotation')]
    #[Bench\Revs(1_000)]
    #[Bench\Warmup(100)]
    public function benchFixedPointEndToEnd(array $case): void
    {
        Decimal::from($case['fixedLeft'])->dividedBy($case['fixedRight']);
    }

    /** @param NotationCase $case */
    #[Bench\ParamProviders('notationCases')]
    #[Bench\BeforeMethods('verifyEquivalentNotation')]
    #[Bench\Revs(1_000)]
    #[Bench\Warmup(100)]
    public function benchScientificEndToEnd(array $case): void
    {
        Decimal::from($case['scientificLeft'])->dividedBy($case['scientificRight']);
    }

    /** @param DivisionCase $case */
    public function prepareDivision(array $case): void
    {
        $this->dividend         = Decimal::from($case['left']);
        $this->divisor          = Decimal::from($case['right']);
        $this->calculationScale = $case['scale'];

        $automatic = $this->dividend->dividedBy($this->divisor);
        $explicit  = $this->dividend->dividedBy($this->divisor, $this->calculationScale);

        if ($automatic->toString() !== $explicit->toString()) {
            throw new LogicException('Automatic and explicit division fixtures must yield the same canonical result.');
        }
    }

    /** @param NotationCase $case */
    public function verifyEquivalentNotation(array $case): void
    {
        $fixedLeft       = Decimal::from($case['fixedLeft']);
        $fixedRight      = Decimal::from($case['fixedRight']);
        $scientificLeft  = Decimal::from($case['scientificLeft']);
        $scientificRight = Decimal::from($case['scientificRight']);

        if (
            $fixedLeft->toString()                            !== $scientificLeft->toString()
            || $fixedRight->toString()                        !== $scientificRight->toString()
            || $fixedLeft->dividedBy($fixedRight)->toString() !== $scientificLeft->dividedBy($scientificRight)->toString()
        ) {
            throw new LogicException('Fixed-point and scientific fixtures must yield the same canonical operands and result.');
        }
    }

    /** @return iterable<string, DivisionCase> */
    public function representativeCases(): iterable
    {
        yield '19.99 / 3' => ['left' => '19.99', 'right' => '3', 'scale' => 12];
        yield '1000 / 1.21' => ['left' => '1000', 'right' => '1.21', 'scale' => 12];
        yield '0.01 / 100' => ['left' => '0.01', 'right' => '100', 'scale' => 4];
        yield '125.50 / 2.5' => ['left' => '125.50', 'right' => '2.5', 'scale' => 1];
        yield '1 / 3' => ['left' => '1', 'right' => '3', 'scale' => 12];
        yield '1 / 8' => ['left' => '1', 'right' => '8', 'scale' => 3];
        yield '1 / 40' => ['left' => '1', 'right' => '40', 'scale' => 3];
        yield '100 / 4' => ['left' => '100', 'right' => '4', 'scale' => 0];
        yield '100 / 7' => ['left' => '100', 'right' => '7', 'scale' => 12];
        yield 'reciprocal of 2^8' => ['left' => '1', 'right' => '256', 'scale' => 8];
        yield 'reciprocal of 5^8' => ['left' => '1', 'right' => '390625', 'scale' => 8];
        yield 'unequal powers of two and five' => ['left' => '1', 'right' => '12800', 'scale' => 9];
    }

    /** @return iterable<string, DivisionCase> */
    public function extremeCases(): iterable
    {
        $fibonacci     = '0';
        $nextFibonacci = '1';
        $index         = 0;

        foreach ([120, 600, 1800] as $size) {
            while ($index < $size) {
                [$fibonacci, $nextFibonacci] = [$nextFibonacci, bcadd($fibonacci, $nextFibonacci, 0)];
                $index++;
            }

            yield "coprime Fibonacci {$size}" => ['left' => $fibonacci, 'right' => $nextFibonacci, 'scale' => 12];
            yield "large common factor {$size}" => [
                'left' => bcmul('6', $fibonacci, 0), 'right' => bcmul('7', $fibonacci, 0), 'scale' => 12,
            ];
            yield "power of two {$size}" => ['left' => '1', 'right' => bcpow('2', (string) $size, 0), 'scale' => $size];
            yield "power of five {$size}" => ['left' => '1', 'right' => bcpow('5', (string) $size, 0), 'scale' => $size];
            $half = intdiv($size, 2);

            yield "mixed factors {$size}" => [
                'left' => '1', 'right' => bcpow('2', (string) $half, 0) . 'e' . $half, 'scale' => $size,
            ];
            $withTwos  = bcmul('3', bcpow('2', (string) $size, 0), 0);
            $withFives = bcmul('7', bcpow('5', (string) $size, 0), 0);

            // These denominators lie strictly between powers of ten, so the reciprocal's exponent is minus their length.
            yield "repeating with twos {$size}" => ['left' => '1', 'right' => $withTwos, 'scale' => strlen($withTwos) + 11];
            yield "repeating with fives {$size}" => ['left' => '1', 'right' => $withFives, 'scale' => strlen($withFives) + 11];
            yield "power of ten {$size}" => ['left' => '1e-' . $size, 'right' => '1e' . $size, 'scale' => 2 * $size];
            yield "small repeat {$size}" => ['left' => '1e-' . $size, 'right' => '3e' . $size, 'scale' => 2 * $size + 12];
            yield "canceling exponents {$size}" => ['left' => '6e' . $size, 'right' => '7e' . $size, 'scale' => 12];
        }
    }

    /** @return iterable<string, NotationCase> */
    public function notationCases(): iterable
    {
        yield 'everyday repeating quotient' => [
            'fixedLeft'       => '19.99',
            'fixedRight'      => '3',
            'scientificLeft'  => '1.999e1',
            'scientificRight' => '3e0',
        ];

        foreach ([120, 600, 1800] as $size) {
            yield "small repeat {$size}" => [
                'fixedLeft'       => '0.' . str_repeat('0', $size - 1) . '1',
                'fixedRight'      => '3' . str_repeat('0', $size),
                'scientificLeft'  => '1e-' . $size,
                'scientificRight' => '3e' . $size,
            ];
        }
    }
}
