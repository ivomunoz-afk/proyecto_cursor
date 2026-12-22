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

# Reglas
- Crear solo para unidades existentes y activas
- Laravel establece estado pendiente al crear
- Rechazar id, estado y folio enviados en creación
- Permitir pendiente -> en_proceso -> cerrada
- Rechazar saltos, retrocesos y cambios al mismo estado
- Una solicitud cerrada queda en lectura
- Desactivar la unidad conserva sus solicitudes y permite continuar las ya registradas.
- No editar datos generales ni eliminar en este incremento.

# API
GET /api/solicitudes?estado=todas&page=1&per_page=10
POST /api/solicitudes
GET /api/solicitudes/{id}
PATCH /api/solicitudes/{id}/estado

Listado: 200 con data y meta, como unidades. Si es listado inválido, 404
Orden: id descendente
Estado: todas o uno de los estados definidos
page >= 1; per_page: 10, 25 o 50
Creación: 201 con data. Si llegan id, estado o folio, ignorar.
Detalle y transción: 200 con data.
Validación y transición inválida: 422 con message y errors.
Identificador inexistente: 404

Cada solicitud devuelve sus datos, folio y unidad asociada: id, codigo y nombre.

## Interfaz
Integrarse al menú y layout existentes
Listado paginado (usar componente), registro y detalle.
Selector de unidades activas con búsqueda y paginación
Cantidad visible únicamente para insumos
Confirmar cierre mediante el diálogo propio
Conservar valores y mostrar errores por campo
Al volver del detalle, conservar filtros y página del listado

## Aceptación
S1: Crear, recargar y recuperar la solicitud
S2: Rechazar unidad inexistente o inactiva
S3: Validar cantidad según tipo
S4: Generar folio y estado desde Laravel
S5: Mostrar detalle y unidad asociada
S6: Aceptar solo las transiciones permitidas
S7: Conservar solicitudes al desactivar la unidad
S8: Acceder desde el menú y mediante URL directa
S9: mantener las funcionalidades de unidades

## Fuera del alcance
Adjuntos, inventario, compras, reponsables y notificaciones.