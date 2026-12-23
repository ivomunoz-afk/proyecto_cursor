# Mini-Spec: responsables de solicitudes
 
Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).
 
## Objetivo
Registrar responsables, asignarlos a solicitudes abiertas.
 
## Historias
HU1. Registrar y consultar responsables.
HU2. Activar y desactivar responsables.
HU3. Asignar y reasignar solicitudes abiertas.
HU4. Consultar solicitudes popr responsable y estado.
 
## Datos
Responsable:
- id: autoincremental numérico. único
- nombre: obligatorio, trim, máximo 100 caracteres
- activo: booleano. verdadero por defecto
- created_at y updated_at
Se permiten nombres iguales, la identidad depende del id
 
Solicitud:
- Agregar responsable_id nullable como clave foránea
- Las solicitudes existentes quedan sin responsable
- No eliminar solicitudes ni asociaciones en cascada
 
## Reglas de Negocio
- Una solicitud puede tener solo un responsable.
- Solo responsables activos reciben nuevas asignaciones.
- Permitir asignación y reasignación en solicitudes pendientes o en_proceso.
- Rechazar cambios de asignación en solicitudes cerradas.
- Asignar no modifica el estado ni otros datos de la solicitud.
- Repetir la asignación al mismo responsable conserva el resultado, sin efectos adicionales.
- Desactivar un responsable conserva sus asignaciones.
- Las asignaciones existentes de responsables inactivos siguen visibles y pueden consultarse.
- No implementar eliminación, edición de nombres ni desasignación en este incremento.
 
## API de responsables
GET /api/responsables?q=&activo=todos&page=1&per_page=10
POST /api/responsables
PATCH /api/responsables/{id}/estado
 
POST recibe:
{ "nombre": "Responsable Demo"}
 
PATCH recibe:
{ "activo": false }
 
Cada responsable devuelve:
id, nombre y activo
 
Parámetros de listado:
- q: coincidencia parcial por nombre, sin distinguir mayúsculas.
- activo: todos, activos o inactivos; predeterminado todos.
- page: entero >= 1; predeterminado 1.
- per_page: 10, 25 o 50; predeterminado 10.
- Orden estable por nombre e id.
- Parámetros inválido: 404
 
## Integración con solicitudes
PATCH /api/solicitudes/{id}/responsable
 
recibe:
{ "responsable_id": 1 }
 
responsable_id es obligatorio y debe identificar un responsable existente y activo.
 
la respuesta devuelve la solicitud actualizada.
 
GET /api/solicitudes agrega el parámetro responsable:
- todos: sin restricción, valor predeterminado
- sin_asignar: solicitudes con responsable_id null
- id_existente: solicitudes de ese responsable, aunque esté inactivo
 
Combinar responsable y estado antes de paginar.
Valores inválidos del filtro: 422
 
Listado y detalle incorporan responsable: { id, nombre, activo } o null.
Conservar los demás campos del contrato existente.
 
## Respuestas
- Consultas y cambios: 200 con data.
- Creación: 201 con data.
- Listados: data y meta según el contrato existente: current_page, last_page, per_page y total.
- Validación o regla incumplida: 422 con message y errors.
- Rechazar una operación no debe modificar los datos.
 
## Interfaz
- Agregar Responsables al menú y layout existentes.
- Incluir resgistro, listado búsqueda, paginación (componente) y cambio de actividad.
- Mostrar responsable en listado y detalle de solicitudes.
- Mostrar "Sin asignar" cuando corresponda.
- Mantener visible al responsable asignado aunque esté inactivo.
- Selector de asignación: solo activos, con búsqueda y paginación.
- Filtro de consulta: incluir activos, inactivos y Sin asignar.
- Confirmar para asignar, reasignar y desactivar.
- Mostrar éxito después de recibir respuesta de Laravel.
- Actualizar listado y detalle después de asignar.
- Mantener filtros y página al volver al detalle.
- Volver a página 1 cuando cambien los filtros.
 
## Arquitectura e integración
- Responsables es un catálogo independiente de usuarios.
- Centralizar la asignación en una acción de aplicación.
- Comprobar reglas y persistir de forma consistente.
- Aplicar estilos según mini-spec-ui.md
- Mantener las convenciones del servicio HTTP existente.
- Cargar relaciones evitando consultas adicionales por fila.
 
## Criterios de aceptación
A1. Registrar un nombre válido y consuktar al responsable activo.
A2. Rechazar nombre vacío o mayor a 100 caracteres.
A3. Desactivar y reactivar sin perder asignaciones.
A4. Asignar y ver el mismo responsable en listado y detalle.
A5. Rechazar un responsable inactivo sin alterar la solicitud.
A6. Rechazar asignación sobre una solicitud cerradas.
A7. Reasignar sin modificar el estado.
A8. Cancelar la confirmación conserva la asignación anterior.
A9. Filtrar por responsable y estado con totales correctos.
A10. Consultar asignaciones de responsables inactivos.
A11. Conservar solicitudes existentes y funcionalidades de Unidades.
A12. Si la solicitud se cierra o el responsable se desactiva antes de guardar, rechazar la asignación.
 
## Fuera de alcance
Autenticado, permisos, notificaciones, desasignación y datos personales adicionales. El historial de asignaciones está en mini-spec-historial.md.
 