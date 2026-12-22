# Plan de pruebas: inicio

## Objetivo
Definir las pruebas unitarias, de integración, de usabilidad y de aceptación de Inicio, a partir de `../especificaciones/mini-spec-navegacion.md`. También se usan `../especificaciones/mini-spec-ui.md` y `../especificaciones/mini-spec-confirmaciones.md` cuando aplican a `/`.

## Alcance
- Unitarias: contenido de `Welcome.vue` y sección activa del menú.
- Integración: ruta `/`, layout y navegación hacia los otros módulos.
- Usabilidad: pantalla `/` en escritorio y a 375 px.
- Aceptación: texto de Inicio y N1 a N5 en lo que toca a esta pantalla.
Inicio no tiene API propia. La mini-spec pide una explicación breve y acceso a unidades y solicitudes, sin indicadores.
Las pruebas Feature de `/` siguen en `tests/Feature/test-InicioTest.php`.
No cambian las rutas ni los criterios de navegación para hacerlas pasar.

## Entorno
- `GET /` entrega Inertia `Welcome`.
- Inicio no llama a `/api/unidades` ni a `/api/solicitudes`.
- Las pruebas Feature usan SQLite aislado, en memoria.
- `phpunit.xml` fija `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacío, con `force="true"`.
- `RefreshDatabase` en las pruebas Feature.
- No usar `database/database.sqlite` en las pruebas automatizadas.
- Inicio no lee ni escribe persistencia.
- La spec prohíbe paquetes nuevos. Las unitarias de Vue y la usabilidad pueden hacerse de forma manual en el navegador.

## Orden
1. Unitarias de menú y contenido.
2. Integración de ruta y navegación.
3. Usabilidad en escritorio y a 375 px.
4. Aceptación de Inicio y N1 a N5.

## Unitarias
Comprueban una pieza aislada, sin levantar la pantalla completa ni la base local.

| Id | Pieza | Qué verificar | Origen | Cobertura actual |
|---|---|---|---|---|
| IU1 | `Welcome.vue` | Título Inicio, texto breve y enlaces “Administrar unidades” y “Consultar solicitudes” | Navegación, Inicio | Cubierto |
| IU2 | `Welcome.vue` | No muestra listados, formularios, indicadores ni acciones de alta | Navegación, Inicio | Cubierto |
| IU3 | `AppMenu` | En `/` la sección actual es Inicio, con texto Actual y `aria-current="page"` | Navegación N2 | Cubierto |
| IU4 | `AppLayout` | Muestra “Gestión de Solicitudes”, menú y el contenido de Inicio | Navegación, estructura | Cubierto |

## Integración
Comprueban la ruta, el layout y el paso a los otros módulos.

| Id | Recorrido | Qué verificar | Origen | Cobertura actual |
|---|---|---|---|---|
| II1 | `GET /` | 200 e Inertia `Welcome` | Navegación N3 | Cubierto |
| II2 | Recarga de `/` | Sigue mostrando Inicio | Navegación N3 | Cubierto |
| II3 | Administrar unidades | Lleva a `/unidades` | Navegación, Inicio | Cubierto |
| II4 | Consultar solicitudes | Lleva a `/solicitudes` | Navegación, Inicio | Cubierto |
| II5 | Menú | Inicio, Unidades y Solicitudes abren `/`, `/unidades` y `/solicitudes` | Navegación | Cubierto |
| II6 | Atrás / Adelante | Desde Inicio a otro módulo y volver conserva cada pantalla | Navegación | Cubierto |
| II7 | Cambios sin guardar | Desde un formulario sucio, ir a Inicio pide confirmación; Cancelar permanece | N5, confirmaciones | Cubierto |

### Casos Feature de la ruta

| Caso | Escenario | Resultado esperado | Cobertura actual |
|---|---|---|---|
| H1 | Abrir `/` | 200 | Cubierto |
| H2 | Componente Inertia | La respuesta usa `Welcome` | Cubierto |
| H3 | Nombre de ruta `home` | `route('home')` resuelve `/` | Cubierto |

## Usabilidad
Se observan en `/`, con el sistema visual de la mini-spec de UI. No modifican el backend.

| Id | Qué observar | Criterio | Origen |
|---|---|---|---|
| IUS1 | Carga inicial | Título Inicio, explicación breve y los dos accesos | Navegación, Inicio |
| IUS2 | Contenido | No hay indicadores, tablas ni formularios | Navegación, Inicio |
| IUS3 | Menú y layout | Comparte estructura con Unidades y Solicitudes; Inicio queda Actual | N1, N2 |
| IUS4 | Escritorio | Menú lateral visible | N4 |
| IUS5 | Móvil | A 375 px hay menú desplegable; al elegir una opción se cierra | N4 |
| IUS6 | Teclado y foco | Menú y los dos accesos se usan con teclado y foco visible | Navegación, interacción |
| IUS7 | Sistema visual | Mismos colores, tipografía, espaciado y radios que el resto | UI |
| IUS8 | Responsive | A 375 px no hay scroll horizontal de página | UI |

## Aceptación
Se ejecutan sobre el laboratorio local.

| Id | Criterio | Cómo darlo por cumplido |
|---|---|---|
| IN1 | Contenido de Inicio | `/` muestra la explicación y los accesos a unidades y solicitudes |
| IN2 | Sin funcionalidades extra | No aparecen indicadores ni el mantenedor |
| N1 | Estructura común | Inicio usa el mismo layout y estilos |
| N2 | Sección actual | El menú marca Inicio con texto y diferenciación visual |
| N3 | URL directa y recarga | `/` funciona al abrirla y al recargar |
| N4 | Menú | Escritorio y móvil permiten ir a los tres módulos |
| N5 | Cambios sin guardar | Navegar a Inicio no descarta el formulario en silencio |

## Restricciones
No agregar indicadores ni funciones que la spec deja fuera de Inicio.
No agregar paquetes.
Las pruebas automatizadas de este plan están en `tests/Feature/test-InicioTest.php` y `tests/Unit/test-inicio.test.mjs`.
