# Mini-spec: unidades administrativas

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).

## Objetivo
Gestionar unidades administrativas.

## Alcance
Listar, registrar, editar, buscar, activar y desactivar.

## Datos
Tabla: unidades
- id: identificador numérico autoincremental
- codigo: obligatorio, único, máximo 12 caracteres después de trim
- nombre: obligatorio, máximo 80 caracteres después de quitar espacios exteriores
- activa: booleano, verdadero al crear
- marcas de tiempo created_at y updated-at de Laravel.

## Reglas
- Normalizar codigo con trim y mayúsculas antes de validar
- Quitar espacios exteriores de nombre
- Rechazar nombre vacío o compuesto solo de espacios
- No eliminar registros
- Mostrar unidades activas e inactivas
- Buscar por código o nombre, sin distinguir mayúsculas
- Al editar, conservar el id
- Para cambiar estado, enviar el valor deseado de activa
- El código no debe ser modificado

## API
GET /api/unidades?q=texto
POST /api/unidades
PUT /api/unidades/{id}
PATCH /api/unidades/{id}/estado

### Cuerpos
POST /api/unidades
```json
{ "codigo": "adm-01", "nombre": "  Mesa de entrada  " }
```

PUT /api/unidades/{id}
```json
{ "codigo": "ADM-01", "nombre": "Mesa de entrada" }
```
PUT actualiza solo `codigo` y `nombre`. El estado se cambia únicamente con PATCH.

PATCH /api/unidades/{id}/estado
```json
{ "activa": false }
```
`activa` es booleano JSON (`true` o `false`).

### Respuesta de una unidad
```json
{
  "data": {
    "id": 1,
    "codigo": "ADM-01",
    "nombre": "Mesa de entrada",
    "activa": true,
    "created_at": "2026-12-21T13:00:00.000000Z",
    "updated_at": "2026-12-21T13:00:00.000000Z"
  }
}
```

Listado: 200 con {"data": [...]}. Cada elemento tiene la misma forma que la unidad anterior.
Creación: 201 con {"data": {...}}.
Actualización y estado: 200 con {"data": {...}}.

### Errores
Validación: 422
```json
{
  "message": "Los datos enviados no son válidos.",
  "errors": {
    "codigo": ["El código ya está en uso."]
  }
}
```
Duplicado después de normalizar: 422 en `errors.codigo`.

Unidad inexistente: 404
```json
{ "message": "Unidad no encontrada." }
```

## Interfaz
Listado, formulario reutilizable y búsqueda.
Mostrar carga, lista vacía, error de conexión y errores por campo.
Deshabilitar envío mientras se guarda.
Conservar los datos del formulario si ocurre un error.

## Aceptación
CA1. Crear una unidad válida, recargar el navegador y verla en el listado.
CA2. Crear `adm-01` y luego ` ADM-01 `; el segundo intento responde 422 en `errors.codigo`.
CA3. Editar una unidad, comprobar el mismo `id` y que el total de registros no aumenta.
CA4. Desactivar y reactivar; el registro sigue existiendo y cambia solo `activa`.
CA5. Buscar un texto inexistente y mostrar el estado de cero coincidencias.
CA6. Provocar un 422 y ver cada mensaje junto a su campo.
CA7. Detener y volver a levantar Laravel; los datos siguen en `database/database.sqlite`.
CA8: Editar una unidad e intentar modificar el código, generando un error asociado.

## Restricciones
Javascript y fetch.
Una pantalla.
No desplegar ni integrar sistemas institucionales.

## Listado paginado
GET /api/unidades?q=texto&estado=todas&page=1&per_page=10

- estado: totas, activas o inactivas
- page: entero >= 1
- per_page: 10, 25 o 50
- Predeterminados: todas, 1 y 10
- parámetros inválidos: 422
- Aplica búsqueda y estado antes de paginar
- Orden: codigo y, como desempate, id.
- Conservar la búsqueda literal de %, _ y \
- Responder data y meta: current_page, last_page, per_page y total
- Sin resultados: data vacío, total=0 y last_page=1