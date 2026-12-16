<?php

namespace App\Rules;

use Closure;
use finfo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * PDF, Word o foto (JPG o PNG) de hasta 15 MB (BRIEF §9.1). Además de la extensión, comprueba que el contenido
 * corresponda a ella: la extensión y el tipo que informa el navegador se pueden falsificar.
 */
class ArchivoPermitido implements ValidationRule
{
    public const EXTENSIONES = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

    public const MAXIMO_MB = 15;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $maximo = self::MAXIMO_MB;

        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail("No fue posible recibir el archivo. Verifique que no pese más de {$maximo} MB e intente nuevamente.");

            return;
        }

        if ($value->getSize() > $maximo * 1024 * 1024) {
            $peso = number_format($value->getSize() / 1024 / 1024, 1, ',', '.');
            $fail("El archivo pesa {$peso} MB. El máximo es {$maximo} MB. Intente escanearlo o fotografiarlo en menor calidad.");

            return;
        }

        if (! self::contenidoCorresponde(strtolower($value->getClientOriginalExtension()), (string) $value->getContent())) {
            $fail("Solo se aceptan archivos PDF, Word o fotos JPG y PNG, sin contraseña ni macros, de hasta {$maximo} MB.");
        }
    }

    private static function contenidoCorresponde(string $extension, string $contenido): bool
    {
        return match ($extension) {
            'pdf' => str_starts_with($contenido, '%PDF-'),
            // Word 97-2003: contenedor OLE con el flujo "WordDocument"
            'doc' => str_starts_with($contenido, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")
                && str_contains($contenido, mb_convert_encoding('WordDocument', 'UTF-16LE'))
                && ! str_contains($contenido, mb_convert_encoding('_VBA_PROJECT', 'UTF-16LE')),
            // Word actual: paquete ZIP; los nombres de sus partes no van comprimidos
            'docx' => str_starts_with($contenido, "PK\x03\x04")
                && str_contains($contenido, 'word/document.xml')
                && ! str_contains($contenido, 'vbaProject.bin'),
            'jpg', 'jpeg' => self::tipoMime($contenido) === 'image/jpeg',
            'png' => self::tipoMime($contenido) === 'image/png',
            default => false,
        };
    }

    private static function tipoMime(string $contenido): string
    {
        return (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($contenido);
    }
}
