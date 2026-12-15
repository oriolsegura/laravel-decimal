<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Helpers;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function OriolSegura\sum;

final class SumTest extends TestCase
{
    /**
     * @param  array{0?: int}  $arguments
     */
    #[Test]
    #[DataProvider('initialValueProvider')]
    public function array_inputs_are_summed_from_the_given_initial_value(array $arguments, string $expected): void
    {
        $values = [Decimal::from('10.5'), Decimal::from('2.25'), Decimal::from('-1.75'), Decimal::zero()];

        self::assertSame($expected, sum($values, ...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{array{0?: int}, string}>
     */
    public static function initialValueProvider(): iterable
    {
        yield 'implicit zero' => [[], '11'];
        yield 'explicit integer' => [[54], '65'];
    }
}
