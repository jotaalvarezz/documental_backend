# Laravel 12 con Docker

Este proyecto está configurado para ejecutarse con Docker y Docker Compose.

## Requisitos

- Docker Desktop instalado y ejecutándose
- Docker Compose (incluido en Docker Desktop)

## Configuración Inicial

1. **Construir y levantar los contenedores:**
   ```bash
   docker-compose up -d --build
   ```

2. **Generar la clave de aplicación:**
   ```bash
   docker-compose exec app php artisan key:generate
   ```

3. **Ejecutar las migraciones:**
   ```bash
   docker-compose exec app php artisan migrate
   ```

## Uso

- **Iniciar los contenedores:**
  ```bash
  docker-compose up -d
  ```

- **Detener los contenedores:**
  ```bash
  docker-compose down
  ```

- **Ver los logs:**
  ```bash
  docker-compose logs -f
  ```

- **Ejecutar comandos de Artisan:**
  ```bash
  docker-compose exec app php artisan [comando]
  ```

- **Acceder a la aplicación:**
  Abre tu navegador en: http://localhost:8000

## Servicios

- **Nginx:** Puerto 8000 (http://localhost:8000)
- **PHP-FPM:** Contenedor `app`
- **MySQL:** Puerto 3306
  - Base de datos: `laravel`
  - Usuario: `laravel`
  - Contraseña: `root`
  - Usuario root: `root`
  - Contraseña root: `root`

## Estructura de Archivos Docker

- `Dockerfile` - Configuración de la imagen PHP
- `docker-compose.yml` - Configuración de los servicios
- `nginx/default.conf` - Configuración de Nginx
- `php/local.ini` - Configuración de PHP

## Notas

- Los cambios en el código se reflejan automáticamente gracias a los volúmenes montados
- La base de datos MySQL persiste en un volumen de Docker
- Para acceder a MySQL desde fuera de Docker, usa `localhost:3306`
