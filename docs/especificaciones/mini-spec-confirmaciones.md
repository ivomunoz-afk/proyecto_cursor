# Mini-Spec: confirmaciones

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).

## Confirmaciones
- Usar un diálogo propio de Vue.
- No utilizar window.alert, window.confirm ni windows.prompt.
- Aplicar el descarte de cambios, desactivación, cierre de solicitudes, asignación y reasignación.
- Mostrar la acción y el registro afectado.
- Incluir Confirmar y Cancelar, según corresponda.
- Escape cancela.
- Gestionar foco dentro del diálogo y devolverlo al cerrar.
- Cancelar conserva los datos.
- Confirmar ejecuta la acción solo una vez.

## Estructura
- Crea un archivo ConfirmDialog.vue reutilizable.
