# Mini-Spec: diseño y usabilidad

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).

## Objetivo
Unificar la interfaz del proyecto, facilitando su uso sin modificar el backend ni las reglas de negocio. Las demás pantallas Vue del starter quedan fuera de este incremento.

## Diseño visual
- Estilo sobrio, fondo claro y superficies blancas.
- Tipografía system-ui; texto base de 16px.
- Azul #1D4ED8 para acciones principales.
- Texto #0F172A; texto secundario #475569.
- Espaciado de layout: 8, 16, 24 y 32 px. Alto mínimo de controles interactivos: 44 px. El radio de 8 px se mantiene.
- Bordes redondeados de 8px.
- Centralizar colores y medidas variables CSS.

## Organización
- Encabezado con título y botón "Nueva unidad".
- El formulario no se muestra al cargar la página. "Nueva unidad" abre el formulario vacío en modo creación. "Editar" abre el mismo formulario con los datos de esa unidad.
- Búsqueda por `q` contra la API y filtro de estado en el cliente: Todas, Activas e Inactivas. El filtro no agrega parámetros a la API.
- Columnas: Código, Nombre, Estado y Acciones.
- Acciones con texto: Editar, y Activar o Desactivar según el estado actual.
- Adaptar el listado a móvil sin scroll horizontal de página.

## Formularios e interacción
- Reutilizar el formulario para crear y editar.
- Etiquetas visibles, campos obligatorios y errores por campo.
- Al crear, Código es editable. Al editar, Código permanece visible y editable para poder intentar un cambio; Laravel responde 422 y el mensaje se muestra junto al campo. El código persistido no cambia.
- Conservar los datos si ocurre un error.
- Botones principales: "Guardar unidad" o "Guardar cambios"
- Incluir "Cancelar". Si hay cambios sin guardar y se pulsa Cancelar, Nueva unidad o Editar de otra fila, advertir que se perderán. Si no hay cambios, Cancelar cierra el formulario sin advertencia.
- Mostrar "Guardando..." e impedir envíos duplicados
- Confirmar antes de desactivar. Activar no requiere confirmación.
- Mostrar un mensaje de éxito solo después de una respuesta correcta de la API.
- Después de crear, editar, activar o desactivar, volver a consultar el listado con la misma `q` y conservar el filtro de estado.
- Incluir efecto Hover en los botones.

## Estados y accesibilidad
- Diferenciar carga, lista vacía, cero resultados y error.
- Mostrar mensajes claros y opción de reintentar.
- Confirmar éxito solo después de la respuesta de la API.
- Permitir navegación por teclado y foco visible.
- No depender únicamente del color.
- Mantener contraste legible y controles de al menos 44px de alto.

## Restricciones
Reutilizar los componentes del mantenedor (`App.vue`, `UnidadForm.vue`, `UnidadesTable.vue`). Aplicar el sistema visual de este documento. No reutilizar los estilos del starter ni su modo oscuro.
No modificar el contrato API.

## Aceptación
1. Listado y formulario usan los mismos colores, tipografía, espaciado y radios.
2. En un viewport de 375 px de ancho, el listado y el formulario se usan sin scroll horizontal de página. En escritorio, las cuatro columnas permanecen visibles.
3. Nueva unidad, Buscar, filtro, Editar, Activar/Desactivar, Guardar y Cancelar se alcanzan y activan con teclado, con foco visible.
4. Un 422 muestra cada mensaje junto a su campo y conserva los valores.
5. Durante el guardado no se puede reenviar; tras actualizar se conservan `q` y el filtro de estado.
6. El frontend compila y se mantienen listar, crear, editar, buscar, activar, desactivar y CA8.