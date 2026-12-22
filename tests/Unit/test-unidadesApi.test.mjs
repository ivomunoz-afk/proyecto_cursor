import assert from 'node:assert/strict';
import test from 'node:test';
import {
    listarUnidades,
    requestUnidades,
} from '../../src/services/unidadesApi.js';

test('U5 listarUnidades trims q and omits the parameter when it is blank', async () => {
    const urls = [];

    globalThis.fetch = async (url) => {
        urls.push(String(url));

        return {
            ok: true,
            status: 200,
            json: async () => ({ data: [] }),
        };
    };

    await listarUnidades('  adm-01  ');
    await listarUnidades('   ');
    await listarUnidades('');

    assert.equal(urls[0], '/api/unidades?q=adm-01&estado=todas&page=1&per_page=10');
    assert.equal(urls[1], '/api/unidades?estado=todas&page=1&per_page=10');
    assert.equal(urls[2], '/api/unidades?estado=todas&page=1&per_page=10');
});

test('U6 requestUnidades distinguishes success, validation, http and connection errors', async () => {
    globalThis.fetch = async () => ({
        ok: true,
        status: 200,
        json: async () => ({ data: [{ id: 1 }] }),
    });

    const exito = await requestUnidades('/api/unidades');
    assert.equal(exito.ok, true);
    assert.deepEqual(exito.data, [{ id: 1 }]);

    globalThis.fetch = async () => ({
        ok: false,
        status: 422,
        json: async () => ({
            message: 'Los datos enviados no son válidos.',
            errors: { codigo: ['El código ya está en uso.'] },
        }),
    });

    const validacion = await requestUnidades('/api/unidades');
    assert.equal(validacion.ok, false);
    assert.equal(validacion.kind, 'validation');
    assert.deepEqual(validacion.errors.codigo, ['El código ya está en uso.']);

    globalThis.fetch = async () => ({
        ok: false,
        status: 404,
        json: async () => ({ message: 'Unidad no encontrada.' }),
    });

    const http = await requestUnidades('/api/unidades/999');
    assert.equal(http.ok, false);
    assert.equal(http.kind, 'http');
    assert.equal(http.message, 'Unidad no encontrada.');

    globalThis.fetch = async () => {
        throw new Error('network');
    };

    const conexion = await requestUnidades('/api/unidades');
    assert.equal(conexion.ok, false);
    assert.equal(conexion.kind, 'connection');
    assert.equal(conexion.message, 'No se pudo conectar con el servidor.');
});
