# Diseño

La pantalla del mantenedor vive en `/`. El criterio visual y de interacción está en `especificaciones/mini-spec-ui.md`. Este documento describe cómo quedó implementado ese diseño.

## Superficie

Una sola vista, sin router ni estado global. Al cargar se ven el título, **Nueva unidad**, la búsqueda, el filtro de estado y el listado. El formulario permanece oculto hasta crear o editar.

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
| `App.vue` | Encabezado, búsqueda, filtro, estados y mensajes |
| `UnidadForm.vue` | Alta o edición, con las mismas etiquetas y acciones |
| `UnidadesTable.vue` | Columnas Código, Nombre, Estado y Acciones |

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

## Escritorio y móvil

En escritorio la fila es una grilla de cuatro columnas. Por debajo de 768 px la fila pasa a una columna, el encabezado de tabla se oculta y cada dato muestra su etiqueta. El padding de página baja a 16 px. El listado y el formulario se usan sin scroll horizontal de página.

## Accesibilidad prevista

Los controles miden al menos 44 px de alto. El estado no depende solo del color. Los avisos de carga y éxito usan `role="status"`; los errores, `role="alert"`. La spec pide navegación por teclado y foco visible en las acciones principales.
