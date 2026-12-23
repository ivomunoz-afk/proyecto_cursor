export const LONGITUD_NOMBRE = 100;

export function terminoBusqueda(q = '') {
    return String(q).trim();
}

export function etiquetaResponsable(responsable) {
    if (!responsable) {
        return 'Sin asignar';
    }

    return responsable.activo
        ? responsable.nombre
        : `${responsable.nombre} (inactivo)`;
}
