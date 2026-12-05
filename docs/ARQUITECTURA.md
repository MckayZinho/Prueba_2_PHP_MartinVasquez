# Arquitectura de la aplicación Laravel

Esta aplicación organiza el código siguiendo el patrón **MVC** y separa las
responsabilidades en capas. La aplicación Laravel vive en la raíz del
repositorio; la versión legacy del Certamen 1 quedó archivada en `legacy/`.

## Capas

| Capa | Ubicación | Responsabilidad |
|------|-----------|-----------------|
| Rutas | `routes/web.php`, `routes/api.php` | Declarar endpoints, nombres y middleware. Sin lógica de negocio. |
| Controladores web | `app/Http/Controllers/Web` | Recibir la petición, delegar, elegir la vista o redirección. |
| Controladores API | `app/Http/Controllers/Api` | Recibir la petición, delegar y devolver JSON. |
| Validación | `app/Http/Requests` | Reglas de entrada y mensajes. Los `ApiFormRequest` conservan el contrato JSON con clave `error`. |
| Servicios | `app/Services` | Reglas de negocio reutilizables (autenticación, compras, solicitudes, participantes, comprobantes, JWT, captcha). |
| Modelos | `app/Models` | Acceso a datos con Eloquent y relaciones. |
| Vistas | `resources/views` | Presentación Blade. Sin consultas ni reglas de negocio. |
| Persistencia | `database/migrations`, `database/seeders` | Esquema y carga inicial desde `datos/`. |
| Pruebas | `tests/Feature`, `tests/Concerns` | Pruebas de integración de web, API y reglas de negocio. |

## Flujo de una petición

```
Ruta -> FormRequest -> Controlador -> Servicio -> Modelo -> Vista / JSON
```

- El controlador no ejecuta transacciones ni reglas complejas: delega en un
  servicio.
- Las reglas de negocio que deben informarse al usuario lanzan
  `App\Exceptions\ReglaNegocioException`.
- Los controladores traducen esa excepción a un mensaje flash (web) o a un
  código HTTP (API).

## Autenticación

- **Web:** sesión nativa de Laravel con `Auth`, guard `web`, CSRF y middleware
  `auth` + `role:admin|comprador`. No se usa `session_start()` ni `$_SESSION`.
- **API REST:** token JWT firmado con HS256 (`App\Services\JwtService`). El
  middleware `jwt.auth` valida el encabezado `Authorization: Bearer <token>`.
- El administrador fijo (`admin` / `1234`) se conserva por compatibilidad con
  el Certamen 1.

## Comprobantes

Los comprobantes se guardan en el disco privado `comprobantes`
(`storage/app/comprobantes`). Se sirven mediante `Web\ComprobanteController`,
que valida que el solicitante sea administrador o dueño de la solicitud.

## Comandos útiles

```bash
php artisan migrate:fresh --seed   # recrear y cargar datos de ejemplo
php artisan route:list             # ver rutas web y API
php artisan test                   # ejecutar pruebas
composer test                      # limpiar caché y probar
```

## Endpoints de la API

| Método | Ruta | Auth |
|--------|------|------|
| POST | `/api/login` | Pública |
| GET | `/api/logout` | JWT |
| GET | `/api/participantes` | JWT |
| POST | `/api/registrar_participante` | JWT |
| POST | `/api/actualizar_participante` | JWT |
| GET | `/api/eliminar_participante?id=...` | JWT |
| GET | `/api/premios` | JWT |
