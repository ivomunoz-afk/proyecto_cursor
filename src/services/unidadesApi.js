import { terminoBusqueda } from '../unidades.js';
import { requestApi } from './api.js';

export const requestUnidades = requestApi;

export function listarUnidades(q = '', opciones = {}) {
    const params = new URLSearchParams();
    const termino = terminoBusqueda(q);
    const estado = opciones.estado || 'todas';
    const page = opciones.page || 1;
    const perPage = opciones.perPage || 10;

    if (termino !== '') {
        params.set('q', termino);
    }

    params.set('estado', estado);
    params.set('page', String(page));
    params.set('per_page', String(perPage));

    return requestUnidades(`/api/unidades?${params.toString()}`);
}

export function crearUnidad(payload) {
    return requestUnidades('/api/unidades', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function actualizarUnidad(id, payload) {
    return requestUnidades(`/api/unidades/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function cambiarEstadoUnidad(id, activa) {
    return requestUnidades(`/api/unidades/${id}/estado`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ activa }),
    });
}
