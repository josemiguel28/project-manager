# Guía de Despliegue en Hosting Compartido

Esta guía explica cómo subir **Parker's Job Store** (Laravel 13 + Livewire 4 + Flux 2) a un hosting compartido típico (**cPanel / DirectAdmin / Plesk** con Apache, PHP 8.3+ y MySQL/MariaDB), **sin necesitar Node.js ni Docker en el servidor**.

## 1. Requisitos del hosting

- **PHP 8.3 o superior** (recomendado PHP 8.4).
- Extensiones PHP habilitadas: `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `fileinfo`, `bcmath`, `intl`, `tokenizer`, `json`.
- Base de datos **MySQL 8+** o **MariaDB 10.6+**.
- Apache con `mod_rewrite` habilitado (`public/.htaccess` ya viene incluido).
- HTTPS activo (certificado SSL / Let's Encrypt) para `SESSION_SECURE_COOKIE=true`.

## 2. Preparar el paquete en local (Windows)

Ejecuta en tu carpeta del proyecto:

```powershell
# 1. Instalar dependencias PHP solo de producción (sin dev/tests)
composer install --no-dev --optimize-autoloader

# 2. Compilar assets frontend (incluye la fuente Inter y CSS)
npm ci
npm run build
```

> Después de `npm run build`, la carpeta `public/build/` ya contiene todo el CSS, JS y fuentes. **No necesitas subir `node_modules/` ni `package*.json` al hosting.**

Archivos/carpetas a **excluir** del ZIP que subes al servidor:
- `.git/`
- `node_modules/`
- `tests/`
- `database/database.sqlite`
- `.env` (usarás el `.env` de producción en el hosting)
- `public/hot` (si existiera de `npm run dev`)
- `parkers.docx`

## 3. Estructura segura en el servidor

> **Importante:** Nunca dejes el archivo `.env`, `storage/` ni `app/` accesibles dentro de `public_html`.

Opción recomendada (cPanel):

```text
/home/usuario/
├── project-manager/         # Todo el código excepto el contenido de public/
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── lang/
│   ├── resources/
│   ├── routes/
│   ├── storage/             # Permisos 775 (escribible por PHP)
│   ├── vendor/
│   ├── artisan
│   └── .env
└── public_html/             # SOLO el contenido de public/
    ├── build/
    ├── .htaccess
    ├── favicon.ico
    └── index.php
```

Si separaste `public_html/`, edita `public_html/index.php` para que las 3 rutas apunten a `../project-manager/`:
- `../project-manager/storage/framework/maintenance.php`
- `../project-manager/vendor/autoload.php`
- `../project-manager/bootstrap/app.php`

Asegúrate de dar permisos de escritura a `storage/` y `bootstrap/cache/`.

## 4. Configurar `.env` en producción

Copia `.env.hosting.example` como `.env` dentro de `/home/usuario/project-manager/.env` y completa:
- `APP_URL` con tu dominio `https://...`
- `APP_TIMEZONE` con tu zona horaria real (ej. `America/New_York` o `America/Mexico_City`)
- Credenciales `DB_*` de MySQL/MariaDB creadas en tu panel
- Genera `APP_KEY` (si tienes SSH: `php artisan key:generate`; si no, genéralo en tu PC con `php artisan key:generate --show` y pégalo en `APP_KEY=`)

## 5. Base de datos y usuario único

### Con SSH (recomendado)

```bash
cd ~/project-manager
php artisan migrate --force
php artisan app:create-admin
php artisan optimize
```

### Sin SSH (solo cPanel + phpMyAdmin)

1. Crea una BD MySQL vacía en local o importa la estructura ejecutando las migraciones contra un SQL exportado desde una BD MySQL local de prueba (`mysqldump`).
2. Importa el archivo `.sql` en **phpMyAdmin** del hosting (incluyendo la tabla `users` con tu usuario creado en local mediante `php artisan app:create-admin`).
3. Cuando subas actualizaciones de código o vistas, limpia caché si aplica eliminando los archivos en `bootstrap/cache/*.php` (excepto `.gitignore`) y `storage/framework/views/*.php`.

## 6. Actualizaciones y respaldos

- Antes de actualizar, **exporta la BD MySQL** desde phpMyAdmin (o `mysqldump`).
- Sube los archivos nuevos (manteniendo tu `.env` y `storage/` intactos).
- Si hay nuevas migraciones: `php artisan migrate --force && php artisan optimize`.
- Para volver a desarrollo local en Windows, recuerda correr `composer install` para recuperar las herramientas dev (`pest`, `pint`).
