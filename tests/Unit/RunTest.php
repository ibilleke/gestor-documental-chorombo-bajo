<?php

namespace Tests\Unit;

use App\Support\Run;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RunTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function validos(): array
    {
        return [
            'con puntos y guion' => ['12.345.678-5'],
            'sin formato' => ['123456785'],
            'con espacios' => [' 12345678-5 '],
            'con ceros a la izquierda' => ['012.345.678-5'],
            'ejemplo publicado' => ['30.686.957-4'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidos(): array
    {
        return [
            'dígito incorrecto' => ['12.345.678-9'],
            'vacío' => [''],
            'solo un carácter' => ['5'],
            'letras' => ['ABCDEFGH-5'],
            'demasiado corto' => ['123-6'],
            'demasiado largo' => ['1234567890-1'],
        ];
    }

    #[DataProvider('validos')]
    public function test_acepta_un_run_correcto(string $run): void
    {
        $this->assertTrue(Run::esValido($run));
    }

    #[DataProvider('invalidos')]
    public function test_rechaza_un_run_incorrecto(string $run): void
    {
        $this->assertFalse(Run::esValido($run));
    }

    public function test_normaliza_y_formatea(): void
    {
        $this->assertSame('12345678-5', Run::normalizar('12.345.678-5'));
        $this->assertSame('12.345.678-5', Run::formatear('123456785'));
    }

    public function test_calcula_los_digitos_especiales_cero_y_k(): void
    {
        $digitos = array_map(fn (int $numero) => substr(Run::desdeNumero($numero), -1), range(45_000_000, 45_000_030));

        $this->assertContains('0', $digitos);
        $this->assertContains('K', $digitos);
        foreach (range(45_000_000, 45_000_030) as $numero) {
            $this->assertTrue(Run::esValido(strtolower(Run::desdeNumero($numero))));
        }
    }
}
