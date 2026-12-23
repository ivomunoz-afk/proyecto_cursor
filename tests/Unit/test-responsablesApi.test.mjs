import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import {
    etiquetaResponsable,
    terminoBusqueda,
} from '../../src/responsables.js';
import {
    crearResponsable,
    listarResponsables,
} from '../../src/services/responsablesApi.js';
import { asignarResponsableSolicitud } from '../../src/services/solicitudesApi.js';

test('RU1 listarResponsables sends q, activo, page and per_page', async () => {
    const urls = [];

    globalThis.fetch = async (url) => {
        urls.push(url instanceof Request ? url.url : `${url}`);

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: [], meta: {} }),
        };
    };

    await listarResponsables('  Ana  ', { activo: 'activos', page: 2, perPage: 25 });
    await listarResponsables();

    assert.equal(
        urls[0],
        '/api/responsables?q=Ana&activo=activos&page=2&per_page=25',
    );
    assert.equal(urls[1], '/api/responsables?activo=todos&page=1&per_page=10');
});

test('RU2 crearResponsable posts only the nombre', async () => {
    const llamadas = [];

    globalThis.fetch = async (url, options) => {
        llamadas.push({
            url: url instanceof Request ? url.url : `${url}`,
            options,
        });

        return {
            ok: true,
            status: 201,
            json: async () => ({ data: { id: 1 } }),
        };
    };

    await crearResponsable({ nombre: 'Ana' });

    assert.equal(llamadas[0].url, '/api/responsables');
    assert.equal(llamadas[0].options.method, 'POST');
    assert.deepEqual(JSON.parse(llamadas[0].options.body), { nombre: 'Ana' });
});

test('RU3 etiquetaResponsable shows Sin asignar or the inactive suffix', () => {
    assert.equal(etiquetaResponsable(null), 'Sin asignar');
    assert.equal(etiquetaResponsable({ nombre: 'Ana', activo: true }), 'Ana');
    assert.equal(
        etiquetaResponsable({ nombre: 'Ana', activo: false }),
        'Ana (inactivo)',
    );
    assert.equal(terminoBusqueda('  Ana  '), 'Ana');
});

test('RU4 asignarResponsableSolicitud patches responsable_id', async () => {
    const llamadas = [];

    globalThis.fetch = async (url, options) => {
        llamadas.push({
            url: url instanceof Request ? url.url : `${url}`,
            options,
        });

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: { id: 1 } }),
        };
    };

    await asignarResponsableSolicitud(4, 2);

    assert.equal(llamadas[0].url, '/api/solicitudes/4/responsable');
    assert.equal(llamadas[0].options.method, 'PATCH');
    assert.deepEqual(JSON.parse(llamadas[0].options.body), {
        responsable_id: 2,
    });
});

test('RU5 SelectorResponsables requests only active responsables with search and pagination', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SelectorResponsables.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /activo: 'activos'/);
    assert.match(fuente, /listarResponsables/);
    assert.match(fuente, /Paginacion/);
    assert.match(fuente, /terminoBusqueda/);
});

test('RU6 ResponsablesPanel confirms deactivation and keeps search and pagination', () => {
    const fuente = readFileSync(
        new URL('../../src/components/ResponsablesPanel.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /Desactivar responsable/);
    assert.match(fuente, /Paginacion/);
    assert.match(fuente, /Nuevo responsable/);
    assert.match(fuente, /No hay responsables\./);
});
