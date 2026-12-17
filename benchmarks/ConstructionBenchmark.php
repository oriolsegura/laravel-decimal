<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Benchmarks;

use LogicException;
use OriolSegura\Decimal\Decimal;
use PhpBench\Attributes as Bench;

/** @phpstan-type ConstructionCase array{literal: int|string, canonical: string} */
#[Bench\Iterations(7)]
#[Bench\Revs(10_000)]
#[Bench\Warmup(1_000)]
final class ConstructionBenchmark
{
    /** @param ConstructionCase $case */
    #[Bench\ParamProviders('constructionCases')]
    #[Bench\BeforeMethods('verifyCanonicalValue')]
    public function benchConstruction(array $case): void
    {
        Decimal::from($case['literal']);
    }

    /** @param ConstructionCase $case */
    public function verifyCanonicalValue(array $case): void
    {
        if (Decimal::from($case['literal'])->toString() !== $case['canonical']) {
            throw new LogicException('Construction fixture has an unexpected canonical value.');
        }
    }

    /** @return iterable<string, ConstructionCase> */
    public function constructionCases(): iterable
    {
        yield 'native integer' => ['literal' => 1999, 'canonical' => '1999'];
        yield 'canonical fixed point' => ['literal' => '19.99', 'canonical' => '19.99'];
        yield 'fixed point requiring normalization' => ['literal' => '+00019.9900', 'canonical' => '19.99'];
        yield 'scientific equivalent of 19.99' => ['literal' => '1.999e1', 'canonical' => '19.99'];
        yield 'large integer coefficient' => [
            'literal'   => '12345678901234567890123456789012345678901234567890123456789',
            'canonical' => '12345678901234567890123456789012345678901234567890123456789',
        ];
        yield 'small fixed-point fraction' => ['literal' => '-0.0000000125', 'canonical' => '-0.0000000125'];
        yield 'small scientific fraction' => ['literal' => '-1.25e-8', 'canonical' => '-0.0000000125'];

        foreach ([120, 600, 1800] as $exponent) {
            $large = '125' . str_repeat('0', $exponent - 2);
            $small = '-0.' . str_repeat('0', $exponent - 1) . '125';

            yield "large fixed point {$exponent}" => ['literal' => $large, 'canonical' => $large];
            yield "large scientific {$exponent}" => ['literal' => '1.25e+' . $exponent, 'canonical' => $large];
            yield "small fixed point {$exponent}" => ['literal' => $small, 'canonical' => $small];
            yield "small scientific {$exponent}" => ['literal' => '-1.25e-' . $exponent, 'canonical' => $small];
        }
    }
}
