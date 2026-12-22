# Plan de pruebas: solicitudes

## Objetivo
Definir las pruebas unitarias, de integración, de usabilidad y de aceptación de solicitudes, a partir de `../especificaciones/mini-spec-solicitudes.md`. También se usan `../especificaciones/mini-spec-navegacion.md`, `../especificaciones/mini-spec-confirmaciones.md` y `../especificaciones/mini-spec-ui.md` cuando aplican a esta pantalla.

## Alcance
- Unitarias: normalización, folio, transiciones, recurso y cliente Vue.
- Integración: API, pantalla y persistencia.
- Usabilidad: `/solicitudes` y `/solicitudes/{id}`.
- Aceptación: S1 a S9, más navegación y confirmaciones aplicables.
Las pruebas Feature de `/api/solicitudes` siguen en `tests/Feature/test-SolicitudApiTest.php`.
No cambian el contrato de la API ni los criterios S1–S9 para hacerlas pasar.

La sección de reglas pide rechazar `id`, `estado` y `folio` enviados en el alta. La sección API y la implementación actual los ignoran y los asigna Laravel. Este plan sigue ese contrato de la API.

## Entorno
- Las pruebas de API usan SQLite aislado, en memoria.
- `phpunit.xml` fija `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacío, con `force="true"`.
- `RefreshDatabase` en las pruebas Feature.
- No usar `database/database.sqlite` en las pruebas automatizadas de API.
- SA1 sí comprueba la persistencia en `database/database.sqlite`.
- Verificar la configuración de SQLite en memoria antes de ejecutar las pruebas de API.
- La spec prohíbe paquetes nuevos. Las unitarias de Vue y la usabilidad pueden hacerse de forma manual en el navegador.

## Orden
1. Unitarias de modelo, recurso y cliente `fetch`.
2. Integración de API.
3. Integración de pantalla.
4. Usabilidad en escritorio y a 375 px.
5. Aceptación S1 a S9.

## Unitarias
Comprueban una pieza aislada, sin levantar la pantalla completa ni la base local.

| Id | Pieza | Qué verificar | Origen | Cobertura actual |
|---|---|---|---|---|
| SU1 | Trim de `titulo` y `descripcion` | Quita espacios exteriores; un texto solo de espacios queda vacío | Solicitudes, datos | Cubierto |
| SU2 | Límites de datos | `titulo` máximo 50 y `descripcion` máximo 255 después del trim | Solicitudes, datos | Cubierto |
| SU3 | `Solicitud::folioPara` | `1` produce `SOL-000001`; un id de más de seis dígitos no se recorta | Solicitudes, datos | Cubierto |
| SU4 | `puedeTransicionarA` | Solo `pendiente→en_proceso` y `en_proceso→cerrada` | Solicitudes, reglas | Cubierto |
| SU5 | `SolicitudResource` | Expone datos, `folio` y `unidad` con `id`, `codigo` y `nombre` | Solicitudes, API | Cubierto |
| SU6 | `listarSolicitudes` | Envía `estado`, `page` y `per_page`; usa valores por defecto | Solicitudes, API | Cubierto |
| SU7 | `crearSolicitud` | POST JSON; en mantenimiento no envía `cantidad` | Solicitudes, interfaz | Cubierto |
| SU8 | `consultaListado` / `queryListado` | Lee y escribe `estado`, `page` y `per_page`; valores inválidos vuelven al defecto | Solicitudes, interfaz | Cubierto |
| SU9 | `etiquetaTipo` / `etiquetaEstado` | Muestra Mantenimiento, Insumos, Pendiente, En proceso y Cerrada | Solicitudes, interfaz | Cubierto |
| SU10 | `SolicitudForm` | Cantidad solo si el tipo es insumos; `tieneCambios` detecta diferencias | Solicitudes, interfaz | Cubierto |
| SU11 | `SolicitudesTable` | Muestra folio, título, tipo, estado, unidad y Ver detalle con la query | Solicitudes, interfaz | Cubierto |
| SU12 | Mensaje vacío | Sin filtro: “No hay solicitudes.”; con filtro: “No hay coincidencias.” | UI, estados | Cubierto |
| SU13 | `SelectorUnidades` | Pide solo unidades activas, con búsqueda y paginación | Solicitudes, interfaz | Cubierto |

## Integración
Comprueban el recorrido entre Vue, la API y SQLite.

| Id | Recorrido | Qué verificar | Origen | Cobertura actual |
|---|---|---|---|---|
| SI1 | `GET /api/solicitudes` | 200, `data` y `meta`, orden por `id` descendente | Solicitudes, API | Cubierto |
| SI2 | `POST /api/solicitudes` | 201, trim, `pendiente`, folio y fila persistida | S1, S4 | Cubierto |
| SI3 | Unidad inexistente o inactiva | 422 en `errors.unidad_id`; no hay fila | S2 | Cubierto |
| SI4 | Cantidad según tipo | Insumos exige entero mayor que 0; mantenimiento omite o `null` | S3 | Cubierto |
| SI5 | `GET /api/solicitudes/{id}` | 200 con la solicitud y la unidad asociada | S5 | Cubierto |
| SI6 | `PATCH .../estado` | Solo transiciones permitidas; 422 en saltos, retrocesos y mismo estado | S6 | Cubierto |
| SI7 | Id inexistente | 404 con `{"message":"Solicitud no encontrada."}` | Solicitudes, API | Cubierto |
| SI8 | Listado inválido | 404 con `{"message":"Listado no válido."}` | Solicitudes, API | Cubierto |
| SI9 | Filtro y paginación | `estado`, `page` y `per_page` se aplican antes de paginar | Solicitudes, API | Cubierto |
| SI10 | Pantalla y API | Crear, filtrar, paginar, ver detalle y transicionar desde `/solicitudes` | Solicitudes, interfaz | Cubierto |
| SI11 | 422 en pantalla | Cada mensaje aparece junto a su campo y se conservan los valores | Solicitudes, interfaz | Cubierto |
| SI12 | Persistencia | Tras reiniciar Laravel, los datos siguen en `database/database.sqlite` | S1 | Cubierto |
| SI13 | Sin edición ni baja | `PUT` y `DELETE` no modifican ni borran la fila | Solicitudes, reglas | Cubierto |
| SI14 | Unidad desactivada | La solicitud sigue visible y puede continuar | S7 | Cubierto |
| SI15 | Unidades intactas | Crear, editar, buscar, paginar, activar y desactivar siguen funcionando | S9 | Cubierto |

### Casos Feature de la API

| Caso | Escenario | Resultado esperado | Cobertura actual |
|---|---|---|---|
| L1 | Base sin solicitudes | 200, `data: []`, `last_page: 1`, `per_page: 10`, `total: 0` | Cubierto |
| L2 | Listado con datos | Cada elemento trae datos, `folio` y `unidad` (`id`, `codigo`, `nombre`) | Cubierto |
| L3 | Orden | `id` descendente | Cubierto |
| L4 | 11 solicitudes, `per_page=10` | Página 1 con 10 filas; `last_page: 2`; página 2 con la restante | Cubierto |
| L5 | `per_page` 25 o 50 | 200 y `meta.per_page` acorde | Cubierto |
| L6 | `estado=todas` o ausente | Incluye pendiente, en proceso y cerrada | Cubierto |
| L7 | `estado=pendiente`, `en_proceso` o `cerrada` | Solo ese estado; el filtro va antes de paginar | Cubierto |
| L8 | Filtro sin coincidencias | 200 y `data: []` | Cubierto |
| L9 | `estado` distinto de los permitidos | 404 `{"message":"Listado no válido."}` | Cubierto |
| L10 | `page=0`, `page` no entero o `per_page=15` | 404 `{"message":"Listado no válido."}` | Cubierto |
| C1 | Alta de mantenimiento válida con espacios | 201; título y descripción recortados; `cantidad` nula; `pendiente` | Cubierto |
| C2 | Alta de insumos con cantidad 3 | 201 y `cantidad` 3 | Cubierto |
| C3 | El cuerpo envía `id`, `estado` y `folio` | 201; Laravel asigna id, `pendiente` y folio | Cubierto |
| C4 | Folio del primer registro | `SOL-000001` | Cubierto |
| C5 | Folio de un id posterior | `SOL-` más el id con al menos seis dígitos | Cubierto |
| C6 | Unidad inexistente | 422 en `errors.unidad_id`; no hay fila | Cubierto |
| C7 | Unidad inactiva | 422 en `errors.unidad_id`; no hay fila | Cubierto |
| C8 | Falta `unidad_id` | 422 en `errors.unidad_id` | Cubierto |
| C9 | Falta `tipo` o tipo inválido | 422 en `errors.tipo` | Cubierto |
| C10 | Falta `titulo`, vacío o solo espacios | 422 en `errors.titulo`; no hay fila | Cubierto |
| C11 | `titulo` de 50 caracteres tras trim | 201 y se persiste | Cubierto |
| C12 | `titulo` de 51 caracteres tras trim | 422 por longitud; no hay fila | Cubierto |
| C13 | Falta `descripcion`, vacía o solo espacios | 422 en `errors.descripcion`; no hay fila | Cubierto |
| C14 | `descripcion` de 255 caracteres tras trim | 201 y se persiste | Cubierto |
| C15 | `descripcion` de 256 caracteres tras trim | 422 por longitud; no hay fila | Cubierto |
| C16 | Insumos sin `cantidad` | 422 en `errors.cantidad` | Cubierto |
| C17 | Insumos con `cantidad` 0, negativa o decimal | 422 en `errors.cantidad` | Cubierto |
| C18 | Mantenimiento con `cantidad` 2 | 422 en `errors.cantidad` | Cubierto |
| C19 | Mantenimiento con `cantidad` omitida o `null` | 201 y `cantidad` nula | Cubierto |
| D1 | Detalle existente | 200 con datos, folio y unidad asociada | Cubierto |
| D2 | Detalle inexistente | 404 `{"message":"Solicitud no encontrada."}` | Cubierto |
| T1 | `pendiente` → `en_proceso` | 200 y estado `en_proceso` | Cubierto |
| T2 | `en_proceso` → `cerrada` | 200 y estado `cerrada` | Cubierto |
| T3 | Salto `pendiente` → `cerrada` | 422 en `errors.estado`; el estado no cambia | Cubierto |
| T4 | Retroceso o mismo estado | 422; el estado no cambia | Cubierto |
| T5 | Cambio sobre una solicitud cerrada | 422; permanece cerrada | Cubierto |
| T6 | Falta `estado` o estado inválido | 422 en `errors.estado` | Cubierto |
| T7 | Transición de un id inexistente | 404 `{"message":"Solicitud no encontrada."}` | Cubierto |
| T8 | Transición tras desactivar la unidad | 200; la solicitud continúa | Cubierto |
| R1 | `PUT` o `DELETE /api/solicitudes/{id}` | No edita datos generales ni elimina la fila | Cubierto |

## Usabilidad
Se observan en `/solicitudes` y `/solicitudes/{id}`, con el sistema visual de la mini-spec de UI. No modifican el backend.

| Id | Qué observar | Criterio | Origen |
|---|---|---|---|
| SUS1 | Carga inicial | El formulario no se muestra; hay título y “Nueva solicitud” | Solicitudes, interfaz |
| SUS2 | Menú y layout | Solicitudes usa el menú común y marca la sección activa | Navegación N1, N2 |
| SUS3 | Listado | Columnas Folio, Título, Tipo, Estado, Unidad y Acciones; paginación reutilizada | Solicitudes, interfaz |
| SUS4 | Estados del listado | Se distinguen carga, lista vacía, cero coincidencias y error, con Reintentar | UI, estados |
| SUS5 | Filtro de estado | Todas, Pendiente, En proceso y Cerrada consultan la API y vuelven a página 1 | Solicitudes, API |
| SUS6 | Selector de unidades | Solo activas, con búsqueda y paginación | Solicitudes, interfaz |
| SUS7 | Cantidad | Visible solo si el tipo es insumos | Solicitudes, interfaz |
| SUS8 | Guardado | Aparece “Guardando...” y no se puede reenviar | UI, formularios |
| SUS9 | Cancelar y cambios | Sin cambios, Cancelar cierra; con cambios, el diálogo propio advierte | Confirmaciones |
| SUS10 | Cierre | Cerrar pide confirmación; cancelar el diálogo deja la solicitud en proceso | Confirmaciones |
| SUS11 | Cerrada | El detalle queda en lectura y lo indica con texto | Solicitudes, reglas |
| SUS12 | Volver | Desde el detalle se conservan filtro y página | Solicitudes, interfaz |
| SUS13 | Éxito | El mensaje aparece solo después de una respuesta correcta de la API | UI, formularios |
| SUS14 | Teclado y foco | Nueva solicitud, filtro, paginación, Guardar, transiciones y Volver se usan con teclado y foco visible | UI, accesibilidad |
| SUS15 | Móvil y escritorio | A 375 px no hay scroll horizontal; en escritorio ancho se ven las seis columnas | UI, organización |
| SUS16 | Sistema visual | Mismos colores, tipografía, espaciado y radios que unidades | UI aceptación 1 |

## Aceptación
Se ejecutan sobre el laboratorio local, con datos ficticios.

| Id | Criterio | Cómo darlo por cumplido |
|---|---|---|
| S1 | Crear, recargar y recuperar | La solicitud nueva sigue en el listado y en el detalle tras recargar |
| S2 | Unidad inexistente o inactiva | El alta responde 422 en `errors.unidad_id` y no crea la fila |
| S3 | Cantidad según tipo | Insumos exige entero mayor que 0; mantenimiento la omite o deja `null` |
| S4 | Folio y estado desde Laravel | El alta queda `pendiente` con folio `SOL-` e id a seis dígitos, aunque el cuerpo envíe otros valores |
| S5 | Detalle y unidad | El detalle muestra folio, datos y unidad (`codigo` y `nombre`) |
| S6 | Transiciones | Solo `pendiente→en_proceso→cerrada`; la cerrada queda en lectura |
| S7 | Unidad desactivada | Las solicitudes se conservan y se pueden continuar |
| S8 | Menú y URL directa | Se entra desde el menú, con `/solicitudes` y `/solicitudes/{id}`, también al recargar |
| S9 | Unidades | El mantenedor conserva listar, crear, editar, buscar, paginar, activar y desactivar |
| SA1 | Persistencia | Tras detener y levantar Laravel, las solicitudes siguen en SQLite |
| SA2 | Confirmación de cierre | El diálogo propio muestra acción y registro; Cancelar no cierra |
| SA3 | Query del listado | Volver del detalle conserva `estado`, `page` y `per_page` |

## Restricciones
No modificar la API para acomodar una prueba.
No usar la base local en las pruebas automatizadas de API.
No agregar paquetes.
Las pruebas automatizadas de este plan están en `tests/Unit/test-SolicitudNormalizationTest.php`, `tests/Unit/test-solicitudesApi.test.mjs` y `tests/Feature/test-SolicitudApiTest.php`.
