# Sistema Web de Gestión de Incapacidades Médicas · Corporate Solutions

Proyecto integrado: frontend en HTML5/CSS3/JavaScript Vanilla y cuatro microservicios REST en PHP 8 + Slim 4 + Eloquent ORM + Composer, cada uno con su propia base de datos MySQL.

| Carpeta | Tipo | Puerto | Base de datos |
|---|---|---|---|
| `frontend-incapacidades` | Frontend | 8080 | — |
| `ms-auth` | Microservicio de autenticación | 8001 | `db_auth` |
| `ms-empleados` | Microservicio de empleados | 8002 | `db_empleados` |
| `ms-incapacidades` | Microservicio de incapacidades | 8003 | `db_incapacidades` |
| `ms-seguimiento` | Microservicio de seguimiento | 8004 | `db_seguimiento` |

Cada carpeta es un repositorio independiente (tiene su propio `.gitignore` y `README.md` con la documentación de endpoints).

## Inicio rápido (Windows con XAMPP + Composer)
1. Encender **MySQL** en el panel de XAMPP.
2. Importar `database/instalar_todo.sql` en phpMyAdmin (crea las 4 bases de datos con sus datos).
3. Ejecutar `instalar-dependencias.bat` (hace `composer install` y crea los `.env`).
4. Ejecutar `iniciar-servicios.bat` (levanta los 5 servidores y abre el navegador).
5. Ingresar con `admin` / `admin123` o `gestionhumana` / `gh123`.

La guía PDF que acompaña este proyecto explica cada paso en detalle, desde la instalación de las herramientas.
