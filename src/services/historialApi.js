import { requestApi } from './api.js';

export function listarAsignaciones(opciones = {}) {
    const params = new URLSearchParams();
    const responsable = opciones.responsable || 'todos';
    const page = opciones.page || 1;
    const perPage = opciones.perPage || 10;

    if (opciones.solicitud) {
        params.set('solicitud', String(opciones.solicitud));
    }

    params.set('responsable', responsable);
    params.set('page', String(page));
    params.set('per_page', String(perPage));

    return requestApi(`/api/asignaciones?${params.toString()}`);
}

export function listarAsignacionesSolicitud(id, opciones = {}) {
    const params = new URLSearchParams();
    params.set('page', String(opciones.page || 1));
    params.set('per_page', String(opciones.perPage || 10));

    return requestApi(`/api/solicitudes/${id}/asignaciones?${params.toString()}`);
}
