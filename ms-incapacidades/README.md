# ms-incapacidades

Microservicio de **gestión de incapacidades médicas**. PHP 8 + Slim 4 + Eloquent + Composer. Base de datos propia: `db_incapacidades`, más conexiones de solo lectura a `db_auth` (validar token) y `db_empleados` (validar existencia del empleado). Puerto por defecto: **8003**.

## Requisitos
- PHP 8.1 o superior con las extensiones `pdo_mysql`, `mbstring` y `openssl`.
- Composer 2.
- MySQL / MariaDB (por ejemplo, el incluido en XAMPP).

## Instalación y ejecución
```bash
cd ms-incapacidades
composer install                 # descarga Slim, Eloquent y Dotenv en vendor/
copy .env.example .env           # en Linux/Mac: cp .env.example .env
# importar database/db_incapacidades.sql en MySQL (phpMyAdmin o consola)
composer start                   # equivale a: php -S localhost:8003 -t public public/index.php
```
Verificación: abrir `http://localhost:8003/` debe responder `{"success":true,...}`.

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
| GET | `/incapacidades` | Listar. Filtros: `empleado_id`, `empleado` (nombre o documento), `fecha`, `fecha_desde`, `fecha_hasta`, `estado`, `tipo` |
| GET | `/incapacidades/catalogos` | Tipos y estados disponibles |
| GET | `/incapacidades/{id}` | Consultar una incapacidad |
| POST | `/incapacidades` | Registrar incapacidad (calcula los días) |
| PUT | `/incapacidades/{id}` | Editar fechas, observaciones y estado |
| PATCH | `/incapacidades/{id}/finalizar` | Marcar como finalizada |

### POST /incapacidades
```json
{
  "empleado_id": 1, "fecha_inicio": "2026-11-20", "fecha_fin": "2026-11-24",
  "tipo": "enfermedad_general", "diagnostico_general": "Gripe",
  "entidad_medica": "Clínica Central", "observaciones": "Reposo"
}
```
Respuesta 201 con `dias_incapacidad: 5` y `estado: "registrada"`.

### PUT /incapacidades/{id}
```json
{ "fecha_inicio": "2026-11-20", "fecha_fin": "2026-11-26", "observaciones": "Prórroga", "estado": "aprobada" }
```

### Estados y tipos
- Estados: `registrada`, `en_revision`, `aprobada`, `rechazada`, `finalizada`.
- Tipos: `enfermedad_general`, `accidente_laboral`, `licencia_medica`, `incapacidad_temporal`.

### Validaciones y reglas
- Fechas válidas (AAAA-MM-DD); la fecha fin no puede ser menor a la fecha inicio (422).
- El empleado debe existir (404) y estar activo (422).
- No se permiten incapacidades del mismo empleado con rangos de fechas cruzados (409). Las rechazadas no cuentan.
- Días calculados automáticamente: `fecha_fin - fecha_inicio + 1`.
- Una incapacidad finalizada no admite cambios; solo una aprobada puede finalizarse.
