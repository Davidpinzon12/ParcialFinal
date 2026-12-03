# ms-empleados

Microservicio de **gestión de empleados**. PHP 8 + Slim 4 + Eloquent + Composer. Base de datos propia: `db_empleados` (más una conexión de solo lectura a `db_auth` para validar el token). Puerto por defecto: **8002**.

## Requisitos
- PHP 8.1 o superior con las extensiones `pdo_mysql`, `mbstring` y `openssl`.
- Composer 2.
- MySQL / MariaDB (por ejemplo, el incluido en XAMPP).

## Instalación y ejecución
```bash
cd ms-empleados
composer install                 # descarga Slim, Eloquent y Dotenv en vendor/
copy .env.example .env           # en Linux/Mac: cp .env.example .env
# importar database/db_empleados.sql en MySQL (phpMyAdmin o consola)
composer start                   # equivale a: php -S localhost:8002 -t public public/index.php
```
Verificación: abrir `http://localhost:8002/` debe responder `{"success":true,...}`.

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
| GET | `/empleados` | Listar empleados. Filtros: `documento`, `area`, `estado`, `buscar` |
| GET | `/empleados/areas` | Áreas registradas (para filtros) |
| GET | `/empleados/{id}` | Consultar un empleado |
| POST | `/empleados` | Crear empleado |
| PUT | `/empleados/{id}` | Editar información personal, cargo, área y estado |
| PATCH | `/empleados/{id}/estado` | Cambiar estado a `activo` / `inactivo` |

### Ejemplos de búsqueda
- `GET /empleados?documento=1000123`
- `GET /empleados?area=Tecnologia`
- `GET /empleados?estado=activo`

### POST /empleados
```json
{
  "nombres": "Andrea", "apellidos": "Gómez", "documento": "1012345678",
  "correo": "andrea@empresa.com", "telefono": "3104567890",
  "cargo": "Coordinadora", "area": "Finanzas", "fecha_ingreso": "2025-03-01"
}
```
Respuesta 201 con el empleado creado (incluye `nombre_completo`).

### PATCH /empleados/{id}/estado
```json
{ "estado": "inactivo" }
```

### Validaciones
- Campos obligatorios: nombres, apellidos, documento, correo, teléfono, cargo, área, fecha de ingreso (422).
- Documento y correo únicos (409).
- Formato de correo, documento (5 a 20 caracteres alfanuméricos) y teléfono (7 a 20).
- Fecha de ingreso válida (AAAA-MM-DD), no futura y no anterior a 1950.
