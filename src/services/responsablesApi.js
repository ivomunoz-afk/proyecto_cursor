import { requestApi } from './api.js';
import { terminoBusqueda } from '../responsables.js';

export function listarResponsables(q = '', opciones = {}) {
    const params = new URLSearchParams();
    const termino = terminoBusqueda(q);
    const activo = opciones.activo || 'todos';
    const page = opciones.page || 1;
    const perPage = opciones.perPage || 10;

    if (termino !== '') {
        params.set('q', termino);
    }

    params.set('activo', activo);
    params.set('page', String(page));
    params.set('per_page', String(perPage));

    return requestApi(`/api/responsables?${params.toString()}`);
}

export function crearResponsable(payload) {
    return requestApi('/api/responsables', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });
}

export function cambiarEstadoResponsable(id, activo) {
    return requestApi(`/api/responsables/${id}/estado`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ activo }),
    });
}

export async function listarTodosLosResponsables() {
    const responsables = [];
    let pagina = 1;
    let ultimaPagina = 1;

    do {
        const resultado = await listarResponsables('', {
            activo: 'todos',
            page: pagina,
            perPage: 50,
        });

        if (!resultado.ok) {
            return resultado;
        }

        responsables.push(...(resultado.data ?? []));
        ultimaPagina = resultado.meta?.last_page ?? 1;
        pagina += 1;
    } while (pagina <= ultimaPagina);

    return {
        ok: true,
        status: 200,
        data: responsables,
        meta: null,
    };
}
