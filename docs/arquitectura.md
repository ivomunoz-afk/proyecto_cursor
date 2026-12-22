# Arquitectura

Laboratorio local para gestionar unidades administrativas ficticias. Vue 3 consume una API Laravel 13; SQLite persiste los datos. No hay login, datos reales ni despliegue. Las reglas de negocio y el contrato HTTP están en `especificaciones/mini-spec-unidades.md`. El aspecto de la pantalla está en `especificaciones/mini-spec-ui.md`.

## Vista general

```mermaid
flowchart LR
    navegador["Navegador en /"]
    inertia["Inertia Welcome"]
    vue["App.vue"]
    api["API /api/unidades"]
    sqlite["database/database.sqlite"]

    navegador --> inertia
    inertia --> vue
    vue -->|"fetch relativo"| api
    api --> sqlite
```

Laravel sirve `/` y la API en el mismo origen. En desarrollo, Vite entrega los assets; la página sigue en el host de Laravel. El cliente llama a `/api/...` con rutas relativas.

## Capas

| Capa | Responsabilidad | Piezas |
|---|---|---|
| Entrada web | Entregar la pantalla única | `routes/web.php`, `resources/js/pages/Welcome.vue` |
| Interfaz | Estado de la pantalla, formulario, tabla y estilos | `src/App.vue`, `src/components/`, `src/styles/unidades.css` |
| Cliente HTTP | `fetch`, cabeceras JSON y clasificación de respuestas | `src/services/unidadesApi.js` |
| API | Rutas, límite de peticiones y origen | `routes/api.php`, `bootstrap/app.php` |
| Aplicación | Validar, normalizar y responder | Form requests, `UnidadController`, `UnidadResource` |
| Dominio | Tabla, longitudes y búsqueda por id | `app/Models/Unidad.php` |
| Persistencia | Esquema y archivo SQLite | migración `create_unidades_table`, `database/database.sqlite` |

## Recorrido de una petición API

1. El grupo `api` aplica CORS y `VerificarOrigenLaboratorio`.
2. Las rutas de unidades aplican `throttle:unidades` (120 peticiones por minuto e IP).
3. Alta, edición y estado pasan por un Form Request. La validación fallida responde 422 con `message` y `errors`.
4. El controlador lee o escribe `Unidad` y devuelve `data` mediante `UnidadResource`.
5. Un id inexistente responde 404 con `Unidad no encontrada.`

No hay ruta de baja. `DELETE` no elimina filas.

## Backend

`Unidad` usa la tabla `unidades`. `LONGITUD_CODIGO` (12) y `LONGITUD_NOMBRE` (80) alimentan las reglas de `ReglasUnidad`. La migración ya creada conserva esos límites como literales del esquema.

Antes de validar, `NormalizaCamposUnidad` recorta `codigo` y `nombre`, y pasa `codigo` a mayúsculas. El alta exige código único. La edición exige que `codigo` coincida con el persistido. El estado solo cambia con PATCH y un booleano `activa`.

El listado ordena por `codigo`. Si `q` tiene texto, busca en código o nombre sin distinguir mayúsculas. `%`, `_` y `\` se tratan como caracteres literales.

`StoreUnidadRequest`, `UpdateUnidadRequest` y `UpdateUnidadEstadoRequest` heredan el 422 común de `UnidadFormRequest`. El alta ignora `activa` del cuerpo y crea la unidad activa.

## Frontend

`Welcome.vue` monta `App.vue`. `App.vue` concentra el estado: listado, búsqueda aplicada, filtro de estado, formulario, carga, guardado y mensajes. `UnidadForm.vue` sirve para crear y editar. `UnidadesTable.vue` muestra código, nombre, estado y acciones.

La búsqueda envía `q` a la API. El filtro Todas / Activas / Inactivas se aplica en el cliente y no agrega parámetros. Tras crear, editar o cambiar estado, se vuelve a pedir el listado con la misma `q`.

`unidadesApi.js` envía `Accept: application/json` y, en mutaciones, `Content-Type: application/json`. Distingue éxito, 422, otro error HTTP y fallo de red. No usa `localStorage`.

Los límites 12 y 80 también están en `src/unidades.js` para los atributos `maxlength` del formulario. La validación que decide el alta o la edición sigue en Laravel.

## Datos

| Campo | Uso |
|---|---|
| `id` | Identificador; se conserva al editar |
| `codigo` | Único, máximo 12 tras normalizar; no se modifica en edición |
| `nombre` | Obligatorio, máximo 80 tras recortar |
| `activa` | Verdadero al crear; cambia solo con PATCH |
| `created_at`, `updated_at` | Marcas de Laravel |

El archivo de trabajo es `database/database.sqlite`, fuera de `public/`. Las pruebas automatizadas de API usan SQLite en memoria, según `phpunit.xml`.

## Seguridad del laboratorio

La spec pide un laboratorio local sin login. La API no autentica. Encima de ese alcance hay cuatro controles:

| Control | Comportamiento |
|---|---|
| CORS | Orígenes locales de los puertos 8000 y 5173 |
| Origen | POST, PUT y PATCH con `Origin` o `Referer` ajeno responden 403 |
| Límite | 120 peticiones por minuto e IP en `/api/unidades` |
| Búsqueda | Los comodines de `LIKE` no amplían `q` |

Las peticiones sin `Origin` ni `Referer` siguen el contrato documentado, para clientes que no son el navegador. El frontend interpola texto con `{{ }}`.

## Pruebas y análisis

- Pest: `tests/Feature/test-UnidadApiTest.php`, `tests/Feature/test-UnidadSeguridadApiTest.php`, `tests/Unit/test-UnidadNormalizationTest.php`.
- Node: `tests/Unit/test-unidadesApi.test.mjs`.
- PHPStan nivel 7 sobre `app/`, rutas y configuración.
- El plan de casos de unidades está en `pruebas/test-unidades.md`. El de solicitudes está en `pruebas/test-solicitudes.md`. El de inicio está en `pruebas/test-inicio.md`. Esos archivos no son mini-specs.

## Arranque local

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

La pantalla queda en `http://127.0.0.1:8000/` o `http://localhost:8000/`.
