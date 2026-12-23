# Plan de pruebas: responsables

## Objetivo
Definir las pruebas unitarias, de integración, de usabilidad y de aceptación de responsables, a partir de `../especificaciones/mini-spec-responsables.md`. También se usan `../especificaciones/mini-spec-navegacion.md`, `../especificaciones/mini-spec-confirmaciones.md` y `../especificaciones/mini-spec-ui.md` cuando aplican a esta pantalla.

## Alcance
- Unitarias: normalización, recurso, etiquetas y cliente Vue.
- Integración: API del catálogo, asignación, filtro de solicitudes, pantalla y persistencia.
- Usabilidad: `/responsables`, `/solicitudes` y `/solicitudes/{id}`.
- Aceptación: A1 a A12, más navegación y confirmaciones aplicables.
Las pruebas Feature de `/api/responsables` y de la asignación siguen en `tests/Feature/test-ResponsableApiTest.php`.
No cambian el contrato de la API ni los criterios A1–A12 para hacerlas pasar.

## Entorno
- Las pruebas de API usan SQLite aislado, en memoria.
- `phpunit.xml` fija `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacío, con `force="true"`.
- `RefreshDatabase` en las pruebas Feature.
- No usar `database/database.sqlite` en las pruebas automatizadas de API.
- RI7 sí comprueba la persistencia en `database/database.sqlite`.
- Verificar la configuración de SQLite en memoria antes de ejecutar las pruebas de API.
- La spec prohíbe paquetes nuevos. Las unitarias de Vue y la usabilidad pueden hacerse de forma manual en el navegador.

## Orden
1. Unitarias de modelo, recurso y cliente `fetch`.
2. Integración de API.
3. Integración de pantalla.
4. Usabilidad en escritorio y a 375 px.
5. Aceptación A1 a A12.

## Unitarias
Comprueban una pieza aislada, sin levantar la pantalla completa ni la base local.

| Id | Pieza | Qué verificar | Origen | Cobertura actual |
|---|---|---|---|---|
| RU1 | `listarResponsables` | Envía `q` recortada, `activo`, `page` y `per_page`; usa valores por defecto | Responsables, API | Cubierto |
| RU2 | `crearResponsable` | POST JSON solo con `nombre` | Responsables, interfaz | Cubierto |
| RU3 | `etiquetaResponsable` / `terminoBusqueda` | Muestra “Sin asignar”, el nombre activo o el sufijo `(inactivo)`; recorta la búsqueda | Responsables, interfaz | Cubierto |
| RU4 | `asignarResponsableSolicitud` | PATCH con `responsable_id` | Responsables, API | Cubierto |
| RU5 | `SelectorResponsables` | Pide solo responsables activos, con búsqueda y paginación | Responsables, interfaz | Cubierto |
| RU6 | `ResponsablesPanel` | Confirma la desactivación; usa paginación | Confirmaciones | Cubierto |
| RU7 | Trim de `nombre` | Quita espacios exteriores; un texto solo de espacios queda vacío | Responsables, datos | Pendiente |
| RU8 | Límite de `nombre` | Máximo 100 caracteres después del trim | Responsables, datos | Pendiente |
| RU9 | `ResponsableResource` | Devuelve solo `id`, `nombre` y `activo` | Responsables, API | Pendiente |
| RU10 | `SolicitudResource` | Incluye `responsable` `{ id, nombre, activo }` o `null` y conserva el contrato anterior | Responsables, API | Parcial (`null`) |
| RU11 | `consultaListado` / `queryListado` | Conservan `responsable=todos`, `sin_asignar` o un id; un valor inválido vuelve a `todos` | Responsables, interfaz | Parcial |
| RU12 | `cambiarEstadoResponsable` | PATCH con `{ "activo": false }` | Responsables, API | Pendiente |
| RU13 | `SolicitudesTable` / `SolicitudDetalle` | Muestran el responsable o “Sin asignar”; el detalle confirma asignación y reasignación | Responsables, interfaz | Parcial |

## Integración
Comprueban el recorrido entre Vue, la API y SQLite.

| Id | Recorrido | Qué verificar | Origen | Cobertura actual |
|---|---|---|---|---|
| RI1 | `GET /responsables` | 200 e Inertia `Responsables` | Navegación N3 | Parcial (solo 200) |
| RI2 | Menú | Responsables abre `/responsables` y marca la sección actual | Navegación N2 | Parcial |
| RI3 | Alta en pantalla | Crear, ver éxito y aparecer en el listado | A1, interfaz | Navegador |
| RI4 | 422 en el formulario | El mensaje queda junto a Nombre y se conserva el valor | A2, UI | Pendiente |
| RI5 | Asignar desde el detalle | Tras confirmar, detalle y listado muestran el mismo responsable | A4 | Navegador |
| RI6 | Volver del detalle | Conserva `estado`, `responsable`, `page` y `per_page` | Responsables, interfaz | Pendiente |
| RI7 | Persistencia | Tras reiniciar Laravel, responsables y asignaciones siguen en `database/database.sqlite` | Responsables, datos | Pendiente |
| RI8 | Unidades y solicitudes previas | El mantenedor sigue igual; las solicitudes existentes quedan sin asignar hasta que se asigne | A11 | Parcial |

### Casos Feature del catálogo

| Caso | Escenario | Resultado esperado | Cobertura actual |
|---|---|---|---|
| RL1 | Base sin responsables | 200, `data: []`, `last_page: 1`, `per_page: 10`, `total: 0` | Pendiente |
| RL2 | Listado con datos | Cada fila trae solo `id`, `nombre` y `activo` | Parcial (A1) |
| RL3 | Orden | Por `nombre` y, si empatan, por `id` | Pendiente |
| RL4 | 11 responsables, `per_page=10` | Página 1 con 10 filas; `last_page: 2`; página 2 con la restante | Pendiente |
| RL5 | `activo=activos` o `inactivos` | Solo ese estado | Pendiente |
| RL6 | `q=ana` | Coincidencia parcial por nombre, sin distinguir mayúsculas | Cubierto |
| RL7 | `q` con `%` o `_` | Se tratan como literales | Pendiente |
| RL8 | `activo` inválido, `page=0` o `per_page=15` | 404 `{"message":"Listado no válido."}` | Cubierto |
| RC1 | Alta con espacios y `activo: false` en el cuerpo | 201; nombre recortado; queda activo | Cubierto |
| RC2 | Nombres iguales | 201 en ambos; la identidad es el `id` | Cubierto |
| RC3 | Nombre vacío, solo espacios o ausente | 422 en `errors.nombre`; no hay fila | Parcial |
| RC4 | Nombre de 100 caracteres tras trim | 201 y se persiste | Pendiente |
| RC5 | Nombre de 101 caracteres tras trim | 422 por longitud; no hay fila | Cubierto |
| RE1 | Desactivar y reactivar | 200; cambia solo `activo` | Cubierto (A3) |
| RE2 | Falta `activo` o no es booleano | 422; el estado no cambia | Pendiente |
| RE3 | Id inexistente | 404 `{"message":"Responsable no encontrado."}` | Cubierto |
| RE4 | `PUT` o `DELETE` | No edita el nombre ni borra la fila | Pendiente |

### Casos Feature de asignación y filtro

| Caso | Escenario | Resultado esperado | Cobertura actual |
|---|---|---|---|
| RA1 | Asignar en `pendiente` | 200; listado y detalle muestran el mismo responsable; el estado no cambia | Cubierto (A4) |
| RA2 | Asignar en `en_proceso` | 200; el estado sigue `en_proceso` | Pendiente |
| RA3 | Reasignar | 200; cambia el responsable; el estado no cambia | Cubierto (A7) |
| RA4 | Repetir el mismo responsable | 200; sin efectos adicionales | Cubierto |
| RA5 | Responsable inactivo | 422; la solicitud no cambia | Cubierto (A5) |
| RA6 | Solicitud cerrada | 422; sigue cerrada y sin cambio de asignación | Cubierto (A6) |
| RA7 | Falta `responsable_id`, no es entero o no existe | 422; la solicitud no cambia | Pendiente |
| RA8 | Solicitud inexistente | 404 `{"message":"Solicitud no encontrada."}` | Cubierto |
| RA9 | Alta de solicitud | Nace con `responsable: null` | Cubierto |
| RF1 | `responsable=todos` o ausente | Sin restricción | Pendiente |
| RF2 | `responsable=sin_asignar` | Solo `responsable_id` nulo | Cubierto (A9) |
| RF3 | Id existente, aunque esté inactivo | Solo esas solicitudes | Cubierto (A10) |
| RF4 | Responsable y estado, antes de paginar | Totales correctos | Cubierto (A9) |
| RF5 | Filtro inválido o id inexistente | 422 en `errors.responsable` | Cubierto |
| RF6 | Filtro con más de una página | `meta.total` cuenta el conjunto filtrado | Pendiente |

## Usabilidad
Se observan en `/responsables`, `/solicitudes` y `/solicitudes/{id}`, con el sistema visual de la mini-spec de UI. No modifican el backend.

| Id | Qué observar | Criterio | Origen |
|---|---|---|---|
| RUS1 | Carga de `/responsables` | Título, “Nuevo responsable”, búsqueda, filtro y paginación; el formulario permanece oculto | Responsables, interfaz |
| RUS2 | Listado del catálogo | Columnas Nombre, Estado y Acciones; Activo o Inactivo en texto | Responsables, interfaz |
| RUS3 | Estados del listado | Se distinguen carga, “No hay responsables.”, “No hay coincidencias.” y error, con Reintentar | UI, estados |
| RUS4 | Filtros del catálogo | Buscar y cambiar estado vuelven a página 1 | Responsables, interfaz |
| RUS5 | Desactivar | El diálogo propio muestra acción y nombre; Cancelar no desactiva | Confirmaciones |
| RUS6 | Activar | Se ejecuta sin diálogo | Responsables, interfaz |
| RUS7 | Listado de solicitudes | Columna Responsable; “Sin asignar” si no hay asignación | Responsables, interfaz |
| RUS8 | Filtro de consulta | Incluye Todos, Sin asignar, activos e inactivos | Responsables, interfaz |
| RUS9 | Selector | Solo activos, con búsqueda y paginación | Responsables, interfaz |
| RUS10 | Asignar y reasignar | Diálogo propio; Cancelar conserva la asignación anterior | A8, confirmaciones |
| RUS11 | Inactivo asignado | Sigue visible en listado y detalle | A10 |
| RUS12 | Cerrada | El detalle no ofrece selector de asignación | A6 |
| RUS13 | Éxito | El mensaje aparece solo después de una respuesta correcta de Laravel | UI, formularios |
| RUS14 | Teclado y foco | Alta, búsqueda, filtro, paginación, asignar y desactivar se usan con teclado y foco visible | UI, accesibilidad |
| RUS15 | Móvil y escritorio | A 375 px no hay scroll horizontal; en escritorio ancho se ven las ocho columnas de solicitudes | UI, organización |
| RUS16 | Sistema visual | Mismos colores, tipografía, espaciado y radios que unidades | UI aceptación 1 |

## Aceptación
Se ejecutan sobre el laboratorio local, con datos ficticios.

| Id | Criterio | Cómo darlo por cumplido | Cobertura actual |
|---|---|---|---|
| A1 | Registrar y consultar | El alta válida queda activa y aparece en el listado | Cubierto |
| A2 | Nombre inválido | Vacío o mayor a 100 responde 422 y no crea fila | Cubierto |
| A3 | Desactivar y reactivar | La asignación se conserva | Cubierto |
| A4 | Asignar y ver | El mismo responsable aparece en listado y detalle | Cubierto |
| A5 | Inactivo | 422 y la solicitud no cambia | Cubierto |
| A6 | Cerrada | 422 y no hay cambio de asignación | Cubierto |
| A7 | Reasignar | Cambia el responsable y el estado permanece | Cubierto |
| A8 | Cancelar confirmación | La asignación anterior se conserva | Navegador |
| A9 | Filtrar | Responsable y estado con totales correctos | Cubierto |
| A10 | Inactivo asignado | Se consulta por ese id y sigue visible | Cubierto |
| A11 | Datos y Unidades | Las solicitudes existentes y el mantenedor se conservan | Parcial |
| A12 | Carrera al guardar | Si se cierra la solicitud o se desactiva el responsable antes de guardar, 422 y sin cambio | Parcial: falta el cierre |

## Prioridad
1. Completar A12 con el cierre de la solicitud antes de guardar.
2. Validar `responsable_id` ausente, no numérico o inexistente, y asignación en `en_proceso`.
3. Cubrir el listado del catálogo: vacío, orden, paginación, filtro `activo` y escape de `LIKE`.
4. Recorrer en navegador A8, volver con filtros, 422 del formulario, solicitud cerrada y 375 px.
5. Persistencia local (RI7) y teclado/foco (RUS14).

## Restricciones
No modificar la API para acomodar una prueba.
No usar la base local en las pruebas automatizadas de API.
No agregar paquetes.
No usar `migrate:fresh`, reset ni borrar datos.
Las pruebas automatizadas de este plan están en `tests/Feature/test-ResponsableApiTest.php` y `tests/Unit/test-responsablesApi.test.mjs`.
