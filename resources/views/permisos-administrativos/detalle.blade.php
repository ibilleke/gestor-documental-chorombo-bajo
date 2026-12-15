{{-- Sección del detalle de un documento (documentos.detalle) --}}
@php
    $permiso = $documento->permisoAdministrativo;
    $saldo = App\Models\Funcionario::conDiasPermiso($permiso->fecha_inicio->year)->find($permiso->funcionario_id);
@endphp
<section class="mb-6 rounded-xl border border-borde bg-white p-6">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <h2 class="text-xl font-semibold text-marino">Permiso</h2>
        <x-insignia-permiso :estado="$permiso->estado" />
    </div>
    <dl class="grid gap-4 sm:grid-cols-2">
        <div><dt class="text-sm text-ayuda">Funcionario</dt><dd>{{ $permiso->funcionario->nombre }} ({{ $permiso->funcionario->cargo }})</dd></div>
        <div><dt class="text-sm text-ayuda">Fechas y días</dt><dd>{{ $permiso->resumen() }}</dd></div>
        @if ($permiso->autorizado_por_sostenedor)
            <div><dt class="text-sm text-ayuda">Autorización</dt><dd>Sostenedor</dd></div>
        @elseif ($permiso->resuelto_en)
            <div><dt class="text-sm text-ayuda">Resuelto por</dt><dd>{{ $permiso->resolutor->name }}, {{ $permiso->resuelto_en->format('d-m-Y H:i') }}</dd></div>
        @endif
        @if ($permiso->motivo_rechazo)
            <div class="sm:col-span-2"><dt class="text-sm text-ayuda">Motivo del rechazo</dt><dd>{{ $permiso->motivo_rechazo }}</dd></div>
        @endif
    </dl>

    @can('resolver', $documento)
        <div class="mt-6 flex flex-wrap gap-3 border-t border-borde pt-6">
            <x-modal-confirmar id="aprobar-permiso" :accion="route('permisos-administrativos.aprobar', $documento)" boton="Aprobar" titulo="¿Aprobar este permiso?">
                {{ $permiso->funcionario->nombre }}: {{ $permiso->resumen() }}. Los días se descontarán de los disponibles.
            </x-modal-confirmar>
            <x-modal-confirmar id="rechazar-permiso" :accion="route('permisos-administrativos.rechazar', $documento)" variante="peligro"
                boton="Rechazar" titulo="¿Rechazar este permiso?" :abierto="$errors->has('motivo_rechazo')">
                <x-campo nombre="motivo_rechazo" etiqueta="Motivo" obligatorio maxlength="255" autocomplete="off"
                    ayuda="Lo verá quien solicitó el permiso. No incluya datos de salud." />
            </x-modal-confirmar>
        </div>
    @elseif ($permiso->estaPendiente())
        <p class="mt-4 text-sm text-ayuda">
            {{ auth()->user()->can('permisos_administrativos.aprobar') ? 'Otra persona de Dirección debe resolver su solicitud.' : 'Dirección debe dar el V°B° a esta solicitud.' }}
        </p>
    @endcan
</section>

<x-saldo-permisos :saldo="$saldo" titulo="Días del funcionario en {{ $permiso->fecha_inicio->year }}" class="mb-6" />
