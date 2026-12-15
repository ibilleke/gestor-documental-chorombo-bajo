@php $porDefinir = fn (string $dato) => filled($datos[$dato]) ? $datos[$dato] : '[Por definir]'; @endphp
<x-layouts.guest titulo="Protección de datos personales">
    <article class="w-full max-w-3xl rounded-xl border border-borde bg-white p-6 sm:p-8 [&_h2]:mt-8 [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-marino [&_li]:mb-1 [&_p]:mb-3 [&_ul]:mb-3 [&_ul]:list-disc [&_ul]:pl-6">
        @if ($borrador)
            <div class="mb-6 rounded-md border-l-4 border-advertencia-borde bg-advertencia-fondo px-4 py-3 text-advertencia" role="status">
                <strong>Borrador.</strong> Faltan datos del establecimiento o la revisión jurídica. No se muestra en producción.
            </div>
        @endif

        <h1 class="mb-2 text-2xl font-semibold text-marino">Protección de datos personales</h1>
        <p class="text-ayuda">Versión {{ $datos['version'] }} · Actualizada: {{ $porDefinir('actualizada') }}</p>
        <p>Esta página explica qué datos personales guarda el Gestor Documental de la Escuela Básica G733 Chorombo Bajo, para qué se usan y cómo ejercer sus derechos.</p>

        <h2>Quién es responsable</h2>
        <ul>
            <li>Responsable: {{ $porDefinir('responsable') }}</li>
            <li>Representante: {{ $porDefinir('representante') }}</li>
            <li>Domicilio: {{ $porDefinir('domicilio') }}</li>
            <li>Correo electrónico: {{ $porDefinir('correo') }}</li>
        </ul>

        <h2>Qué datos se guardan y para qué</h2>
        <ul>
            <li><strong>Estudiantes:</strong> RUN, nombre, curso, apoderado, citaciones y registros de convivencia escolar. Se usan para gestionar las citaciones y la convivencia escolar.</li>
            <li><strong>Apoderados:</strong> RUN, nombre, teléfono y citaciones. Se usan para citarlos y registrar los acuerdos.</li>
            <li><strong>Funcionarios:</strong> RUN, nombre, cargo y permisos administrativos. Se usan para gestionar esos permisos.</li>
            <li><strong>Usuarios de la plataforma:</strong> nombre, correo electrónico, contraseña protegida y registro de sus acciones. Se usan para controlar el acceso.</li>
        </ul>
        <p>Los documentos adjuntos, como oficios, memos y minutas, pueden mencionar a otras personas. La plataforma no solicita datos de salud.</p>

        <h2>De dónde vienen los datos</h2>
        <p>Los entregan los apoderados y los funcionarios, o constan en documentos del establecimiento y en los que recibe de otras instituciones. No se obtienen de fuentes de acceso público.</p>

        <h2>Por qué se pueden tratar</h2>
        <p>El establecimiento los utiliza para cumplir las funciones que le asigna la ley. Cuando la ley exige autorización, se solicita a la persona o, si es menor de edad, a quien la represente según corresponda. Esa autorización se puede retirar en cualquier momento; el retiro no afecta lo realizado antes.</p>

        <h2>Quién puede verlos</h2>
        <p>Solo el personal autorizado, según su función. Los registros de convivencia escolar los ven únicamente Convivencia Escolar y Dirección. Los datos se entregan a otras instituciones solo cuando la ley lo permite o lo exige.</p>
        <p>Alojamiento de los datos: {{ $porDefinir('alojamiento') }}</p>

        <h2>Cuánto tiempo se conservan</h2>
        <p>{{ $porDefinir('conservacion') }}</p>

        <h2>Cómo se protegen</h2>
        <p>Cada persona ingresa con su propia cuenta y accede solo a lo que necesita. Los archivos no tienen dirección pública. Se registra quién descarga los documentos y quién consulta los confidenciales.</p>

        <h2>Decisiones automatizadas</h2>
        <p>La plataforma no toma decisiones automatizadas sobre las personas ni elabora perfiles.</p>

        <h2>Cuáles son sus derechos</h2>
        <p>Puede pedir, sin costo:</p>
        <ul>
            <li>conocer los datos que se guardan sobre usted;</li>
            <li>corregir los que estén equivocados o desactualizados;</li>
            <li>eliminarlos, cuando la ley lo permita;</li>
            <li>bloquear su uso mientras se resuelve una solicitud, en los casos que indica la ley.</li>
        </ul>
        <p>Desde el 15 de octubre de 2027, con la Ley 21.719, también podrá oponerse a ciertos usos y, en los casos que indica la ley, pedir una copia de sus datos para llevarlos a otra institución.</p>

        <h2>Cómo ejercerlos</h2>
        <p>Escriba a {{ $porDefinir('correo') }} o presente una carta en el domicilio indicado. Señale su nombre, un medio de contacto y qué solicita. Se le pedirá acreditar su identidad y, si actúa por un estudiante, que lo representa. No envíe datos de salud.</p>
        <p>Si no recibe respuesta o no está conforme, puede reclamar ante el juzgado de letras en lo civil que corresponda. Desde el 15 de octubre de 2027 podrá reclamar ante la Agencia de Protección de Datos Personales.</p>

        <p class="mt-8"><x-boton variante="secundario" :href="route('login')">Volver al inicio</x-boton></p>
    </article>
</x-layouts.guest>
