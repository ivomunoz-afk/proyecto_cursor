# Mini-Spec: solicitudes

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).

## Objetivo
Registrar y seguir solicitudes viculadas a unidades

## Datos
Solicitud pertenece a Unidad mediante unidad_id
id: identificador único numérico autogenerado
tipo: obligatorio. mantenimiento o insumos.
titulo: obligatorio, trim, máximo de 50 caracteres.
descripcion: obligatorio, trim, máximo de 255 caracteres.
cantidad: obligatorio, numérico. Si es insumos, entero mayor a 0; si es mantenimiento, ausente o null.
estado: obligatorio. pendiente, en_proceso o cerrada
folio: obligatorio, único. SOL- seguido del id con un mínimo de seis dígitos
fecha_solicitud: obligatorio. Fecha y hora de alta. Laravel la asigna al crear. No se edita. La API la devuelve en ISO 8601. La pantalla la muestra en hora local con día, mes, año, hora y minuto.

# Reglas
- Crear solo para unidades existentes y activas
- Laravel establece estado pendiente y fecha_solicitud al crear
- Rechazar id, estado, folio y fecha_solicitud enviados en creación
- fecha_solicitud no cambia al transicionar el estado
- Permitir pendiente -> en_proceso -> cerrada
- Rechazar saltos, retrocesos y cambios al mismo estado
- Una solicitud cerrada queda en lectura
- Desactivar la unidad conserva sus solicitudes y permite continuar las ya registradas.
- No editar datos generales ni eliminar en este incremento.

# API
GET /api/solicitudes?estado=todas&responsable=todos&page=1&per_page=10
POST /api/solicitudes
GET /api/solicitudes/{id}
PATCH /api/solicitudes/{id}/estado
PATCH /api/solicitudes/{id}/responsable

Listado: 200 con data y meta, como unidades. Si es listado inválido, 404
Orden: id descendente
Estado: todas o uno de los estados definidos
page >= 1; per_page: 10, 25 o 50
Creación: 201 con data. Si llegan id, estado, folio o fecha_solicitud, ignorar.
Detalle y transción: 200 con data.
Validación y transición inválida: 422 con message y errors.
Identificador inexistente: 404

Cada solicitud devuelve sus datos, folio, fecha_solicitud, unidad asociada: id, codigo y nombre, y responsable: { id, nombre, activo } o null. fecha_solicitud viaja como fecha y hora ISO 8601. El filtro responsable acepta todos, sin_asignar o un id existente; un valor inválido responde 422.

## Interfaz
Integrarse al menú y layout existentes
Listado paginado (usar componente), registro y detalle.
El listado y el detalle muestran la fecha de solicitud en hora local. El formulario de alta no la pide.
Selector de unidades activas con búsqueda y paginación
Cantidad visible únicamente para insumos
Confirmar cierre mediante el diálogo propio
Conservar valores y mostrar errores por campo
Al volver del detalle, conservar filtros y página del listado
Mostrar el responsable o “Sin asignar”. El detalle permite asignar o reasignar en solicitudes abiertas y muestra el historial de asignaciones.

## Aceptación
S1: Crear, recargar y recuperar la solicitud con su fecha_solicitud
S2: Rechazar unidad inexistente o inactiva
S3: Validar cantidad según tipo
S4: Generar folio, estado y fecha_solicitud desde Laravel
S5: Mostrar detalle, fecha de solicitud y unidad asociada
S6: Aceptar solo las transiciones permitidas
S7: Conservar solicitudes al desactivar la unidad
S8: Acceder desde el menú y mediante URL directa
S9: mantener las funcionalidades de unidades

## Fuera del alcance
Adjuntos, inventario, compras y notificaciones. El catálogo y la asignación de responsables están en mini-spec-responsables.md.