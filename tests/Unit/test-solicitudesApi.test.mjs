import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import {
    consultaListado,
    etiquetaEstado,
    etiquetaTipo,
    formatearFechaSolicitud,
    queryListado,
} from '../../src/solicitudes.js';
import {
    crearSolicitud,
    listarSolicitudes,
} from '../../src/services/solicitudesApi.js';

test('SU6 listarSolicitudes sends estado, page and per_page with defaults', async () => {
    const urls = [];

    globalThis.fetch = async (url) => {
        urls.push(url instanceof Request ? url.url : `${url}`);

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: [], meta: {} }),
        };
    };

    await listarSolicitudes();
    await listarSolicitudes({ estado: 'cerrada', page: 2, perPage: 25 });

    assert.equal(
        urls[0],
        '/api/solicitudes?estado=todas&responsable=todos&page=1&per_page=10',
    );
    assert.equal(
        urls[1],
        '/api/solicitudes?estado=cerrada&responsable=todos&page=2&per_page=25',
    );
});

test('SU7 crearSolicitud posts JSON and omits cantidad for mantenimiento payloads', async () => {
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

    await crearSolicitud({
        unidad_id: 1,
        tipo: 'mantenimiento',
        titulo: 'Cambio de luminaria',
        descripcion: 'Reemplazar tubo del pasillo',
    });

    assert.equal(llamadas[0].url, '/api/solicitudes');
    assert.equal(llamadas[0].options.method, 'POST');
    assert.equal(
        llamadas[0].options.headers['Content-Type'],
        'application/json',
    );
    assert.deepEqual(JSON.parse(llamadas[0].options.body), {
        unidad_id: 1,
        tipo: 'mantenimiento',
        titulo: 'Cambio de luminaria',
        descripcion: 'Reemplazar tubo del pasillo',
    });
    assert.equal(
        Object.hasOwn(JSON.parse(llamadas[0].options.body), 'fecha_solicitud'),
        false,
    );
});

test('SU8 consultaListado and queryListado keep valid list params and restore defaults', () => {
    assert.deepEqual(consultaListado('estado=cerrada&page=2&per_page=25'), {
        estado: 'cerrada',
        responsable: 'todos',
        page: 2,
        perPage: 25,
    });
    assert.deepEqual(
        consultaListado('estado=otro&responsable=otro&page=0&per_page=15'),
        {
            estado: 'todas',
            responsable: 'todos',
            page: 1,
            perPage: 10,
        },
    );
    assert.equal(
        queryListado({
            estado: 'pendiente',
            responsable: 'sin_asignar',
            page: 3,
            perPage: 50,
        }),
        'estado=pendiente&responsable=sin_asignar&page=3&per_page=50',
    );
});

test('SU9 etiquetaTipo and etiquetaEstado show the Spanish labels', () => {
    assert.equal(etiquetaTipo('mantenimiento'), 'Mantenimiento');
    assert.equal(etiquetaTipo('insumos'), 'Insumos');
    assert.equal(etiquetaEstado('pendiente'), 'Pendiente');
    assert.equal(etiquetaEstado('en_proceso'), 'En proceso');
    assert.equal(etiquetaEstado('cerrada'), 'Cerrada');
    assert.match(
        formatearFechaSolicitud('2026-12-22T13:00:00.000000Z'),
        /2026/,
    );
    assert.equal(formatearFechaSolicitud(''), '');
    assert.equal(formatearFechaSolicitud('fecha-invalida'), '');
    assert.equal(formatearFechaSolicitud(null), '');
    assert.equal(formatearFechaSolicitud(undefined), '');
});

test('SU10 SolicitudForm shows cantidad only for insumos and omits it for mantenimiento', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SolicitudForm.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /v-if="valores\.tipo === 'insumos'"/);
    assert.match(fuente, /if \(valores\.tipo === 'insumos'\)/);
    assert.match(fuente, /tieneCambios/);
    assert.doesNotMatch(fuente, /fecha_solicitud/);
    assert.doesNotMatch(fuente, /Fecha de solicitud/);
});

test('SU11 SolicitudesTable shows the list columns and keeps the query on detail links', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SolicitudesTable.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /Folio/);
    assert.match(fuente, /Fecha/);
    assert.match(fuente, /formatearFechaSolicitud/);
    assert.match(fuente, /solicitud\.fecha_solicitud/);
    assert.match(fuente, /Título/);
    assert.match(fuente, /Tipo/);
    assert.match(fuente, /Estado/);
    assert.match(fuente, /Unidad/);
    assert.match(fuente, /Responsable/);
    assert.match(fuente, /etiquetaResponsable/);
    assert.match(fuente, /Ver detalle/);
    assert.match(fuente, /\/solicitudes\/\$\{solicitud\.id\}\?\$\{consulta\}/);
});

test('SU12 empty list messages distinguish no records from no matches', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SolicitudesPanel.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /No hay solicitudes\./);
    assert.match(fuente, /No hay coincidencias\./);
});

test('SU14 SolicitudDetalle shows the request date with the other record fields', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SolicitudDetalle.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /Fecha de solicitud/);
    assert.match(fuente, /formatearFechaSolicitud/);
    assert.match(fuente, /solicitud\.fecha_solicitud/);
    assert.match(fuente, /Responsable/);
    assert.match(fuente, /SelectorResponsables/);
    assert.match(fuente, /pedirConfirmacion/);
});

test('SU13 SelectorUnidades requests only active units with search and pagination', () => {
    const fuente = readFileSync(
        new URL('../../src/components/SelectorUnidades.vue', import.meta.url),
        'utf8',
    );

    assert.match(fuente, /estado: 'activas'/);
    assert.match(fuente, /listarUnidades/);
    assert.match(fuente, /Paginacion/);
    assert.match(fuente, /terminoBusqueda/);
});
