<?php

namespace Database\Seeders;

use App\Enums\ClaseCorrespondencia;
use App\Enums\EstadoCitacion;
use App\Enums\MotivoCitacion;
use App\Enums\SentidoCorrespondencia;
use App\Enums\TipoRed;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\User;
use App\Services\CitacionService;
use App\Services\CorrespondenciaService;
use App\Services\PermisoAdministrativoService;
use App\Services\ReunionComunalService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Documentos ficticios con archivo para la prueba de usabilidad (documentos/PRUEBA_USABILIDAD.md).
 * Se ejecuta a mano, después de los datos base: php artisan db:seed --class=PruebaUsabilidadSeeder
 */
class PruebaUsabilidadSeeder extends Seeder
{
    /** Archivos que se entregan al participante para registrarlos, en el disco privado "local". */
    public const CARPETA = 'prueba-usabilidad';

    /**
     * Oficios y memos emitidos: [clase, días de antigüedad, asunto, destinatario].
     */
    private const EMITIDOS = [
        [ClaseCorrespondencia::Oficio, 60, 'Solicitud de mobiliario para la sala de Kínder', 'Sostenedor ficticio'],
        [ClaseCorrespondencia::Oficio, 48, 'Solicitud de reparación de la techumbre del comedor', 'Sostenedor ficticio'],
        [ClaseCorrespondencia::Oficio, 35, 'Informe de asistencia mensual', 'Institución ficticia Uno'],
        [ClaseCorrespondencia::Oficio, 21, 'Solicitud de transporte para salida pedagógica', 'Institución ficticia Dos'],
        [ClaseCorrespondencia::Oficio, 9, 'Solicitud de reparación de los baños', 'Sostenedor ficticio'],
        [ClaseCorrespondencia::Memo, 30, 'Horario de turnos de patio', 'Equipo docente'],
        [ClaseCorrespondencia::Memo, 14, 'Entrega de planificaciones', 'Equipo docente'],
    ];

    /**
     * [estudiante, días desde hoy, hora, motivo, estado]. La Estudiante Ficticia D tiene dos, para que haya que distinguirlas.
     */
    private const CITACIONES = [
        ['Estudiante Ficticia D', -20, '15:30', MotivoCitacion::Pedagogico, EstadoCitacion::Asistio],
        ['Estudiante Ficticia D', -6, '09:00', MotivoCitacion::Conductual, EstadoCitacion::NoAsistio],
        ['Estudiante Ficticio A', -12, '11:00', MotivoCitacion::Pedagogico, EstadoCitacion::Asistio],
        ['Estudiante Ficticio E', 3, '10:00', MotivoCitacion::Administrativo, EstadoCitacion::Programada],
    ];

    public function run(
        CorrespondenciaService $correspondencia, CitacionService $citaciones, ReunionComunalService $reuniones, PermisoAdministrativoService $permisos,
    ): void {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Los datos de la prueba de usabilidad son ficticios: no se cargan fuera de desarrollo.');
        }
        if (Documento::where('titulo', 'Minuta de la mesa de convivencia')->exists()) {
            throw new RuntimeException('Los datos de la prueba ya están cargados. Para repetirla, recree antes la base de desarrollo.');
        }

        $secretaria = User::where('email', 'secretaria@ejemplo.cl')->firstOrFail();
        $rolSecretaria = $secretaria->roles->first();

        foreach (self::EMITIDOS as [$clase, $dias, $materia, $destinatario]) {
            $fecha = today()->subDays($dias);
            $folio = $this->siguienteFolio($clase, $fecha->year);
            $correspondencia->registrar($secretaria, $rolSecretaria, [
                'sentido' => SentidoCorrespondencia::Emitida, 'clase' => $clase, 'folio' => $folio, 'numero_origen' => null,
                'fecha' => $fecha->toDateString(), 'materia' => $materia, 'emisor' => 'Dirección', 'destinatario' => $destinatario, 'confidencial' => false,
            ], $this->archivo("{$clase->value} {$folio}", ["{$clase->value} N° {$folio}/{$fecha->year}", "Asunto: {$materia}"]));
        }

        $correspondencia->registrar($secretaria, $rolSecretaria, [
            'sentido' => SentidoCorrespondencia::Recibida, 'clase' => ClaseCorrespondencia::Oficio, 'folio' => null, 'numero_origen' => '210',
            'fecha' => today()->subDays(17)->toDateString(), 'materia' => 'Respuesta sobre la reparación de la techumbre',
            'emisor' => 'Sostenedor ficticio', 'destinatario' => 'Dirección', 'confidencial' => false,
        ], $this->archivo('Oficio recibido 210', ['Oficio N° 210', 'Asunto: Respuesta sobre la reparación de la techumbre']));

        foreach (self::CITACIONES as [$nombre, $dias, $hora, $motivo, $estado]) {
            $documento = $citaciones->registrar($secretaria, $rolSecretaria, [
                'estudiante_id' => Estudiante::where('nombre', $nombre)->firstOrFail()->id,
                'funcionario_id' => Funcionario::where('nombre', 'Funcionario Ficticio Seis')->firstOrFail()->id,
                'fecha_hora' => today()->addDays($dias)->toDateString().' '.$hora, 'motivo' => $motivo, 'confidencial' => false,
            ]);
            // Se registran una semana antes de la citación, como ocurriría en la práctica
            $documento->update(['fecha' => today()->addDays($dias - 7)]);
            $documento->citacion()->update(['estado' => $estado]);
        }

        $utp = User::where('email', 'utp@ejemplo.cl')->firstOrFail();
        foreach ([['Minuta de la mesa de convivencia', TipoRed::Convivencia, 25], ['Orientaciones de la red de UTP', TipoRed::Utp, 11]] as [$titulo, $red, $dias]) {
            $reuniones->registrar($utp, $utp->roles->first(), [
                'titulo' => $titulo, 'tipo_red' => $red, 'fecha' => today()->subDays($dias)->toDateString(), 'confidencial' => false,
            ], $this->archivo($titulo, [$titulo]));
        }

        $docente = User::where('email', 'docente@ejemplo.cl')->firstOrFail();
        $dia = today()->nextWeekday();
        $permisos->registrar($docente, $docente->roles->first(), $docente->funcionario, [
            'fecha_inicio' => $dia->toDateString(), 'fecha_termino' => $dia->toDateString(), 'dias' => 1,
        ]);

        $this->crearArchivosPorRegistrar();
    }

    private function siguienteFolio(ClaseCorrespondencia $clase, int $anio): int
    {
        return 1 + (int) Correspondencia::where('clase', $clase)->where('anio_escolar', $anio)->max('folio');
    }

    private function crearArchivosPorRegistrar(): void
    {
        $hoy = today()->format('d-m-Y');
        $folio = $this->siguienteFolio(ClaseCorrespondencia::Oficio, today()->year);

        $archivos = [
            'oficio-escaneado.pdf' => ["Oficio N° {$folio}/".today()->year, "Fecha: {$hoy}", 'De: Dirección', 'Para: Biblioteca ficticia', 'Asunto: Solicitud de libros para la biblioteca'],
            'minuta-escaneada.pdf' => ['Minuta de reunión', "Fecha: {$hoy}", 'Red de UTP', 'Tema: Plan lector del próximo semestre'],
            'entrevista-escaneada.pdf' => ['Acta de entrevista', "Fecha: {$hoy}", 'Estudiante Ficticio E', 'Ámbito: Asistencia a clases', "Firmada el {$hoy}"],
        ];
        foreach ($archivos as $nombre => $lineas) {
            Storage::disk('local')->put(self::CARPETA.'/'.$nombre, self::pdf($lineas));
        }

        $this->command?->info('Archivos para el participante: '.Storage::disk('local')->path(self::CARPETA));
    }

    /**
     * @param  list<string>  $lineas
     */
    private function archivo(string $nombre, array $lineas): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'usabilidad');
        file_put_contents($ruta, self::pdf($lineas));

        return new UploadedFile($ruta, "{$nombre}.pdf", 'application/pdf', test: true);
    }

    /**
     * PDF de una página que se puede abrir e imprimir, sin instalar una librería.
     *
     * @param  list<string>  $lineas
     */
    private static function pdf(array $lineas): string
    {
        $texto = 'BT /F1 16 Tf 60 760 Td 28 TL';
        foreach (['DOCUMENTO FICTICIO DE PRUEBA', '', ...$lineas] as $linea) {
            $texto .= ' ('.addcslashes(mb_convert_encoding($linea, 'Windows-1252', 'UTF-8'), '()\\').") Tj T*\n";
        }
        $texto .= 'ET';

        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($texto)." >>\nstream\n{$texto}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $posiciones = '';
        foreach ($objetos as $i => $objeto) {
            $posiciones .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n{$objeto}\nendobj\n";
        }

        return $pdf."xref\n0 6\n0000000000 65535 f \n{$posiciones}trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
