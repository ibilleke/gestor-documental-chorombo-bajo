import './bootstrap';

// Menú en pantallas angostas
const botonMenu = document.querySelector('[data-menu]');

botonMenu?.addEventListener('click', () => {
    const abierto = botonMenu.getAttribute('aria-expanded') === 'true';
    const menu = document.getElementById('menu-principal');

    botonMenu.setAttribute('aria-expanded', String(!abierto));
    menu.classList.toggle('hidden', abierto);
    menu.classList.toggle('flex', !abierto);
});

// Confirmaciones: <x-modal-confirmar> usa el elemento <dialog> nativo
document.addEventListener('click', (evento) => {
    const abrir = evento.target.closest('[data-abrir-modal]');

    if (abrir) {
        document.getElementById(abrir.dataset.abrirModal)?.showModal();
    }

    evento.target.closest('[data-cerrar-modal]')?.closest('dialog').close();
});

// Una confirmación con errores de validación se vuelve a abrir
document.querySelector('dialog[data-abierto]')?.showModal();

// Adjuntar archivo: avisa antes de enviar (el servidor aplica las mismas reglas)
document.querySelectorAll('[data-archivo]').forEach((campo) => {
    const estado = campo.parentElement.querySelector('[data-archivo-estado]');

    campo.addEventListener('change', () => {
        const archivo = campo.files[0];
        const mb = archivo ? archivo.size / 1024 / 1024 : 0;
        const peso = mb.toLocaleString('es-CL', { maximumFractionDigits: 1 });
        let error = '';

        if (archivo && !campo.accept.split(',').some((extension) => archivo.name.toLowerCase().endsWith(extension))) {
            error = 'Solo se aceptan archivos PDF, Word o fotos JPG y PNG.';
        } else if (mb > Number(campo.dataset.maximoMb)) {
            error = `El archivo pesa ${peso} MB. El máximo es ${campo.dataset.maximoMb} MB.`;
        }

        campo.setCustomValidity(error);
        estado.classList.toggle('text-error', error !== '');
        estado.textContent = error || (archivo ? `Archivo elegido: ${archivo.name} (${mb < 0.1 ? 'menos de 0,1' : peso} MB)` : '');
    });
});

// Formularios por pasos: se muestra uno a la vez y se revisa antes de avanzar
document.querySelectorAll('form[data-pasos]').forEach((formulario) => {
    const pasos = [...formulario.querySelectorAll('[data-paso]')];
    const guardar = formulario.querySelector('[data-guardar]');
    const crearBoton = (texto, clases) => {
        const boton = document.createElement('button');

        boton.type = 'button';
        boton.textContent = texto;
        boton.className = `${guardar.className} ${clases}`;
        guardar.before(boton);

        return boton;
    };
    const volver = crearBoton('Volver al paso anterior', 'border-primario! bg-white! text-primario!');
    const continuar = crearBoton('Continuar', '');
    // Con errores del servidor, se abre el primer paso que los tiene
    let actual = Math.max(0, pasos.findIndex((paso) => paso.querySelector('[aria-invalid], .text-error.font-semibold:not(:empty)')));

    const mostrar = (indice, enfocar = true) => {
        actual = indice;
        pasos.forEach((paso, i) => (paso.hidden = i !== indice));
        volver.hidden = indice === 0;
        continuar.hidden = indice === pasos.length - 1;
        guardar.hidden = !continuar.hidden;

        if (enfocar) {
            pasos[indice].querySelector('legend').focus();
        }
    };
    const revisar = (paso) => [...paso.querySelectorAll('input, select, textarea')].every((campo) => campo.reportValidity());

    volver.addEventListener('click', () => mostrar(actual - 1));
    continuar.addEventListener('click', () => revisar(pasos[actual]) && mostrar(actual + 1));
    formulario.addEventListener('submit', (evento) => {
        // Intro en un paso intermedio equivale a "Continuar"
        if (!guardar.hidden && revisar(pasos[actual])) {
            return;
        }

        evento.preventDefault();

        if (guardar.hidden) {
            continuar.click();
        }
    });
    mostrar(actual, false);
});

// Folio sugerido: siguiente número según el tipo y el año, mientras la persona no escriba otro
const folio = document.querySelector('[data-folios]');

if (folio) {
    const sugeridos = JSON.parse(folio.dataset.folios);
    const { clase, fecha } = folio.form.elements;
    let manual = folio.value !== '';
    const sugerir = () => {
        if (!manual) {
            folio.value = sugeridos[fecha.value.slice(0, 4)]?.[clase.value] ?? '';
        }
    };

    folio.addEventListener('input', () => (manual = folio.value !== ''));
    clase.addEventListener('change', sugerir);
    fecha.addEventListener('change', sugerir);
    sugerir();
}

// Permisos: sugiere los días hábiles (lunes a viernes) entre las fechas, mientras la persona no escriba otros
const dias = document.querySelector('[data-dias-habiles]');

if (dias) {
    const { fecha_inicio: inicio, fecha_termino: termino } = dias.form.elements;
    let manual = dias.value !== '';
    const sugerir = () => {
        if (inicio.value && (!termino.value || termino.value < inicio.value)) {
            termino.value = inicio.value;
        }
        termino.min = inicio.value;

        if (manual || !inicio.value) {
            return;
        }

        let habiles = 0;
        const fin = new Date(`${termino.value}T12:00`);

        for (const dia = new Date(`${inicio.value}T12:00`); dia <= fin && habiles < 60; dia.setDate(dia.getDate() + 1)) {
            habiles += dia.getDay() % 6 ? 1 : 0;
        }
        dias.value = habiles || '';
    };

    dias.addEventListener('input', () => (manual = dias.value !== ''));
    [inicio, termino].forEach((campo) => campo.addEventListener('change', sugerir));
}

// Convivencia: la fecha de firma solo se muestra para acuerdos y entrevistas
const tipoConvivencia = document.querySelector('[data-tipo-convivencia]');

if (tipoConvivencia) {
    const firma = document.querySelector('[data-firma]');
    const mostrar = () => {
        const seFirma = ['Acuerdo', 'Entrevista'].includes(tipoConvivencia.value);
        firma.hidden = !seFirma;
        firma.querySelector('input').disabled = !seFirma;
    };

    tipoConvivencia.addEventListener('change', mostrar);
    mostrar();
}

// Citaciones: la nueva fecha solo se pide al reprogramar
const estadoCitacion = document.querySelector('[data-estado-citacion]');

if (estadoCitacion) {
    const nuevaFecha = document.querySelector('[data-nueva-fecha]');
    const mostrar = () => {
        const reprograma = estadoCitacion.value === 'Reprogramada';
        nuevaFecha.hidden = !reprograma;
        nuevaFecha.querySelector('input').disabled = !reprograma;
    };

    estadoCitacion.addEventListener('change', mostrar);
    mostrar();
}

// Formulario de roles: un permiso sensible marca y bloquea "Rol delicado" (el servidor aplica la misma regla)
const delicado = document.querySelector('[data-rol-delicado]');

if (delicado) {
    const sensibles = [...document.querySelectorAll('[data-permiso-sensible]')];
    const aviso = document.getElementById('aviso-delicado');
    let marcaManual = delicado.checked;

    const actualizar = () => {
        const obligado = sensibles.some((casilla) => casilla.checked);

        delicado.disabled = obligado;
        delicado.checked = obligado || marcaManual;
        aviso.hidden = !obligado;
    };

    delicado.addEventListener('change', () => (marcaManual = delicado.checked));
    sensibles.forEach((casilla) => casilla.addEventListener('change', actualizar));
    actualizar();
}
