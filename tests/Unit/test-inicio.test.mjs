import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const welcome = readFileSync(
    new URL('../../resources/js/pages/Welcome.vue', import.meta.url),
    'utf8',
);
const menu = readFileSync(
    new URL('../../src/components/AppMenu.vue', import.meta.url),
    'utf8',
);
const layout = readFileSync(
    new URL('../../src/layouts/AppLayout.vue', import.meta.url),
    'utf8',
);

test('IU1 Welcome shows the Inicio title, short text and module links', () => {
    assert.match(welcome, /<h1 class="unidades-titulo">Inicio<\/h1>/);
    assert.match(
        welcome,
        /Desde aquí puedes administrar las unidades y consultar las\s+solicitudes\./,
    );
    assert.match(welcome, /href="\/unidades"/);
    assert.match(welcome, /Administrar unidades/);
    assert.match(welcome, /href="\/solicitudes"/);
    assert.match(welcome, /Consultar solicitudes/);
});

test('IU2 Welcome does not render lists, forms or indicators', () => {
    assert.doesNotMatch(welcome, /<form/);
    assert.doesNotMatch(welcome, /UnidadesTable|SolicitudesTable|UnidadForm/);
    assert.doesNotMatch(welcome, /Nueva unidad|Nueva solicitud/);
    assert.doesNotMatch(welcome, /indicador/i);
});

test('IU3 AppMenu marks Inicio as the current section on /', () => {
    const rutas = readFileSync(
        new URL('../../src/rutas.js', import.meta.url),
        'utf8',
    );

    assert.match(rutas, /href: '\/', etiqueta: 'Inicio', seccion: 'inicio'/);
    assert.match(rutas, /href: '\/responsables', etiqueta: 'Responsables'/);
    assert.match(rutas, /href: '\/historial', etiqueta: 'Historial'/);
    assert.match(menu, /rutasInternas/);
    assert.match(menu, /aria-current/);
    assert.match(menu, /Actual/);
});

test('IU4 AppLayout shows the app name, menu and content slot', () => {
    assert.match(layout, /Gestión de Solicitudes/);
    assert.match(layout, /<AppMenu/);
    assert.match(layout, /<slot \/>/);
});
