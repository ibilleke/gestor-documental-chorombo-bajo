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
            error = 'Solo se aceptan archivos PDF o Word.';
        } else if (mb > Number(campo.dataset.maximoMb)) {
            error = `El archivo pesa ${peso} MB. El máximo es ${campo.dataset.maximoMb} MB.`;
        }

        campo.setCustomValidity(error);
        estado.classList.toggle('text-error', error !== '');
        estado.textContent = error || (archivo ? `Archivo elegido: ${archivo.name} (${mb < 0.1 ? 'menos de 0,1' : peso} MB)` : '');
    });
});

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
