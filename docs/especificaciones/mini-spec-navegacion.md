# Mini-Spec: navegación de la aplicación

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).

## Objetivo
Organizar Inicio, Unidades, Solicitudes, Responsables e Historial en una interfaz común.

## Navegación
- Inicio: /
- Unidades: /unidades
- Solicitudes: /solicitudes y /solicitudes/{id}
- Responsables: /responsables
- Historial: /historial
- Permitir acceso directo, recarga y botones Atrás/Adelante.

## Estructura
- Nombre de la aplicación: Gestión de Solicitudes.
- Menú lateral en escritorio.
- Menú desplegable en móvil.
- Mostrar la sección activa con texto y diferenciación visual.
- Cada página tiene un título claro.
- El detalle incluye ubicación y regreso a Solicitudes.
- Reutilizar el sistema visual definido en mini-spec-ui.md
Utiliza los siguientes archivos:
- src/layouts/AppLayout.vue Estructura común y áreas de contenido
- src/components/AppMenu.vue Menú
- src/components/UnidadesPanel.vue Mantenedor extraído del componente actual
- resources/js/pages/Welcome.vue Inicio
- resources/js/pages/Unidades.vue Entrada Inertia de unidades
- resources/js/pages/Solicitudes.vue Entrada Inertia de solicitudes
- resources/js/pages/Responsables.vue Entrada Inertia de responsables
- resources/js/pages/Historial.vue Entrada Inertia de historial
- src/rutas.js Registro único de rutas internas

## Inicio
Mostrar una explicación breve y acceso a:
- Administrar unidades
- Consultar solicitudes
No mostrar indicadores ni funcionalidades existentes.

## Interacción
- Cerrar el menú móvil al seleccionar una opción.
- Permitir uso con teclado y foco visible.
- Si hay cambios sin guardar, confirmar antes de navegar dentro de la aplicación mediante el diálogo propio.
- Cancelar conserva la página y el formulario.

## Aceptación
N1. Los módulos comparten estructura y estilos.
N2. El menú identifica la sección actual.
N3. Las rutas funcionan al abrirlas directamente y al recargar.
N4. El menú funciona en escritorio y móvil.
N5. Navegar no descarta silenciosamente cambios.
N6. El mantenedor conserva sus funcionalidades.
