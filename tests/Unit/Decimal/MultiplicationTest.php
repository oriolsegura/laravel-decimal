<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MultiplicationTest extends TestCase
{
    #[Test]
    public function multiplication_accepts_variadic_mixed_operands(): void
    {
        $result = Decimal::from('2.5')->times(2, '1.5', Decimal::from('3.10'));

        self::assertSame('23.25', $result->toString());
        self::assertSame(2, $result->getScale());
    }

    #[Test]
    public function multiplication_preserves_large_integer_precision(): void
    {
        $factor = '1' . str_repeat('0', 30);

        self::assertSame('1' . str_repeat('0', 60), Decimal::from($factor)->times($factor)->toString());
    }

    #[Test]
    public function multiplication_accepts_scientific_string_operands(): void
    {
        self::assertSame('2.5', Decimal::from('1e-3')->times('2.5e3')->toString());
    }
}
