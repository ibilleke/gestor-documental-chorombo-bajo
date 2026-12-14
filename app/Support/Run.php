<?php

namespace App\Support;

/**
 * Rol Único Nacional: un número y su dígito verificador, calculado con el módulo 11.
 */
final class Run
{
    /**
     * Quita puntos y espacios, y deja el guion: "12.345.678-5" => "12345678-5".
     */
    public static function normalizar(string $run): string
    {
        $limpio = ltrim(strtoupper(preg_replace('/[\s.\-]/', '', $run)), '0');

        return strlen($limpio) < 2 ? $limpio : substr($limpio, 0, -1).'-'.substr($limpio, -1);
    }

    /**
     * Admite hasta 9 dígitos, por los números provisorios de estudiantes sin RUN.
     */
    public static function esValido(string $run): bool
    {
        if (! preg_match('/^(\d{6,9})-([\dK])$/', self::normalizar($run), $partes)) {
            return false;
        }

        return self::digitoVerificador((int) $partes[1]) === $partes[2];
    }

    public static function formatear(string $run): string
    {
        [$numero, $digito] = explode('-', self::normalizar($run));

        return number_format((int) $numero, 0, ',', '.').'-'.$digito;
    }

    /**
     * Completa el número con su dígito verificador.
     */
    public static function desdeNumero(int $numero): string
    {
        return $numero.'-'.self::digitoVerificador($numero);
    }

    private static function digitoVerificador(int $numero): string
    {
        $suma = 0;
        foreach (array_reverse(str_split((string) $numero)) as $posicion => $cifra) {
            $suma += (int) $cifra * ($posicion % 6 + 2);
        }

        return match ($resto = 11 - $suma % 11) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }
}
