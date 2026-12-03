# frontend-incapacidades

Aplicación web (HTML5 + CSS3 + JavaScript Vanilla) del **Sistema Web de Gestión de Incapacidades Médicas** de Corporate Solutions. No usa frameworks (sin Angular, React, Vue ni jQuery).

## Requisitos
- Navegador moderno (Chrome, Edge o Firefox).
- Un servidor web local para servir los archivos (los módulos ES no funcionan abriendo el archivo con doble clic). Se recomienda el servidor integrado de PHP.
- Los cuatro microservicios en ejecución: ms-auth (8001), ms-empleados (8002), ms-incapacidades (8003) y ms-seguimiento (8004).

## Ejecución
```bash
cd frontend-incapacidades
php -S localhost:8080
```
Abrir `http://localhost:8080` e iniciar sesión (ej. usuario `admin`, contraseña `admin123`).

Si los microservicios usan otros puertos, editar `js/config.js`.

## Estructura
```
frontend-incapacidades/
├── index.html            Inicio de sesión
├── app.html              Panel principal (SPA)
├── assets/favicon.svg
├── css/styles.css        Estilos y temas (claro, oscuro, arcade)
└── js/
    ├── config.js         URLs de los microservicios
    ├── core/             api (fetch), sesión, enrutador, formularios dinámicos, UI
    ├── pages/            login.js y app.js (arranque de cada página)
    └── views/            inicio, empleados, incapacidades, seguimiento
```

## Detalles de diseño
Estética corporativa sobria con guiños a los videojuegos: íconos pixel-art, cursor de menú ▶ estilo RPG, barras de días tipo "HP", números con fuente pixel y un modo arcade oculto (código Konami: ↑ ↑ ↓ ↓ ← → ← → B A).
