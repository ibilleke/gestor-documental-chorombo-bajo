<?php

namespace Database\Seeders;

use App\Enums\ClaseCorrespondencia;
use App\Enums\TipoAcuerdo;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Un documento común y uno confidencial, ficticios y sin archivo, para revisar las pantallas.
 * Nunca se ejecuta en producción (ver DatabaseSeeder).
 */
class DocumentoPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $oficio = $this->documento('Oficio ficticio de prueba', TipoDocumento::Correspondencia, 'secretaria@ejemplo.cl', 'Secretaría');
        $oficio->correspondencia()->firstOrCreate([], [
            'clase' => ClaseCorrespondencia::Oficio, 'folio' => 1, 'anio_escolar' => $oficio->fecha->year,
            'emisor' => 'Dirección', 'destinatario' => 'Destinatario ficticio', 'materia' => 'Materia ficticia',
        ]);

        $acuerdo = $this->documento('Acuerdo ficticio de prueba', TipoDocumento::Convivencia, 'convivencia@ejemplo.cl', 'Convivencia Escolar');
        $acuerdo->acuerdoApoderado()->firstOrCreate([], [
            'estudiante_id' => Estudiante::firstWhere('nombre', 'Estudiante Ficticio A')->id,
            'tipo' => TipoAcuerdo::Acuerdo, 'ambito' => 'Ámbito ficticio', 'fecha_firma' => $acuerdo->fecha,
        ]);
    }

    private function documento(string $titulo, TipoDocumento $tipo, string $correo, string $rol): Documento
    {
        return Documento::withTrashed()->firstOrCreate(['titulo' => $titulo], [
            'tipo' => $tipo,
            'fecha' => today(),
            // Los seeders no ejecutan los eventos del modelo: la marca se indica aquí
            'confidencial' => $tipo === TipoDocumento::Convivencia,
            'user_id' => User::firstWhere('email', $correo)->id,
            'rol_id' => Rol::firstWhere('nombre', $rol)->id,
        ]);
    }
}
