@echo off
REM ── Inicia los 4 microservicios y el frontend, cada uno en su propia ventana ──
cd /d "%~dp0"
where php >nul 2>nul || (echo [ERROR] PHP no esta en el PATH. Revise la guia PDF, paso de instalacion de PHP. & pause & exit /b 1)
start "ms-auth :8001" cmd /k "cd ms-auth && php -S localhost:8001 -t public public/index.php"
start "ms-empleados :8002" cmd /k "cd ms-empleados && php -S localhost:8002 -t public public/index.php"
start "ms-incapacidades :8003" cmd /k "cd ms-incapacidades && php -S localhost:8003 -t public public/index.php"
start "ms-seguimiento :8004" cmd /k "cd ms-seguimiento && php -S localhost:8004 -t public public/index.php"
start "frontend :8080" cmd /k "cd frontend-incapacidades && php -S localhost:8080"
timeout /t 3 >nul
start "" http://localhost:8080
echo Servicios iniciados. Cierre las ventanas negras para detenerlos.
