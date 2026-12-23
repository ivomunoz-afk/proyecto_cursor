# Mini-Spec: historial de asignación de responsabilidades

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).

## Objetivo
Consultar el historial de asignaciones y reasignaciones de responsables en las solicitudes.

## Impacto sobre el proyecto
Hoy la solicitud solo guarda `responsable_id`. Una reasignación reemplaza ese valor y no deja rastro. El mini-spec de responsables dejó el historial fuera de alcance.

Este incremento:
- Agrega la tabla `asignaciones` y registra cada cambio efectivo de responsable.
- Extiende `AsignarResponsableSolicitud` para persistir el evento en la misma transacción.
- Conserva el contrato actual de solicitudes y responsables.
- Agrega consulta API, pantalla `/historial` y el historial en el detalle de la solicitud.
- Completa el registro de asignaciones ya existentes al migrar, sin borrar datos.
- Incorpora Historial al menú, a la navegación interna y al límite de peticiones.

Unidades, el alta de solicitudes y el catálogo de responsables siguen iguales. No hay login.

## Historias
HU1. Registrar cada asignación o reasignación efectiva.
HU2. Consultar el historial general, paginado y filtrado.
HU3. Consultar el historial de una solicitud en su detalle.
HU4. Conservar el historial cuando el responsable se desactiva o la solicitud se cierra.

## Datos
Asignacion:
- id: autoincremental numérico, único
- solicitud_id: obligatorio, clave foránea a solicitudes
- responsable_id: obligatorio, clave foránea a responsables; es el responsable que queda asignado
- responsable_anterior_id: nullable, clave foránea a responsables; nulo en la primera asignación
- asignado_en: obligatorio; Laravel lo asigna al registrar el evento
- created_at y updated_at

No eliminar solicitudes, responsables ni asignaciones en cascada.
Las asignaciones no se editan ni se borran.

Al migrar, cada solicitud que ya tenga `responsable_id` recibe un evento con `responsable_anterior_id` nulo y `asignado_en` igual al momento de la migración. Las solicitudes sin responsable no reciben evento.

## Reglas de negocio
- Una asignación o reasignación efectiva crea exactamente un evento.
- Repetir el mismo responsable no crea evento ni modifica la solicitud.
- Un rechazo de asignación no crea evento ni modifica la solicitud.
- La primera asignación deja `responsable_anterior_id` nulo.
- La reasignación guarda el responsable previo y el nuevo.
- Asignar no modifica el estado ni otros datos de la solicitud.
- Desactivar un responsable conserva el historial y lo deja visible, con el estado actual del responsable.
- Cerrar una solicitud conserva el historial y permite consultarlo.
- El historial es de solo lectura.
- No implementar desasignación, edición ni baja de eventos.

## API
GET /api/asignaciones?solicitud=&responsable=todos&page=1&per_page=10
GET /api/solicitudes/{id}/asignaciones?page=1&per_page=10

Parámetros del listado general:
- solicitud: id existente; si se omite, no restringe.
- responsable: todos, valor predeterminado, o un id existente. Incluye eventos donde ese responsable es el nuevo o el anterior.
- page: entero >= 1; predeterminado 1.
- per_page: 10, 25 o 50; predeterminado 10.
- Orden estable por `asignado_en` descendente e `id` descendente.
- Parámetros de página inválidos: 404 con `Listado no válido.`
- Filtro `solicitud` o `responsable` inválido: 422 con `message` y `errors`.

El historial de una solicitud usa la misma paginación y el mismo orden.
Solicitud inexistente: 404 con `Solicitud no encontrada.`

Cada evento devuelve:
- id
- asignado_en en ISO 8601
- solicitud: { id, folio, titulo }
- responsable: { id, nombre, activo }
- responsable_anterior: { id, nombre, activo } o null

Listados: 200 con `data` y `meta` (`current_page`, `last_page`, `per_page`, `total`).
Cargar relaciones evitando consultas adicionales por fila.

## Interfaz
- Agregar Historial al menú y al layout existentes. Ruta: `/historial`.
- Listado paginado con el componente de paginación.
- Columnas: Fecha, Folio, Título, Anterior y Nuevo.
- Mostrar “Sin asignar” cuando no hay responsable anterior.
- Mostrar el responsable inactivo con la misma etiqueta del resto de la aplicación.
- Fecha en hora local con día, mes, año, hora y minuto.
- Filtro por responsable, incluidos activos e inactivos.
- Folio enlaza al detalle de la solicitud.
- El detalle de la solicitud muestra su historial, del más reciente al más antiguo.
- Tras asignar o reasignar, actualizar detalle e historial.
- Distinguir carga, lista vacía, cero coincidencias y error, con Reintentar.
- Volver a página 1 cuando cambie el filtro.
- Permitir acceso directo, recarga y botones Atrás/Adelante.
- Aplicar estilos según mini-spec-ui.md.

## Arquitectura e integración
- El historial es un módulo de consulta; la escritura ocurre solo al asignar.
- Centralizar el registro del evento en `AsignarResponsableSolicitud`.
- Extraer la consulta del listado fuera del controlador.
- Reutilizar el cliente HTTP compartido y el registro único de rutas internas.
- Validar reglas en Laravel.
- Mantener el laboratorio sin autenticación en este incremento.

## Criterios de aceptación
HA1. Asignar una solicitud abierta crea un evento visible en `/historial` y en el detalle.
HA2. Reasignar crea un segundo evento con el responsable anterior y el nuevo.
HA3. Repetir el mismo responsable no agrega evento.
HA4. Rechazar una asignación no agrega evento ni altera la solicitud.
HA5. El listado ordena del más reciente al más antiguo y pagina con totales correctos.
HA6. Filtrar por responsable incluye eventos donde participa como nuevo o anterior.
HA7. Un responsable inactivo sigue visible en el historial.
HA8. Una solicitud cerrada conserva y muestra su historial.
HA9. Las asignaciones previas a este incremento aparecen tras migrar.
HA10. Acceder desde el menú y mediante URL directa.
HA11. Conservar las funcionalidades de unidades, solicitudes y responsables.

## Fuera de alcance
Autenticación, permisos, notificaciones, desasignación, edición o baja del historial y exportación.
