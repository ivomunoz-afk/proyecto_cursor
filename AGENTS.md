# Instrucciones del proyecto
- Laboratorio local con datos ficticios
- Conservar Laravel 13, Vue e Inertia.
- La base de datos es SQLite.
- Al retomar trabajo, consultar docs/continuidad.md
- Validar reglas en Laravel
- No agregar paquetes ni modificar secretos.
- No usar migrate:fresh, reset ni borrar datos.
- Pruebas de API en SQLite aislado.

# Arquitectura
- Evolucionar el monolito modular actual: Inertia entrega las páginas y la API JSON alimenta los paneles Vue en el mismo origen.
- Conservar Laravel 13, Vue 3, Inertia, SQLite, Form Requests, resources y acciones de aplicación.
- Crecer por módulos: cada funcionalidad nueva replica rutas, requests, controlador, resource, servicio HTTP y panel.
- Preparar autenticación y autorización en Laravel: middleware de sesión en web y API, CSRF y cookies en el cliente, Policies y `authorize()` según el usuario.
- Extraer un cliente HTTP compartido y un registro único de rutas internas para menú y confirmaciones.
- Sacar consultas de listado y casos de uso de los controladores cuando crezcan filtros o permisos.
- Evitar reescribir el frontend como SPA sin Inertia, capas hexagonales estrictas o microservicios mientras el laboratorio sea un solo proceso local.
