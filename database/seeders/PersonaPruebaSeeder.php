<?php

namespace Database\Seeders;

use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Models\Funcionario;
use App\Models\User;
use App\Support\Run;
use Illuminate\Database\Seeder;

/**
 * Funcionarios, apoderados y estudiantes ficticios para desarrollo y pruebas.
 * Los RUN usan un rango alto, para no coincidir con personas reales.
 * Nunca se ejecuta en producción (ver DatabaseSeeder).
 */
class PersonaPruebaSeeder extends Seeder
{
    /**
     * Nombre ficticio => [cargo, correo de su cuenta de prueba]. Los asistentes no tienen cuenta (BRIEF §15, D13).
     *
     * @var array<string, array{0: string, 1: ?string}>
     */
    public const FUNCIONARIOS = [
        'Funcionaria Ficticia Uno' => ['Directora', 'direccion@ejemplo.cl'],
        'Funcionario Ficticio Dos' => ['Administración', 'administracion@ejemplo.cl'],
        'Funcionaria Ficticia Tres' => ['Secretaria', 'secretaria@ejemplo.cl'],
        'Funcionario Ficticio Cuatro' => ['Jefe de UTP', 'utp@ejemplo.cl'],
        'Funcionaria Ficticia Cinco' => ['Encargada de Convivencia', 'convivencia@ejemplo.cl'],
        'Funcionario Ficticio Seis' => ['Docente', 'docente@ejemplo.cl'],
        'Funcionaria Ficticia Siete' => ['Asistente de la educación', null],
        'Funcionario Ficticio Ocho' => ['Asistente de la educación', null],
    ];

    /**
     * Apoderado ficticio => [correo de su cuenta, pupilos con su curso].
     *
     * @var array<string, array{0: ?string, 1: array<string, string>}>
     */
    public const APODERADOS = [
        'Apoderada Ficticia Uno' => ['apoderado@ejemplo.cl', ['Estudiante Ficticio A' => '3° básico', 'Estudiante Ficticia B' => '6° básico']],
        'Apoderado Ficticio Dos' => [null, ['Estudiante Ficticio C' => 'Kínder']],
        'Apoderada Ficticia Tres' => [null, ['Estudiante Ficticia D' => '1° básico']],
        'Apoderado Ficticio Cuatro' => [null, ['Estudiante Ficticio E' => '8° básico']],
    ];

    public function run(): void
    {
        $cuentas = User::pluck('id', 'email');

        $numero = 45_000_001;
        foreach (self::FUNCIONARIOS as $nombre => [$cargo, $correo]) {
            Funcionario::updateOrCreate(
                ['run' => Run::desdeNumero($numero++)],
                ['nombre' => $nombre, 'cargo' => $cargo, 'user_id' => $cuentas[$correo] ?? null],
            );
        }

        $numeroApoderado = 46_000_001;
        $numeroEstudiante = 47_000_001;
        foreach (self::APODERADOS as $nombre => [$correo, $pupilos]) {
            $apoderado = Apoderado::updateOrCreate(
                ['run' => Run::desdeNumero($numeroApoderado++)],
                ['nombre' => $nombre, 'telefono' => '+56 9 0000 0000', 'user_id' => $cuentas[$correo] ?? null],
            );

            foreach ($pupilos as $pupilo => $curso) {
                Estudiante::updateOrCreate(
                    ['run' => Run::desdeNumero($numeroEstudiante++)],
                    ['nombre' => $pupilo, 'curso' => $curso, 'apoderado_id' => $apoderado->id],
                );
            }
        }
    }
}
