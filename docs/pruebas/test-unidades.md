# Plan de pruebas: unidades

## Objetivo
Definir las pruebas unitarias, de integración, de usabilidad y de aceptación del mantenedor de unidades, a partir de `../especificaciones/mini-spec-unidades.md` y `../especificaciones/mini-spec-ui.md`.

## Alcance
- Unitarias: piezas aisladas de normalización, respuesta y cliente Vue.
- Integración: API, pantalla y persistencia.
- Usabilidad: interfaz en `/`.
- Aceptación: CA1 a CA8 y los criterios de la mini-spec de UI.
Las pruebas Feature de `/api/unidades` siguen en `tests/Feature/test-UnidadApiTest.php`.
No cambian el contrato de la API ni los criterios para hacerlas pasar.

## Entorno
- Las pruebas de API usan SQLite aislado, en memoria.
- `phpunit.xml` fija `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacío, con `force="true"`.
- `RefreshDatabase` en las pruebas Feature.
- No usar `database/database.sqlite` en las pruebas automatizadas de API.
- CA7 sí comprueba la persistencia en `database/database.sqlite`.
- Verificar la configuración de SQLite en memoria antes de ejecutar las pruebas de API.
- La spec prohíbe paquetes nuevos. Las unitarias de Vue y la usabilidad pueden hacerse de forma manual en el navegador.

## Orden
1. Unitarias de normalización y del cliente `fetch`.
2. Integración de API.
3. Integración de pantalla.
4. Usabilidad en escritorio y a 375 px.
5. Aceptación CA1 a CA8 y UA1 a UA6.

## Unitarias
Comprueban una pieza aislada, sin levantar la pantalla completa ni la base local.

| Id | Pieza | Qué verificar | Origen |
|---|---|---|---|
| U1 | Normalización de `codigo` | Trim y mayúsculas antes de validar | Unidades, reglas |
| U2 | Normalización de `nombre` | Quita espacios exteriores; un texto solo de espacios queda vacío | Unidades, reglas |
| U3 | Límites de datos | `codigo` máximo 12 y `nombre` máximo 80 después de normalizar | Unidades, datos |
| U4 | `UnidadResource` | Expone `id`, `codigo`, `nombre`, `activa`, `created_at`, `updated_at` | Unidades, respuesta |
| U5 | `listarUnidades` | Recorta `q` y solo agrega el parámetro si queda texto | UI, búsqueda |
| U6 | `requestUnidades` | 2xx devuelve `data`; 422 devuelve `errors`; otro error HTTP y fallo de red se distinguen | Unidades, interfaz |
| U7 | `UnidadForm` | En alta muestra “Guardar unidad”; en edición, “Guardar cambios”; `tieneCambios` detecta diferencias | UI, formularios |
| U8 | `UnidadesTable` | Muestra Activa/Inactiva y el botón Activar o Desactivar según el estado | UI, organización |
| U9 | Filtro de estado | Todas, Activas e Inactivas filtran en cliente y no cambian `q` | UI, organización |
| U10 | Mensaje vacío | Sin búsqueda: “No hay unidades.”; con búsqueda: “No hay coincidencias.” | UI, estados |

## Integración
Comprueban el recorrido entre Vue, la API y SQLite.

| Id | Recorrido | Qué verificar | Origen |
|---|---|---|---|
| I1 | `GET /api/unidades` | 200, `data`, activas e inactivas, orden por `codigo` | Unidades, API |
| I2 | `POST /api/unidades` | 201, normalización, `activa` verdadero, fila persistida | Unidades, API |
| I3 | Duplicado normalizado | 422 en `errors.codigo`; no hay fila extra | CA2 |
| I4 | `PUT /api/unidades/{id}` | 200, mismo `id`, solo cambian `codigo` y `nombre` | Unidades, API |
| I5 | Cambio de código | 422; el código persistido no cambia | CA8 |
| I6 | `PATCH .../estado` | Cambia solo `activa`; el registro sigue existiendo | CA4 |
| I7 | Id inexistente | 404 con `{"message":"Unidad no encontrada."}` | Unidades, errores |
| I8 | Búsqueda `q` | Código o nombre, sin distinguir mayúsculas | Unidades, reglas |
| I9 | Pantalla y API | Crear, editar, buscar y cambiar estado desde `/` actualizan el listado | Unidades, interfaz |
| I10 | 422 en pantalla | Cada mensaje aparece junto a su campo y se conservan los valores | CA6, UI aceptación 4 |
| I11 | Persistencia | Tras reiniciar Laravel, los datos siguen en `database/database.sqlite` | CA7 |
| I12 | Sin eliminación | No hay baja de registros; `DELETE` no borra la fila | Unidades, reglas |

### Casos Feature de la API

| Caso | Escenario | Resultado esperado | Cobertura actual |
|---|---|---|---|
| L1 | Base sin unidades | `GET /api/unidades` responde 200 y `{"data":[]}` | Cubierto |
| L2 | Listado con activas e inactivas | Cada elemento trae `id`, `codigo`, `nombre`, `activa`, `created_at` y `updated_at`; incluye ambos estados | Cubierto |
| L3 | Orden del listado | Las filas salen ordenadas por `codigo` | Cubierto |
| C1 | Alta válida con espacios y minúsculas | 201; persiste `codigo` en mayúsculas, `nombre` sin espacios exteriores y `activa` verdadero | Cubierto |
| C2 | El cuerpo envía `activa: false` | 201; la fila queda activa. El estado solo cambia con PATCH | Cubierto |
| C3 | Código duplicado tras normalizar | 422 en `errors.codigo` con “El código ya está en uso.”; no se inserta otra fila | Cubierto |
| C4 | Falta `codigo` o llega `null` | 422 en `errors.codigo` | Cubierto |
| C5 | `codigo` vacío o solo espacios | 422 en `errors.codigo`; no hay fila | Cubierto |
| C6 | `codigo` de 12 caracteres tras trim | 201 y se persiste | Cubierto |
| C7 | `codigo` de 13 caracteres tras trim | 422 por longitud; no hay fila | Cubierto |
| C8 | `codigo` no textual, por ejemplo número u objeto | 422 en `errors.codigo` | Cubierto |
| C9 | Falta `nombre` o llega `null` | 422 en `errors.nombre` | Cubierto |
| C10 | `nombre` vacío o solo espacios | 422 en `errors.nombre`; no hay fila | Cubierto |
| C11 | `nombre` de 80 caracteres tras quitar espacios exteriores | 201 y se persiste el texto recortado | Cubierto |
| C12 | `nombre` de 81 caracteres tras recortar | 422 por longitud; no hay fila | Cubierto |
| E1 | Editar nombre conservando el id | 200; mismo `id` y la cantidad de filas no aumenta | Cubierto |
| E2 | Enviar el código propio con espacios o minúsculas | 200; el código persistido no cambia y el nombre sí | Cubierto |
| E3 | Enviar el código de otra unidad | 422 en `errors.codigo`; las dos filas quedan iguales | Cubierto |
| E4 | Enviar un código nuevo, aunque no exista | 422; el código persistido no cambia | Cubierto |
| E5 | Editar con `nombre` vacío o solo espacios | 422 en `errors.nombre`; el registro no cambia | Cubierto |
| E6 | `PUT` incluye `activa: false` | 200; cambia el nombre y `activa` sigue igual | Cubierto |
| E7 | Faltan `codigo` o `nombre` en el `PUT` | 422; la fila no cambia | Cubierto |
| E8 | Editar un id inexistente | 404 con `{"message":"Unidad no encontrada."}` | Cubierto |
| S1 | `PATCH` a `false` y luego a `true` | 200; el mismo registro existe y solo cambia `activa` | Cubierto |
| S2 | `PATCH` no recibe `nombre` ni `codigo` en el cuerpo | Esos campos permanecen iguales | Cubierto |
| S3 | Falta `activa`, llega `null` o un texto | 422 en `errors.activa`; el estado no cambia | Cubierto |
| S4 | `PATCH` de un id inexistente | 404 con el mismo mensaje de unidad no encontrada | Cubierto |
| B1 | `q` coincide con el código en minúsculas | 200 y devuelve solo esa unidad | Cubierto |
| B2 | `q` coincide con parte del nombre | 200 y devuelve las coincidencias, incluidas las inactivas | Cubierto |
| B3 | `q` con espacios exteriores | Se buscan ignorando esos espacios | Cubierto |
| B4 | `q` vacío o solo espacios | Equivale al listado completo | Cubierto |
| B5 | `q` sin coincidencias | 200 y `{"data":[]}` | Cubierto |
| B6 | Varias coincidencias | 200; el subconjunto queda ordenado por `codigo` | Cubierto |
| R1 | `DELETE /api/unidades/{id}` | No elimina la fila | Cubierto |

## Usabilidad
Se observan en `/`, con el sistema visual de la mini-spec de UI. No modifican el backend.

| Id | Qué observar | Criterio | Origen |
|---|---|---|---|
| US1 | Carga inicial | El formulario no se muestra; hay título y “Nueva unidad” | UI, organización |
| US2 | Apertura del formulario | “Nueva unidad” lo abre vacío; “Editar” lo abre con los datos de esa fila | UI, organización |
| US3 | Estados del listado | Se distinguen carga, lista vacía, cero coincidencias y error, con Reintentar | UI, estados |
| US4 | Guardado | Aparece “Guardando...” y no se puede reenviar | UI, formularios |
| US5 | Cancelar y cambios | Sin cambios, Cancelar cierra; con cambios, advierte que se perderán | UI, formularios |
| US6 | Desactivar | Pide confirmación; Activar no | UI, formularios |
| US7 | Éxito | El mensaje aparece solo después de una respuesta correcta de la API | UI, formularios |
| US8 | Búsqueda y filtro | Tras guardar se conservan `q` y el filtro de estado | UI aceptación 5 |
| US9 | Teclado y foco | Nueva unidad, Buscar, filtro, Editar, Activar/Desactivar, Guardar y Cancelar se usan con teclado y foco visible | UI aceptación 3 |
| US10 | Color y contraste | El estado no depende solo del color; el contraste es legible | UI, accesibilidad |
| US11 | Controles | Alto mínimo 44 px, radio 8 px, hover en botones | UI, diseño |
| US12 | Móvil y escritorio | A 375 px no hay scroll horizontal de página; en escritorio se ven las cuatro columnas | UI aceptación 2 |
| US13 | Sistema visual | Mismos colores, tipografía system-ui, espaciado y radios en listado y formulario | UI aceptación 1 |
| US14 | Tema | Fondo claro; no se usa el modo oscuro del starter | UI, restricciones |

## Aceptación
Son los criterios de cierre de ambas specs. Se ejecutan sobre el laboratorio local, con datos ficticios.

| Id | Criterio | Cómo darlo por cumplido |
|---|---|---|
| CA1 | Crear y recargar | La unidad nueva sigue en el listado |
| CA2 | Duplicado | `adm-01` y luego ` ADM-01 `: el segundo intento responde 422 en `errors.codigo` |
| CA3 | Editar | El `id` se conserva y el total de registros no aumenta |
| CA4 | Estado | Desactivar y reactivar; el registro existe y solo cambia `activa` |
| CA5 | Búsqueda vacía | Un texto inexistente muestra cero coincidencias |
| CA6 | Errores por campo | Un 422 muestra cada mensaje junto a su campo |
| CA7 | Persistencia | Tras detener y levantar Laravel, los datos siguen en SQLite |
| CA8 | Código inmutable | Al editar e intentar cambiar el código, aparece un error asociado y el código no cambia |
| UA1 | Visual | Listado y formulario comparten colores, tipografía, espaciado y radios |
| UA2 | Responsive | 375 px sin scroll horizontal; escritorio con las cuatro columnas |
| UA3 | Teclado | Las acciones principales se alcanzan y activan con teclado, con foco visible |
| UA4 | Validación visible | El 422 conserva los valores y muestra el error junto al campo |
| UA5 | Guardado | Durante el envío no se reenvía; después se conservan `q` y el filtro |
| UA6 | Compilación y flujo | El frontend compila y se mantienen listar, crear, editar, buscar, activar, desactivar y CA8 |

## Restricciones
No modificar la API para acomodar una prueba.
No usar la base local en las pruebas automatizadas de API.
No agregar paquetes.
No ejecutar las pruebas nuevas de este plan hasta que se pida implementarlas.
