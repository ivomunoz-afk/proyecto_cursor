import { requestUnidades } from './unidadesApi.js';

export function listarSolicitudes(opciones = {}) {
    const params = new URLSearchParams();
    params.set('estado', opciones.estado || 'todas');
    params.set('page', String(opciones.page || 1));
    params.set('per_page', String(opciones.perPage || 10));

    return requestUnidades(`/api/solicitudes?${params.toString()}`);
}

export function obtenerSolicitud(id) {
    return requestUnidades(`/api/solicitudes/${id}`);
}

export function crearSolicitud(payload) {
    return requestUnidades('/api/solicitudes', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function cambiarEstadoSolicitud(id, estado) {
    return requestUnidades(`/api/solicitudes/${id}/estado`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ estado }),
    });
}
