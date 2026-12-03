# ms-seguimiento

Microservicio de **seguimiento y trazabilidad** de incapacidades. PHP 8 + Slim 4 + Eloquent + Composer. Base de datos propia: `db_seguimiento`, más conexiones a `db_auth` (token y usuario responsable) y `db_incapacidades` (existencia y actualización de estado). Puerto por defecto: **8004**.

## Requisitos
- PHP 8.1 o superior con las extensiones `pdo_mysql`, `mbstring` y `openssl`.
- Composer 2.
- MySQL / MariaDB (por ejemplo, el incluido en XAMPP).

## Instalación y ejecución
```bash
cd ms-seguimiento
composer install                 # descarga Slim, Eloquent y Dotenv en vendor/
copy .env.example .env           # en Linux/Mac: cp .env.example .env
# importar database/db_seguimiento.sql en MySQL (phpMyAdmin o consola)
composer start                   # equivale a: php -S localhost:8004 -t public public/index.php
```
Verificación: abrir `http://localhost:8004/` debe responder `{"success":true,...}`.

## Formato de respuesta
```json
{ "success": true,  "message": "Texto descriptivo", "data": { } }
{ "success": false, "message": "Texto del error", "errors": { "campo": "detalle" } }
```
Códigos HTTP usados: 200 OK, 201 Creado, 401 Sin sesión, 403 Usuario inactivo, 404 No existe, 405 Método no permitido, 409 Duplicado, 422 Datos inválidos, 500 Error interno.

## Autenticación
Las rutas protegidas exigen la cabecera `Authorization: Bearer <token>`. El token se obtiene en `POST /auth/login` (ms-auth) y se valida contra la tabla `usuarios` (existencia del token, `sesion_activa = 1` y usuario `activo`).

## Endpoints (todos protegidos salvo `/`)

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/` | Estado del servicio |
| GET | `/seguimientos` | Listar. Filtros: `incapacidad_id`, `estado`, `usuario` |
| GET | `/seguimientos/incapacidad/{id}` | Historial completo de una incapacidad |
| POST | `/seguimientos` | Registrar seguimiento (actualiza el estado de la incapacidad si cambia) |
| PATCH | `/seguimientos/incapacidad/{id}/estado` | Actualizar estado (registra el seguimiento automáticamente) |

### POST /seguimientos
```json
{ "incapacidad_id": 2, "fecha": "2026-11-26", "comentario": "Soportes validados", "estado": "aprobada" }
```
`usuario_responsable` se toma del usuario en sesión (también puede enviarse y se valida). Respuesta 201:
```json
{
  "success": true,
  "message": "Seguimiento registrado. Estado: En revisión → Aprobada",
  "data": { "seguimiento": { }, "estado_anterior": "en_revision", "estado_actual": "aprobada", "estado_actualizado": true }
}
```

### GET /seguimientos/incapacidad/{id}
Devuelve `incapacidad`, `historial` (cada registro con `estado_anterior` y `cambio_estado`) y `resumen` (`total_registros`, `cambios_estado`, `estado_actual`, `ultimo_registro`).

### PATCH /seguimientos/incapacidad/{id}/estado
```json
{ "estado": "rechazada", "comentario": "Soporte ilegible" }
```

### Validaciones
- No se permiten seguimientos vacíos: comentario obligatorio (mínimo 5 caracteres), fecha válida y no futura, estado válido (422).
- La incapacidad asociada debe existir (404).
- El usuario responsable debe existir y estar activo (422).
- Una incapacidad finalizada no puede cambiar de estado; solo una aprobada puede pasar a finalizada.
