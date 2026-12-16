<?php

namespace Tests\Unit\Enums;

use App\Enums\AccionBitacora;
use PHPUnit\Framework\TestCase;

class AccionBitacoraTest extends TestCase
{
    public function test_solo_la_gestion_de_roles_y_el_cambio_de_apoderado_son_reservados(): void
    {
        $reservadas = array_filter(AccionBitacora::cases(), fn (AccionBitacora $accion) => $accion->esReservada());

        $this->assertSame([
            AccionBitacora::ApoderadoCambiado,
            AccionBitacora::RolCreado, AccionBitacora::RolEditado, AccionBitacora::RolAsignado, AccionBitacora::RolRetirado,
            AccionBitacora::RolSolicitado, AccionBitacora::SolicitudRolAprobada, AccionBitacora::SolicitudRolRechazada,
        ], array_values($reservadas));
    }

    public function test_la_etiqueta_es_legible(): void
    {
        $this->assertSame('Documento registrado', AccionBitacora::DocumentoRegistrado->etiqueta());
        $this->assertSame('Archivo adjuntado', AccionBitacora::DocumentoArchivoAdjuntado->etiqueta());
        $this->assertSame('Contraseña cambiada', AccionBitacora::ClaveCambiada->etiqueta());
        $this->assertSame('Estado de la citación cambiado', AccionBitacora::CitacionEstadoCambiado->etiqueta());
        $this->assertSame('Apoderado del estudiante cambiado', AccionBitacora::ApoderadoCambiado->etiqueta());
    }

    public function test_ninguna_etiqueta_se_repite_ni_muestra_guiones_bajos(): void
    {
        $etiquetas = array_map(fn (AccionBitacora $accion) => $accion->etiqueta(), AccionBitacora::cases());

        $this->assertSame($etiquetas, array_unique($etiquetas));
        $this->assertStringNotContainsString('_', implode('', $etiquetas));
    }
}
