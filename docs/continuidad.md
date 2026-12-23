# Continuidad

## Funcionalidades terminadas
Inicio en `/`, mantenedor de unidades en `/unidades`, solicitudes en `/solicitudes` y `/solicitudes/{id}`, responsables en `/responsables` e historial de asignaciones en `/historial`. Unidades: listar, crear, editar, buscar, paginar, activar y desactivar. Solicitudes: listar, filtrar por estado y responsable, paginar, crear, ver detalle, transicionar `pendiente` → `en_proceso` → `cerrada` y asignar o reasignar un responsable en solicitudes abiertas. Responsables: listar, crear, buscar, paginar, activar y desactivar. Historial: listar eventos de asignación y reasignación, filtrar por responsable, paginar y consultar el historial en el detalle de la solicitud. No hay baja de registros, edición de nombres de responsables ni desasignación.

El incremento de `fecha_solicitud` sigue vigente: Laravel la asigna al crear; la API la devuelve en ISO 8601; el listado y el detalle la muestran en hora local.

El catálogo de responsables sigue vigente. `responsable_id` es nullable. Solo un responsable activo recibe una nueva asignación. Desactivar conserva las asignaciones. El listado y el detalle muestran el responsable o “Sin asignar”.

El incremento actual incorporó el historial. Cada asignación o reasignación efectiva crea un evento en `asignaciones`. Repetir el mismo responsable no agrega evento. La migración completó un evento por cada solicitud que ya tenía responsable. El detalle y `/historial` muestran esos eventos.

La interfaz sigue `docs/especificaciones/mini-spec-ui.md` y `docs/especificaciones/mini-spec-navegacion.md`. Diseño y arquitectura: `docs/diseno.md` y `docs/arquitectura.md`. CORS, límite de peticiones, rechazo de origen ajeno y escape de comodines en las búsquedas están aplicados. No hay login.

## Contrato API
Unidades: `docs/especificaciones/mini-spec-unidades.md`. Rutas: `GET /api/unidades?q=&estado=&page=&per_page=`, `POST /api/unidades`, `PUT /api/unidades/{id}` y `PATCH /api/unidades/{id}/estado`. Listado: 200 con `data` y `meta`. Alta: 201. Cambios: 200. Validación: 422 con `message` y `errors`. Unidad ausente: 404 con `Unidad no encontrada.`

Solicitudes: `docs/especificaciones/mini-spec-solicitudes.md` y `docs/especificaciones/mini-spec-responsables.md`. Rutas: `GET /api/solicitudes?estado=&responsable=&page=&per_page=`, `POST /api/solicitudes`, `GET /api/solicitudes/{id}`, `PATCH /api/solicitudes/{id}/estado` y `PATCH /api/solicitudes/{id}/responsable`. Listado: 200 con `data` y `meta`. Alta: 201. Detalle, transición y asignación: 200. Validación, transición inválida o filtro `responsable` inválido: 422. Solicitud ausente: 404 con `Solicitud no encontrada.` Cada solicitud incluye `fecha_solicitud`, folio, la unidad asociada y `responsable` (`id`, `nombre`, `activo`) o `null`.

Responsables: `docs/especificaciones/mini-spec-responsables.md`. Rutas: `GET /api/responsables?q=&activo=&page=&per_page=`, `POST /api/responsables` y `PATCH /api/responsables/{id}/estado`. Cada responsable devuelve `id`, `nombre` y `activo`. Listado inválido: 404.

Historial: `docs/especificaciones/mini-spec-historial.md`. Rutas: `GET /api/asignaciones?solicitud=&responsable=&page=&per_page=` y `GET /api/solicitudes/{id}/asignaciones?page=&per_page=`. Listado: 200 con `data` y `meta`. Cada evento incluye `id`, `asignado_en`, `solicitud`, `responsable` y `responsable_anterior` o `null`. Filtro inválido: 422. Página inválida: 404. Solicitud ausente: 404.

## Pruebas
Las pruebas de API usan SQLite en memoria. Pest: 119 pruebas y 776 aserciones, todas en Cumple. Node: 26 pruebas de inicio, unidades, solicitudes, responsables e historial, todas en Cumple. PHPStan sin errores. Pint sin cambios pendientes. En el navegador se comprobó `/historial`, el filtro por responsable, el historial en el detalle, la reasignación y las pantallas de unidades y responsables.

Sigue pendiente confirmar teclado y foco visible con el navegador enfocado (US9, UA3 y SUS14). La captura visual a 375 px no se pudo tomar porque la ventana del IDE estaba oculta.

## Pendientes
Confirmar teclado y foco visible con el navegador enfocado. Confirmar el listado de historial a 375 px. La migración de unidades conserva 12 y 80 como literales. La API sigue sin autenticación: la spec pide un laboratorio local sin login. La migración de asignaciones ya se aplicó en `database/database.sqlite`.

## Arranque
Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`
