# Diseño

El mantenedor de unidades vive en `/unidades`. Solicitudes vive en `/solicitudes` y `/solicitudes/{id}`. Responsables vive en `/responsables`. Historial vive en `/historial`. El criterio visual está en `especificaciones/mini-spec-ui.md`. La navegación común está en `especificaciones/mini-spec-navegacion.md`. Este documento describe cómo quedó implementado ese diseño.

## Superficie

Inicio, Unidades y Solicitudes comparten `AppLayout.vue`. En unidades, al cargar se ven el título, **Nueva unidad**, la búsqueda, el filtro de estado y el listado. El formulario permanece oculto hasta crear o editar.

```text
Unidades administrativas                    [Nueva unidad]

[ Formulario, solo si está abierto ]

Buscar [____________] [Buscar]   Estado [Todas]

Código | Nombre | Estado | Acciones
```

El panel usa un ancho máximo de 960 px, fondo claro y superficies blancas. Los estilos del starter y su modo oscuro no se aplican al mantenedor.

## Sistema visual

Los valores viven como variables CSS en `.unidades-app`, dentro de `src/styles/unidades.css`.

| Token | Valor | Uso |
|---|---|---|
| `--color-fondo` | `#f8fafc` | Fondo de página |
| `--color-superficie` | `#ffffff` | Filas, formulario y bloques |
| `--color-primario` | `#1d4ed8` | Nueva unidad, Buscar, Guardar |
| `--color-texto` | `#0f172a` | Texto principal |
| `--color-texto-secundario` | `#475569` | Ayudas y avisos |
| `--color-error` | `#991b1b` | Errores |
| `--color-exito` | `#166534` | Confirmaciones |
| `--fuente` | `system-ui, sans-serif` | Toda la pantalla |
| `--texto-base` | `16px` | Cuerpo |
| `--espacio-1` a `--espacio-4` | 8, 16, 24 y 32 px | Separación |
| `--radio` | `8px` | Controles y filas |
| `--control-alto` | `44px` | Alto mínimo de controles |

Los botones tienen hover. El primario oscurece el azul; el resto aclara el fondo y el borde.

## Componentes

| Componente | Qué muestra |
|---|---|
| `UnidadesPanel.vue` | Encabezado, búsqueda, filtro, estados y mensajes |
| `UnidadForm.vue` | Alta o edición, con las mismas etiquetas y acciones |
| `UnidadesTable.vue` | Columnas Código, Nombre, Estado y Acciones |
| `SolicitudesPanel.vue` | Encabezado, filtro, paginación y alta de solicitudes |
| `SolicitudForm.vue` | Alta; no pide la fecha de solicitud |
| `SolicitudesTable.vue` | Columnas Folio, Fecha, Título, Tipo, Estado, Unidad, Responsable y Acciones |
| `SolicitudDetalle.vue` | Folio, fecha de solicitud, datos, unidad, responsable, selector y transiciones |
| `ResponsablesPanel.vue` | Encabezado, búsqueda, filtro, paginación y alta de responsables |
| `ResponsableForm.vue` | Alta de nombre |
| `ResponsablesTable.vue` | Columnas Nombre, Estado y Acciones |
| `SelectorResponsables.vue` | Responsables activos, con búsqueda y paginación |
| `HistorialPanel.vue` | Filtro por responsable, paginación y listado de eventos |
| `HistorialTable.vue` | Columnas Fecha, Folio, Título, Anterior y Nuevo |

En alta el botón principal dice **Guardar unidad**. En edición dice **Guardar cambios**. **Cancelar** cierra el formulario. Si hay cambios sin guardar, Cancelar, Nueva unidad o Editar de otra fila piden confirmación.

Código y Nombre son obligatorios y tienen etiqueta visible. En edición, Código sigue editable para poder intentar un cambio; Laravel responde 422 y el mensaje queda junto al campo. El código persistido no cambia.

## Listado y acciones

Cada fila muestra el estado como texto: Activa o Inactiva. Las acciones también son texto: **Editar**, y **Activar** o **Desactivar**. Desactivar pide confirmación. Activar se ejecuta de inmediato.

La búsqueda consulta la API con `q`. El filtro de estado recorta el listado ya recibido. Si no hay filas y no hubo búsqueda, el aviso es “No hay unidades.” Si la búsqueda o el filtro no dejan filas, el aviso es “No hay coincidencias.”

## Estados de la pantalla

| Estado | Qué ve la persona |
|---|---|
| Carga | “Cargando unidades…” y controles deshabilitados |
| Lista vacía | Aviso de que no hay unidades |
| Cero coincidencias | Aviso de que no hay coincidencias |
| Error de listado | Mensaje y **Reintentar** |
| Guardado | “Guardando...” y sin reenvío |
| 422 | Cada error junto a su campo; se conservan los valores |
| Éxito | El mensaje aparece después de una respuesta correcta de la API |
| Error de operación | Mensaje y **Reintentar** si la acción se puede repetir |

Tras crear, editar, activar o desactivar, el listado se vuelve a pedir con la misma `q` y se conserva el filtro.

## Solicitudes

Al cargar `/solicitudes` se ven el título, **Nueva solicitud**, el filtro de estado, la paginación y el listado. El formulario permanece oculto hasta crear.

```text
Solicitudes                                 [Nueva solicitud]

[ Formulario, solo si está abierto ]

Estado [Todas]   Responsable [Todos]

Folio | Fecha | Título | Tipo | Estado | Unidad | Responsable | Acciones
```

La columna **Fecha** y el detalle muestran `fecha_solicitud` con `formatearFechaSolicitud`: día, mes, año, hora y minuto en hora local. El detalle etiqueta el dato como **Fecha de solicitud**. El alta no incluye ese campo.

En escritorio ancho la fila de solicitudes es una grilla de ocho columnas. Por debajo de 1100 px la fila pasa a una columna, el encabezado se oculta y cada dato muestra su etiqueta. El listado muestra el responsable o “Sin asignar”. El detalle permite asignar o reasignar con confirmación mientras la solicitud está abierta.

## Responsables

Al cargar `/responsables` se ven el título, **Nuevo responsable**, la búsqueda, el filtro de estado, la paginación y el listado. El formulario permanece oculto hasta crear. Desactivar pide confirmación. Activar se ejecuta de inmediato.

## Historial

Al cargar `/historial` se ven el título, el filtro de responsable, la paginación y el listado de eventos, del más reciente al más antiguo. El folio abre el detalle de la solicitud. El detalle muestra el mismo historial debajo del responsable.

## Escritorio y móvil

En unidades, la fila de escritorio es una grilla de cuatro columnas. Por debajo de 768 px la fila pasa a una columna, el encabezado de tabla se oculta y cada dato muestra su etiqueta. El padding de página baja a 16 px. El listado y el formulario se usan sin scroll horizontal de página. En solicitudes, a 375 px tampoco hay scroll horizontal.

## Accesibilidad prevista

Los controles miden al menos 44 px de alto. El estado no depende solo del color. Los avisos de carga y éxito usan `role="status"`; los errores, `role="alert"`. La spec pide navegación por teclado y foco visible en las acciones principales.
