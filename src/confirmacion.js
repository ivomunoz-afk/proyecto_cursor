import { reactive } from 'vue';

export const dialogoConfirmacion = reactive({
    visible: false,
    titulo: '',
    mensaje: '',
    accion: '',
    registro: '',
    confirmarTexto: 'Confirmar',
    cancelarTexto: 'Cancelar',
});

let resolver = null;
let origenFoco = null;
let cambiosPendientes = false;
let permitirSiguienteVisita = false;
let confirmacionNavegacion = null;
let proteccionInstalada = false;
let visitar = null;

export function marcarCambiosPendientes(hayCambios) {
    cambiosPendientes = Boolean(hayCambios);
}

export function hayCambiosPendientes() {
    return cambiosPendientes;
}

function destinoInterno(url) {
    if (url instanceof URL) {
        return `${url.pathname}${url.search}${url.hash}`;
    }

    return String(url);
}

function esNavegacionInterna(url) {
    return (
        url.origin === window.location.origin &&
        (url.pathname === '/' ||
            url.pathname === '/unidades' ||
            url.pathname === '/solicitudes' ||
            url.pathname.startsWith('/solicitudes/'))
    );
}

function pedirSalida(destino) {
    if (confirmacionNavegacion) {
        return;
    }

    confirmacionNavegacion = pedirConfirmacion({
        titulo: 'Salir sin guardar',
        accion: 'Cambiar de módulo',
        registro: 'Formulario',
        mensaje: 'Hay cambios sin guardar. Si continúas, se perderán.',
    }).then((aceptada) => {
        confirmacionNavegacion = null;

        if (!aceptada) {
            return;
        }

        permitirSiguienteVisita = true;
        visitar?.(destino);
    });
}

function interceptarClic(evento) {
    if (!cambiosPendientes || permitirSiguienteVisita) {
        return;
    }

    const enlace = evento.target.closest?.('a[href]');

    if (!enlace) {
        return;
    }

    const url = new URL(enlace.href, window.location.origin);

    if (!esNavegacionInterna(url)) {
        return;
    }

    if (
        url.pathname === window.location.pathname &&
        url.search === window.location.search
    ) {
        return;
    }

    evento.preventDefault();
    evento.stopImmediatePropagation();
    pedirSalida(`${url.pathname}${url.search}${url.hash}`);
}

export function instalarProteccionNavegacion(router) {
    visitar = (destino) => router.visit(destino);

    if (proteccionInstalada) {
        return;
    }

    proteccionInstalada = true;
    document.addEventListener('click', interceptarClic, true);

    router.on('before', (event) => {
        if (permitirSiguienteVisita) {
            permitirSiguienteVisita = false;
            return;
        }

        if (!cambiosPendientes) {
            return;
        }

        event.preventDefault();
        pedirSalida(destinoInterno(event.detail.visit.url));
    });
}

export function pedirConfirmacion(opciones) {
    if (dialogoConfirmacion.visible) {
        return Promise.resolve(false);
    }

    origenFoco =
        document.activeElement instanceof HTMLElement
            ? document.activeElement
            : null;

    dialogoConfirmacion.titulo = opciones.titulo ?? 'Confirmar';
    dialogoConfirmacion.mensaje = opciones.mensaje ?? '';
    dialogoConfirmacion.accion = opciones.accion ?? '';
    dialogoConfirmacion.registro = opciones.registro ?? '';
    dialogoConfirmacion.confirmarTexto = opciones.confirmarTexto ?? 'Confirmar';
    dialogoConfirmacion.cancelarTexto = opciones.cancelarTexto ?? 'Cancelar';
    dialogoConfirmacion.visible = true;

    return new Promise((resolve) => {
        resolver = resolve;
    });
}

export function resolverConfirmacion(aceptada) {
    if (!resolver) {
        return;
    }

    const resolverActual = resolver;
    const foco = origenFoco;

    resolver = null;
    origenFoco = null;
    dialogoConfirmacion.visible = false;
    resolverActual(Boolean(aceptada));

    if (foco && document.contains(foco)) {
        foco.focus();
    }
}
