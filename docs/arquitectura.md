# Arquitectura

Laboratorio local para gestionar unidades administrativas, solicitudes, responsables e historial de asignaciones ficticios. Vue 3 consume una API Laravel 13; SQLite persiste los datos. No hay login, datos reales ni despliegue. Las reglas de negocio y el contrato HTTP están en `especificaciones/mini-spec-unidades.md`, `especificaciones/mini-spec-solicitudes.md`, `especificaciones/mini-spec-responsables.md` y `especificaciones/mini-spec-historial.md`. El aspecto de la pantalla está en `especificaciones/mini-spec-ui.md`. La navegación común está en `especificaciones/mini-spec-navegacion.md`.

## Vista general

```mermaid
flowchart LR
    navegador["Navegador"]
    inertia["Inertia: Inicio, Unidades, Solicitudes, Responsables, Historial"]
    vue["AppLayout y paneles Vue"]
    api["API /api/unidades, /api/solicitudes, /api/responsables y /api/asignaciones"]
    sqlite["database/database.sqlite"]

    navegador --> inertia
    inertia --> vue
    vue -->|"fetch relativo"| api
    api --> sqlite
```

Laravel sirve `/`, `/unidades`, `/solicitudes`, `/solicitudes/{id}`, `/responsables`, `/historial` y la API en el mismo origen. En desarrollo, Vite entrega los assets; la página sigue en el host de Laravel. El cliente llama a `/api/...` con rutas relativas.

## Capas

| Capa | Responsabilidad | Piezas |
|---|---|---|
| Entrada web | Entregar Inicio, Unidades, Solicitudes, Responsables e Historial | `routes/web.php`, `resources/js/pages/Welcome.vue`, `Unidades.vue`, `Solicitudes.vue`, `Responsables.vue`, `Historial.vue` |
| Interfaz | Layout, menú, listados, formularios, detalle y estilos | `src/layouts/AppLayout.vue`, `src/components/`, `src/rutas.js`, `src/styles/unidades.css` |
| Cliente HTTP | `fetch`, cabeceras JSON y clasificación de respuestas | `src/services/api.js`, `unidadesApi.js`, `solicitudesApi.js`, `responsablesApi.js`, `historialApi.js` |
| API | Rutas, límite de peticiones y origen | `routes/api.php`, `bootstrap/app.php` |
| Aplicación | Validar, normalizar, asignar, listar historial y responder | Form requests, controladores, resources, `AsignarResponsableSolicitud` y `ListarAsignaciones` |
| Dominio | Tablas, longitudes, folio, transiciones y búsqueda por id | `app/Models/Unidad.php`, `app/Models/Solicitud.php`, `app/Models/Responsable.php`, `app/Models/Asignacion.php` |
| Persistencia | Esquema y archivo SQLite | migraciones de `unidades`, `solicitudes`, `responsables` y `asignaciones`, `database/database.sqlite` |

## Recorrido de una petición API

1. El grupo `api` aplica CORS y `VerificarOrigenLaboratorio`.
2. Las rutas de unidades aplican `throttle:unidades`, las de solicitudes `throttle:solicitudes`, las de responsables `throttle:responsables` y las de historial `throttle:asignaciones` (120 peticiones por minuto e IP).
3. Alta, edición y estado pasan por un Form Request. La validación fallida responde 422 con `message` y `errors`.
4. El controlador lee o escribe `Unidad` o `Solicitud` y devuelve `data` mediante el resource correspondiente.
5. Un id inexistente responde 404 con `Unidad no encontrada.` o `Solicitud no encontrada.`

No hay ruta de baja. `DELETE` no elimina filas.

## Backend

### Unidades

`Unidad` usa la tabla `unidades`. `LONGITUD_CODIGO` (12) y `LONGITUD_NOMBRE` (80) alimentan las reglas de `ReglasUnidad`. La migración ya creada conserva esos límites como literales del esquema.

Antes de validar, `NormalizaCamposUnidad` recorta `codigo` y `nombre`, y pasa `codigo` a mayúsculas. El alta exige código único. La edición exige que `codigo` coincida con el persistido. El estado solo cambia con PATCH y un booleano `activa`.

El listado ordena por `codigo`. Si `q` tiene texto, busca en código o nombre sin distinguir mayúsculas. `%`, `_` y `\` se tratan como caracteres literales.

`StoreUnidadRequest`, `UpdateUnidadRequest` y `UpdateUnidadEstadoRequest` heredan el 422 común de `UnidadFormRequest`. El alta ignora `activa` del cuerpo y crea la unidad activa.

### Solicitudes

`Solicitud` usa la tabla `solicitudes` y pertenece a una unidad. El alta recorta `titulo` y `descripcion`. Laravel asigna `pendiente`, el folio `SOL-` y `fecha_solicitud` con la fecha y hora del alta. Si el cuerpo envía `id`, `estado`, `folio` o `fecha_solicitud`, se ignoran.

`fecha_solicitud` queda persistida y no cambia al transicionar el estado. Las filas anteriores a esa columna se completaron con `created_at`. El listado ordena por `id` descendente y pagina. El estado solo cambia con PATCH y una transición permitida: `pendiente` → `en_proceso` → `cerrada`.

`StoreSolicitudRequest`, `IndexSolicitudRequest`, `UpdateSolicitudEstadoRequest` y `UpdateSolicitudResponsableRequest` heredan el 422 común de `SolicitudFormRequest`. `SolicitudResource` devuelve los datos, el folio, `fecha_solicitud`, la unidad asociada (`id`, `codigo`, `nombre`) y el responsable (`id`, `nombre`, `activo`) o `null`. El listado acepta `responsable=todos|sin_asignar|{id}`; un filtro inválido responde 422.

### Responsables

`Responsable` usa la tabla `responsables`. El alta recorta `nombre` (máximo 100) y crea el registro activo. Se permiten nombres iguales. El listado ordena por `nombre` e `id`, busca por nombre sin distinguir mayúsculas y filtra `activo=todos|activos|inactivos`. Un listado inválido responde 404. El estado solo cambia con PATCH. No hay edición de nombre, baja ni desasignación.

`AsignarResponsableSolicitud` concentra la asignación: bloquea la solicitud y el responsable, exige solicitud abierta y responsable activo, y si se repite el mismo responsable no modifica la fila. Cuando el responsable cambia, registra un evento en `asignaciones` con el responsable nuevo, el anterior o nulo, y `asignado_en`. `Solicitud` pertenece de forma opcional a un responsable mediante `responsable_id`.

### Historial

`Asignacion` usa la tabla `asignaciones`. `ListarAsignaciones` arma el listado con relaciones, filtro por solicitud o responsable, orden por `asignado_en` e `id` descendente y paginación. `GET /api/asignaciones` consulta el historial general. `GET /api/solicitudes/{id}/asignaciones` consulta el de una solicitud. Un filtro inválido responde 422. Una página inválida responde 404. Una solicitud ausente responde 404 con `Solicitud no encontrada.`

## Frontend

`AppLayout.vue` monta el menú y el contenido. `Welcome.vue` es Inicio. `Unidades.vue` monta `UnidadesPanel.vue`. `Solicitudes.vue` monta `SolicitudesPanel.vue` o `SolicitudDetalle.vue`. `Responsables.vue` monta `ResponsablesPanel.vue`. `Historial.vue` monta `HistorialPanel.vue`. El menú y la protección de navegación leen las rutas internas desde `src/rutas.js`.

En unidades, `UnidadForm.vue` sirve para crear y editar. `UnidadesTable.vue` muestra código, nombre, estado y acciones. La búsqueda envía `q` a la API. El filtro Todas / Activas / Inactivas se aplica en el cliente.

En solicitudes, `SolicitudForm.vue` crea el registro y no pide la fecha. `SolicitudesTable.vue` muestra folio, fecha, título, tipo, estado, unidad, responsable y Ver detalle. `SolicitudDetalle.vue` muestra la fecha de solicitud, el responsable o “Sin asignar”, el selector de responsables activos en solicitudes abiertas y el historial de esa solicitud. `formatearFechaSolicitud` presenta esa fecha en hora local, con día, mes, año, hora y minuto.

En historial, `HistorialPanel.vue` filtra por responsable y pagina. `HistorialTable.vue` muestra fecha, folio, título, responsable anterior y nuevo.

En responsables, `ResponsableForm.vue` registra el nombre. `ResponsablesTable.vue` muestra nombre, estado y Activar o Desactivar.

`api.js` envía `Accept: application/json` y, en mutaciones, `Content-Type: application/json`. Distingue éxito, 422, otro error HTTP y fallo de red. Los servicios de cada módulo reutilizan ese cliente. No usan `localStorage`.

Los límites 12 y 80 también están en `src/unidades.js`. Los de título y descripción están en `src/solicitudes.js`. La validación que decide el alta sigue en Laravel.

## Datos

### Unidades

| Campo | Uso |
|---|---|
| `id` | Identificador; se conserva al editar |
| `codigo` | Único, máximo 12 tras normalizar; no se modifica en edición |
| `nombre` | Obligatorio, máximo 80 tras recortar |
| `activa` | Verdadero al crear; cambia solo con PATCH |
| `created_at`, `updated_at` | Marcas de Laravel |

### Solicitudes

| Campo | Uso |
|---|---|
| `id` | Identificador autogenerado |
| `unidad_id` | Unidad asociada; el alta exige que exista y esté activa |
| `tipo` | `mantenimiento` o `insumos` |
| `titulo` | Obligatorio, máximo 50 tras recortar |
| `descripcion` | Obligatorio, máximo 255 tras recortar |
| `cantidad` | Entero mayor que 0 en insumos; nulo en mantenimiento |
| `estado` | `pendiente`, `en_proceso` o `cerrada` |
| `folio` | Único; `SOL-` más el id con al menos seis dígitos |
| `fecha_solicitud` | Fecha y hora de alta asignada por Laravel; no se edita |
| `responsable_id` | Responsable asignado; nulo si no hay asignación |
| `created_at`, `updated_at` | Marcas de Laravel |

### Responsables

| Campo | Uso |
|---|---|
| `id` | Identificador autogenerado |
| `nombre` | Obligatorio, máximo 100 tras recortar; se permiten duplicados |
| `activo` | Verdadero al crear; cambia solo con PATCH |
| `created_at`, `updated_at` | Marcas de Laravel |

### Asignaciones

| Campo | Uso |
|---|---|
| `id` | Identificador autogenerado |
| `solicitud_id` | Solicitud del evento |
| `responsable_id` | Responsable que queda asignado |
| `responsable_anterior_id` | Responsable previo; nulo en la primera asignación |
| `asignado_en` | Fecha y hora del evento, asignada por Laravel |
| `created_at`, `updated_at` | Marcas de Laravel |

El archivo de trabajo es `database/database.sqlite`, fuera de `public/`. Las pruebas automatizadas de API usan SQLite en memoria, según `phpunit.xml`.

## Seguridad del laboratorio

La spec pide un laboratorio local sin login. La API no autentica. Encima de ese alcance hay cuatro controles:

| Control | Comportamiento |
|---|---|
| CORS | Orígenes locales de los puertos 8000 y 5173 |
| Origen | POST, PUT y PATCH con `Origin` o `Referer` ajeno responden 403 |
| Límite | 120 peticiones por minuto e IP en `/api/unidades`, `/api/solicitudes`, `/api/responsables` y `/api/asignaciones` |
| Búsqueda | Los comodines de `LIKE` no amplían `q` |

Las peticiones sin `Origin` ni `Referer` siguen el contrato documentado, para clientes que no son el navegador. El frontend interpola texto con `{{ }}`.

## Pruebas y análisis

- Pest: `tests/Feature/test-UnidadApiTest.php`, `tests/Feature/test-UnidadSeguridadApiTest.php`, `tests/Feature/test-UnidadPaginacionApiTest.php`, `tests/Feature/test-SolicitudApiTest.php`, `tests/Feature/test-ResponsableApiTest.php`, `tests/Feature/test-AsignacionApiTest.php`, `tests/Feature/test-InicioTest.php`, `tests/Unit/test-UnidadNormalizationTest.php`, `tests/Unit/test-SolicitudNormalizationTest.php`.
- Node: `tests/Unit/test-unidadesApi.test.mjs`, `tests/Unit/test-solicitudesApi.test.mjs`, `tests/Unit/test-responsablesApi.test.mjs`, `tests/Unit/test-historialApi.test.mjs`, `tests/Unit/test-inicio.test.mjs`.
- PHPStan nivel 7 sobre `app/`, rutas y configuración.
- El plan de casos de unidades está en `pruebas/test-unidades.md`. El de solicitudes está en `pruebas/test-solicitudes.md`. El de responsables está en `pruebas/test-responsables.md`. El de historial está en `pruebas/test-historial.md`. El de inicio está en `pruebas/test-inicio.md`. Esos archivos no son mini-specs.

## Arranque local

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

La pantalla queda en `http://127.0.0.1:8000/` o `http://localhost:8000/`. Unidades está en `/unidades`. Solicitudes está en `/solicitudes`. Responsables está en `/responsables`. Historial está en `/historial`.
