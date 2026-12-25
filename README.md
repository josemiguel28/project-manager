# Parker's Job Store

Aplicación interna de un solo usuario para gestionar órdenes de trabajo (`WorkOrders`) y control semanal de pagos y asignaciones de trabajadores (`Payroll`).

## Stack

- **PHP 8.3+** / **Laravel 13**
- **Livewire 4** + **Flux UI 2**
- **Tailwind CSS 4** (Vite 8, fuente `Inter` empaquetada localmente)
- **SQLite** en local / **MySQL o MariaDB** en hosting compartido
- **Pest 4** (tests) + **Laravel Pint** (estilo)

## Estructura modular

```text
app/Modules/
  WorkOrders/
    WorkOrdersServiceProvider.php
    routes.php
    Enums/WorkOrderStatus.php
    Models/WorkOrder.php
    Services/WorkOrderService.php
    Livewire/ (Manager, Table, Stats, Form + Forms/WorkOrderFormData)
    Resources/views/ (namespace: work-orders::)
  Payroll/
    PayrollServiceProvider.php
    routes.php
    Enums/ (PaymentStatus, ExpenseCategory)
    Models/ (Worker, WorkWeek, WorkerWeekEntry, WorkerDayAssignment)
    Services/PayrollService.php
    Livewire/Workers/ & Livewire/Weeks/
    Resources/views/ (namespace: payroll::)
```

Para agregar un módulo nuevo: crea `app/Modules/<Nombre>/` con su `<Nombre>ServiceProvider.php`, regístralo en `bootstrap/providers.php` y añade el enlace en `resources/views/layouts/app/sidebar.blade.php`.

## Instalación local (Windows / macOS)

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Crea el archivo database/database.sqlite si no existe
php artisan migrate
php artisan app:create-admin
npm run build
```

Opcional (solo datos de ejemplo en entorno local):

```bash
php artisan db:seed
```

## Desarrollo

```bash
composer run dev
```

Abre [http://localhost:8000](http://localhost:8000) e inicia sesión con el usuario creado por `php artisan app:create-admin`. El registro público está desactivado.

## Pruebas y estilo

```bash
php artisan test
composer lint:check
npm run build
```

## Despliegue en hosting compartido

Consulta la guía paso a paso en [DEPLOYMENT.md](DEPLOYMENT.md) y la plantilla [.env.hosting.example](.env.hosting.example).
