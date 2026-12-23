# Plan de pruebas: historial de asignaciones

## Objetivo
Definir las pruebas unitarias, de integración, de usabilidad y de aceptación del historial, a partir de `../especificaciones/mini-spec-historial.md`. También se usan `../especificaciones/mini-spec-navegacion.md` y `../especificaciones/mini-spec-ui.md` cuando aplican a esta pantalla.

## Alcance
- Unitarias: recurso, cliente Vue y registro de rutas.
- Integración: API del historial, registro al asignar, pantalla y persistencia.
- Usabilidad: `/historial` y `/solicitudes/{id}`.
- Aceptación: HA1 a HA11, más navegación aplicable.
Las pruebas Feature de `/api/asignaciones` siguen en `tests/Feature/test-AsignacionApiTest.php`.
No cambian el contrato de la API ni los criterios HA1–HA11 para hacerlas pasar.

## Entorno
- Las pruebas de API usan SQLite aislado, en memoria.
- `phpunit.xml` fija `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacío, con `force="true"`.
- `RefreshDatabase` en las pruebas Feature.
- No usar `database/database.sqlite` en las pruebas automatizadas de API.
- HA9 se comprueba en `database/database.sqlite` después de migrar.
- Verificar la configuración de SQLite en memoria antes de ejecutar las pruebas de API.

## Orden
1. Unitarias de cliente `fetch` y rutas.
2. Integración de API.
3. Integración de pantalla.
4. Usabilidad en escritorio y a 375 px.
5. Aceptación HA1 a HA11.

## Unitarias

| Id | Pieza | Qué verificar | Origen |
|---|---|---|---|
| HU1 | `listarAsignaciones` | Envía `responsable`, `page` y `per_page`; usa valores por defecto | Historial, API |
| HU2 | `listarAsignacionesSolicitud` | Pide `/api/solicitudes/{id}/asignaciones` con paginación | Historial, API |
| HU3 | `rutasInternas` / `esRutaInterna` | Incluye `/historial` y reconoce la ruta interna | Navegación |
| HU4 | `etiquetaResponsable` | Muestra “Sin asignar”, el nombre activo o el sufijo `(inactivo)` | Historial, interfaz |

## Integración

| Id | Recorrido | Qué verificar | Origen |
|---|---|---|---|
| HI1 | `GET /historial` | 200 e Inertia `Historial` | HA10 |
| HI2 | Menú | Historial abre `/historial` y marca la sección actual | Navegación |
| HI3 | Asignar desde el detalle | El detalle y `/historial` muestran el evento | HA1 |
| HI4 | Reasignar | Aparece un segundo evento con anterior y nuevo | HA2 |
| HI5 | Persistencia | Tras reiniciar Laravel, el historial sigue en `database/database.sqlite` | Datos |

### Casos Feature

| Caso | Escenario | Resultado esperado |
|---|---|---|
| HL1 | Base sin asignaciones | 200, `data: []`, `total: 0` |
| HL2 | Asignar | Crea un evento con anterior nulo |
| HL3 | Reasignar | Crea un segundo evento con el responsable previo |
| HL4 | Repetir el mismo responsable | No agrega evento |
| HL5 | Responsable inactivo o solicitud cerrada | 422; no agrega evento |
| HL6 | Orden y paginación | Más reciente primero; totales correctos |
| HL7 | Filtro por responsable | Incluye eventos como nuevo o anterior |
| HL8 | Filtro inválido | 422; página inválida: 404 |
| HL9 | Historial de una solicitud | Solo sus eventos; solicitud ausente: 404 |
| HL10 | Responsable desactivado | El evento sigue visible con `activo: false` |
| HL11 | Solicitud cerrada | El historial se consulta |

## Usabilidad
- `/historial` en escritorio y a 375 px, sin scroll horizontal de página.
- Filtro, paginación y enlace al detalle usables con teclado.
- El detalle muestra el historial debajo del responsable.

## Aceptación
HA1 a HA11 según `mini-spec-historial.md`.
