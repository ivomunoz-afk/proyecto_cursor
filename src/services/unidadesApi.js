import { terminoBusqueda } from '../unidades.js';

const JSON_HEADERS = {
    Accept: 'application/json',
};

function validationResult(body) {
    return {
        ok: false,
        kind: 'validation',
        status: 422,
        message: body?.message || 'Los datos enviados no son válidos.',
        errors: body?.errors || {},
    };
}

function httpResult(response, body) {
    return {
        ok: false,
        kind: 'http',
        status: response.status,
        message: body?.message || `Error HTTP ${response.status}.`,
        errors: null,
    };
}

function connectionResult() {
    return {
        ok: false,
        kind: 'connection',
        status: null,
        message: 'No se pudo conectar con el servidor.',
        errors: null,
    };
}

export async function requestUnidades(path, options = {}) {
    let response;

    try {
        response = await fetch(path, {
            ...options,
            headers: {
                ...JSON_HEADERS,
                ...(options.headers || {}),
            },
        });
    } catch {
        return connectionResult();
    }

    let body = null;

    try {
        body = await response.json();
    } catch {
        body = null;
    }

    if (response.ok) {
        return {
            ok: true,
            status: response.status,
            data: body?.data,
            meta: body?.meta ?? null,
        };
    }

    if (response.status === 422) {
        return validationResult(body);
    }

    return httpResult(response, body);
}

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
