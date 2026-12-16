<?php

namespace Tests\Unit\Rules;

use App\Rules\ArchivoPermitido;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ArchivoPermitidoTest extends TestCase
{
    private const OLE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    private const JPG = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9";

    private const PNG = "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00\x90\x77\x53\xDE";

    /**
     * @return list<string> Mensajes de error.
     */
    private function validar(mixed $valor): array
    {
        $errores = [];
        (new ArchivoPermitido)->validate('archivo', $valor, function (string $mensaje) use (&$errores) {
            $errores[] = $mensaje;
        });

        return $errores;
    }

    private static function archivo(string $nombre, string $contenido): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, $contenido);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function validos(): array
    {
        return [
            'PDF' => ['a.pdf', '%PDF-1.7'],
            'DOC' => ['a.doc', self::OLE.mb_convert_encoding('WordDocument', 'UTF-16LE')],
            'DOCX' => ['a.docx', "PK\x03\x04 word/document.xml"],
            'JPG' => ['a.jpg', self::JPG],
            'JPEG en mayúsculas' => ['a.JPEG', self::JPG],
            'PNG' => ['a.png', self::PNG],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function invalidos(): array
    {
        return [
            'sin extensión' => ['archivo', '%PDF-1.7'],
            'extensión no admitida' => ['a.gif', 'GIF89a'],
            'firma de PDF que no está al comienzo' => ['a.pdf', 'texto %PDF-1.7'],
            'DOC con macros' => ['a.doc', self::OLE.mb_convert_encoding('WordDocument _VBA_PROJECT', 'UTF-16LE')],
            'DOCX con macros' => ['a.docx', "PK\x03\x04 word/document.xml word/vbaProject.bin"],
            'DOCX sin documento' => ['a.docx', "PK\x03\x04 xl/workbook.xml"],
            'PNG con extensión JPG' => ['a.jpg', self::PNG],
            'JPG con extensión PNG' => ['a.png', self::JPG],
            'código con extensión de foto' => ['a.png', '<?php echo 1;'],
        ];
    }

    #[DataProvider('validos')]
    public function test_acepta_el_contenido_que_corresponde_a_la_extension(string $nombre, string $contenido): void
    {
        $this->assertSame([], $this->validar(self::archivo($nombre, $contenido)));
    }

    #[DataProvider('invalidos')]
    public function test_rechaza_el_contenido_que_no_corresponde(string $nombre, string $contenido): void
    {
        $this->assertSame(
            ['Solo se aceptan archivos PDF, Word o fotos JPG y PNG, sin contraseña ni macros, de hasta 15 MB.'],
            $this->validar(self::archivo($nombre, $contenido)),
        );
    }

    public function test_el_maximo_es_exactamente_15_mb(): void
    {
        $relleno = str_repeat('a', 15 * 1024 * 1024 - 5);

        $this->assertSame([], $this->validar(self::archivo('a.pdf', '%PDF-'.$relleno)));
        $this->assertStringContainsString('El máximo es 15 MB', $this->validar(self::archivo('a.pdf', '%PDF-'.$relleno.'a'))[0]);
    }

    public function test_rechaza_un_valor_que_no_es_un_archivo_o_que_no_se_recibio(): void
    {
        $fallido = new UploadedFile(__FILE__, 'a.pdf', null, UPLOAD_ERR_PARTIAL, true);

        foreach (['texto', null, $fallido] as $valor) {
            $this->assertStringStartsWith('No fue posible recibir el archivo.', $this->validar($valor)[0]);
        }
    }
}
