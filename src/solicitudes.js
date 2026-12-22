export const LONGITUD_TITULO = 50;
export const LONGITUD_DESCRIPCION = 255;

export const ETIQUETAS_TIPO = {
    mantenimiento: 'Mantenimiento',
    insumos: 'Insumos',
};

export const ETIQUETAS_ESTADO = {
    pendiente: 'Pendiente',
    en_proceso: 'En proceso',
    cerrada: 'Cerrada',
};

export function etiquetaTipo(tipo) {
    return ETIQUETAS_TIPO[tipo] ?? tipo;
}

export function etiquetaEstado(estado) {
    return ETIQUETAS_ESTADO[estado] ?? estado;
}

export function consultaListado(busqueda = '') {
    const params = new URLSearchParams(
        busqueda.startsWith('?') ? busqueda.slice(1) : busqueda,
    );
    const estado = params.get('estado') || 'todas';
    const page = Number(params.get('page') || 1);
    const perPage = Number(params.get('per_page') || 10);

    return {
        estado: ['todas', 'pendiente', 'en_proceso', 'cerrada'].includes(estado)
            ? estado
            : 'todas',
        page: Number.isInteger(page) && page >= 1 ? page : 1,
        perPage: [10, 25, 50].includes(perPage) ? perPage : 10,
    };
}

export function queryListado({ estado, page, perPage }) {
    const params = new URLSearchParams();
    params.set('estado', estado || 'todas');
    params.set('page', String(page || 1));
    params.set('per_page', String(perPage || 10));

    return params.toString();
}
