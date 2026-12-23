import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import {
    listarAsignaciones,
    listarAsignacionesSolicitud,
} from '../../src/services/historialApi.js';
import { esRutaInterna, rutasInternas, seccionDeRuta } from '../../src/rutas.js';
import { etiquetaResponsable } from '../../src/responsables.js';

test('HU1 listarAsignaciones sends responsable, page and per_page', async () => {
    const urls = [];

    globalThis.fetch = async (url) => {
        urls.push(url instanceof Request ? url.url : `${url}`);

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: [], meta: {} }),
        };
    };

    await listarAsignaciones({ responsable: '3', page: 2, perPage: 25 });
    await listarAsignaciones();

    assert.equal(
        urls[0],
        '/api/asignaciones?responsable=3&page=2&per_page=25',
    );
    assert.equal(
        urls[1],
        '/api/asignaciones?responsable=todos&page=1&per_page=10',
    );
});

test('HU2 listarAsignacionesSolicitud requests the solicitud history', async () => {
    const urls = [];

    globalThis.fetch = async (url) => {
        urls.push(url instanceof Request ? url.url : `${url}`);

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: [], meta: {} }),
        };
    };

    await listarAsignacionesSolicitud(8, { page: 2, perPage: 25 });

    assert.equal(
        urls[0],
        '/api/solicitudes/8/asignaciones?page=2&per_page=25',
    );
});

test('HU3 rutasInternas includes Historial and recognizes the path', () => {
    assert.equal(
        rutasInternas.some(
            (ruta) => ruta.href === '/historial' && ruta.etiqueta === 'Historial',
        ),
        true,
    );
    assert.equal(esRutaInterna('/historial'), true);
    assert.equal(seccionDeRuta('/historial'), 'historial');
});

test('HU4 etiquetaResponsable covers empty, active and inactive names', () => {
    assert.equal(etiquetaResponsable(null), 'Sin asignar');
    assert.equal(etiquetaResponsable({ nombre: 'Ana', activo: true }), 'Ana');
    assert.equal(
        etiquetaResponsable({ nombre: 'Ana', activo: false }),
        'Ana (inactivo)',
    );
});

test('HI2 AppMenu uses the shared route registry', () => {
    const menu = readFileSync(
        new URL('../../src/components/AppMenu.vue', import.meta.url),
        'utf8',
    );

    assert.match(menu, /rutasInternas/);
    assert.match(menu, /seccionDeRuta/);
});
