# Continuidad

## Funcionalidades terminadas
Mantenedor de unidades en `/`: listar, crear, editar, buscar, activar y desactivar. No hay baja de registros. La interfaz sigue `docs/especificaciones/mini-spec-ui.md`. Diseño y arquitectura: `docs/diseno.md` y `docs/arquitectura.md`. CORS, límite de peticiones, rechazo de origen ajeno y escape de comodines en la búsqueda están aplicados. No hay login.

## Contrato API
El contrato vigente está en `docs/especificaciones/mini-spec-unidades.md`. Rutas: `GET /api/unidades?q=`, `POST /api/unidades`, `PUT /api/unidades/{id}` y `PATCH /api/unidades/{id}/estado`. Listado y cambios: 200 con `data`. Alta: 201. Validación: 422 con `message` y `errors`. Unidad ausente: 404 con `Unidad no encontrada.`

## Pruebas
Las pruebas de API usan SQLite en memoria. Pest: 44 pruebas y 217 aserciones, todas en Cumple. Node: U5 y U6 en Cumple. PHPStan sin errores. Usabilidad y aceptación en Cumple, salvo US9 y UA3 en Parcial: foco visible y teclado no se confirmaron en la pestaña automatizada.

## Pendientes
Confirmar teclado y foco visible con el navegador enfocado. La migración conserva 12 y 80 como literales. La API sigue sin autenticación: la spec pide un laboratorio local sin login.

## Arranque
Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`
