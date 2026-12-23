<?php

namespace Tests\Unit;

use App\Support\Pesos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PesosTest extends TestCase
{
    public static function importes(): array
    {
        return [
            ['150000', 150_000],
            ['150.000', 150_000],
            ['$ 1.800.000', 1_800_000],
            ['0', 0],
            ['', null],
            ['mil', null],
            ['-500', null],
            ['1.80', null],
            ['1500,50', null],
            ['1.500,50', null],
            ['9999999999', null],
        ];
    }

    #[DataProvider('importes')]
    public function test_lee_importes(string $texto, ?int $esperado): void
    {
        $this->assertSame($esperado, Pesos::leer($texto));
    }

    public function test_muestra_importes(): void
    {
        $this->assertSame('$1.800.000', Pesos::mostrar(1_800_000));
        $this->assertSame('-$500', Pesos::mostrar(-500));
    }
}
