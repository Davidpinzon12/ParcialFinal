@echo off
REM ── Ejecuta "composer install" en cada microservicio y crea su archivo .env ──
cd /d "%~dp0"
where composer >nul 2>nul || (echo [ERROR] Composer no esta instalado o no esta en el PATH. & pause & exit /b 1)
for %%M in (ms-auth ms-empleados ms-incapacidades ms-seguimiento) do (
  echo.
  echo ===== %%M =====
  pushd %%M
  if not exist .env copy .env.example .env >nul
  call composer install --no-interaction
  popd
)
echo.
echo Dependencias instaladas. Ahora importe database\instalar_todo.sql y ejecute iniciar-servicios.bat
pause
