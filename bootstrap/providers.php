<?php

use App\Modules\Clients\ClientsServiceProvider;
use App\Modules\Dashboard\DashboardServiceProvider;
use App\Modules\Payroll\PayrollServiceProvider;
use App\Modules\Projects\ProjectsServiceProvider;
use App\Modules\WorkOrders\WorkOrdersServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    DashboardServiceProvider::class,
    WorkOrdersServiceProvider::class,
    PayrollServiceProvider::class,
    ProjectsServiceProvider::class,
    ClientsServiceProvider::class,
];
