export const rutasInternas = [
    { href: '/', etiqueta: 'Inicio', seccion: 'inicio' },
    { href: '/unidades', etiqueta: 'Unidades', seccion: 'unidades' },
    { href: '/solicitudes', etiqueta: 'Solicitudes', seccion: 'solicitudes' },
    { href: '/responsables', etiqueta: 'Responsables', seccion: 'responsables' },
    { href: '/historial', etiqueta: 'Historial', seccion: 'historial' },
];

export function seccionDeRuta(pathname) {
    if (pathname === '/unidades' || pathname.startsWith('/unidades/')) {
        return 'unidades';
    }

    if (pathname === '/solicitudes' || pathname.startsWith('/solicitudes/')) {
        return 'solicitudes';
    }

    if (pathname === '/responsables' || pathname.startsWith('/responsables/')) {
        return 'responsables';
    }

    if (pathname === '/historial' || pathname.startsWith('/historial/')) {
        return 'historial';
    }

    return 'inicio';
}

export function esRutaInterna(pathname) {
    return (
        pathname === '/' ||
        pathname === '/unidades' ||
        pathname === '/solicitudes' ||
        pathname.startsWith('/solicitudes/') ||
        pathname === '/responsables' ||
        pathname === '/historial'
    );
}
