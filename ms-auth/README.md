# ms-auth

Microservicio de **autenticación** del Sistema Web de Gestión de Incapacidades Médicas. Construido con PHP 8, Slim Framework 4, Eloquent ORM y Composer. Base de datos propia: `db_auth`. Puerto por defecto: **8001**.

## Requisitos
- PHP 8.1 o superior con las extensiones `pdo_mysql`, `mbstring` y `openssl`.
- Composer 2.
- MySQL / MariaDB (por ejemplo, el incluido en XAMPP).

## Instalación y ejecución
```bash
cd ms-auth
composer install                 # descarga Slim, Eloquent y Dotenv en vendor/
copy .env.example .env           # en Linux/Mac: cp .env.example .env
# importar database/db_auth.sql en MySQL (phpMyAdmin o consola)
composer start                   # equivale a: php -S localhost:8001 -t public public/index.php
```
Verificación: abrir `http://localhost:8001/` debe responder `{"success":true,...}`.

## Formato de respuesta
```json
{ "success": true,  "message": "Texto descriptivo", "data": { } }
{ "success": false, "message": "Texto del error", "errors": { "campo": "detalle" } }
```
Códigos HTTP usados: 200 OK, 201 Creado, 401 Sin sesión, 403 Usuario inactivo, 404 No existe, 405 Método no permitido, 409 Duplicado, 422 Datos inválidos, 500 Error interno.

## Autenticación
Las rutas protegidas exigen la cabecera `Authorization: Bearer <token>`. El token se obtiene en `POST /auth/login` (ms-auth) y se valida contra la tabla `usuarios` (existencia del token, `sesion_activa = 1` y usuario `activo`).

## Endpoints

| Método | Ruta | Protegida | Descripción |
|---|---|---|---|
| GET | `/` | No | Estado del servicio |
| POST | `/auth/login` | No | Inicio de sesión con usuario o correo |
| POST | `/auth/logout` | Sí | Cierre de sesión (invalida el token) |
| GET | `/auth/validar` | Sí | Verifica que la sesión siga activa |

### POST /auth/login
Cuerpo:
```json
{ "usuario": "admin", "contrasena": "admin123" }
```
`usuario` acepta el nombre de usuario o el correo (`admin@empresa.com`).

Respuesta 200:
```json
{
  "success": true,
  "message": "Bienvenido, Administrador General",
  "data": {
    "token": "9f2c...(64 caracteres)",
    "usuario": { "id": 1, "nombre": "Administrador General", "correo": "admin@empresa.com", "usuario": "admin", "rol": "administrador", "estado": "activo" }
  }
}
```
Errores: 422 (campos vacíos), 401 (credenciales incorrectas), 403 (usuario inactivo).

### POST /auth/logout
Cabecera `Authorization: Bearer <token>`. Respuesta 200: `{"success":true,"message":"Sesión cerrada correctamente"}`. El token queda en `NULL` y `sesion_activa = 0`.

### GET /auth/validar
Cabecera `Authorization: Bearer <token>`. Respuesta 200 con `data.usuario`. Si el token no es válido: 401.

## Usuarios de prueba
| Usuario | Correo | Contraseña | Rol |
|---|---|---|---|
| admin | admin@empresa.com | admin123 | administrador |
| gestionhumana | gh@empresa.com | gh123 | gestion_humana |

> Las contraseñas iniciales están en texto plano en el script SQL entregado. En el primer inicio de sesión exitoso ms-auth las reemplaza por un hash bcrypt (`password_hash`).
