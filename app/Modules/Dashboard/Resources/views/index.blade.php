@php
    $data = $this->data;
    $wo = $data['work_orders'];
    $projects = $data['projects'];
    $payroll = $data['payroll'];
    $payablesPreview = $data['payables_preview'];
    $activeJobs = $data['active_jobs'];
    $activeProjects = $data['active_projects'];
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Encabezado --}}
    <x-ui.page-header
        title="Resumen general"
        :subtitle="now()->translatedFormat('l, d \d\e F \d\e Y')"
    >
        <x-slot:actions>
            <a
                href="{{ route('parkers.store') }}"
                wire:navigate
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 shadow-[0_1px_2px_0_rgba(15,23,42,0.03)] transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
            >
                Parker's Job Store
            </a>
            <a
                href="{{ route('projects.index') }}"
                wire:navigate
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white shadow-[0_1px_2px_0_rgba(15,23,42,0.08)] transition-colors hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
            >
                Ver proyectos
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- KPIs principales (equilibrados, serenos, sin exagerar tamaño) --}}
    <section aria-label="Indicadores clave" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.kpi-card
            label="Por pagar (Nómina)"
            :value="'$'.number_format($payroll['total_owed'], 2)"
            :hint="$payroll['workers_owed'].' '.($payroll['workers_owed'] === 1 ? 'trabajador con saldo' : 'trabajadores con saldo')"
            :tone="$payroll['total_owed'] > 0 ? 'rose' : 'emerald'"
            :href="route('payroll.pending')"
        />

        <x-ui.kpi-card
            label="Por cobrar (Proyectos)"
            :value="'$'.number_format($projects['pending_to_collect'], 2)"
            :hint="'Cobrado: $'.number_format($projects['total_collected'], 2)"
            tone="emerald"
            :href="route('projects.index')"
        />

        <x-ui.kpi-card
            label="Proyectos activos"
            :value="$projects['active_count']"
            :hint="$projects['completed_count'].' '.($projects['completed_count'] === 1 ? 'finalizado' : 'finalizados')"
            tone="amber"
            :href="route('projects.index')"
        />

        <x-ui.kpi-card
            label="Parker's Job Store"
            :value="$wo['pending_count'].' activos'"
            :hint="'Cobrado este mes: $'.number_format($wo['total_billed_month'], 2)"
            tone="sky"
            :href="route('parkers.store')"
        />
    </section>

    {{-- Paneles principales lado a lado --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- Por pagar a trabajadores --}}
        <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Por pagar a trabajadores</h2>
                    @if ($payroll['pending_receipts'] > 0)
                        <p class="mt-0.5 text-xs text-amber-700">{{ $payroll['pending_receipts'] }} recibo{{ $payroll['pending_receipts'] !== 1 ? 's' : '' }} pendiente{{ $payroll['pending_receipts'] !== 1 ? 's' : '' }} de entrega</p>
                    @else
                        <p class="mt-0.5 text-xs text-slate-400">Saldos acumulados pendientes de pago</p>
                    @endif
                </div>
                <a href="{{ route('payroll.pending') }}" wire:navigate class="text-xs font-medium text-slate-500 transition-colors hover:text-slate-900">
                    Ver todo →
                </a>
            </div>

            @if (empty($payablesPreview))
                <x-ui.empty-state
                    title="Todo al día"
                    description="No hay saldos pendientes ni recibos por comprobar."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/>
                        </svg>
                    </x-slot:icon>
                </x-ui.empty-state>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($payablesPreview as $row)
                        @php
                            $worker = $row['worker'];
                            $balance = $row['balance'];
                        @endphp
                        <li>
                            <a
                                href="{{ route('payroll.workers.show', $worker) }}"
                                wire:navigate
                                class="flex items-center justify-between gap-4 px-5 py-3.5 transition-colors hover:bg-slate-50/70 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-slate-900"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $worker->name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        @if ($row['pending_receipts'] > 0)
                                            <span class="text-amber-700">{{ $row['pending_receipts'] }} recibo(s) pendiente(s)</span>
                                        @else
                                            Pagado: ${{ number_format($row['total_paid'], 2) }}
                                        @endif
                                    </p>
                                </div>
                                <span class="shrink-0 text-sm font-semibold tabular-nums {{ $balance > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                                    {{ $balance > 0 ? '$'.number_format($balance, 2) : 'Al día' }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Parker's Job Store activos --}}
        <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Parker's Job Store</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Órdenes pendientes o en progreso</p>
                </div>
                <a href="{{ route('parkers.store') }}" wire:navigate class="text-xs font-medium text-slate-500 transition-colors hover:text-slate-900">
                    Ver todas →
                </a>
            </div>

            @if ($activeJobs->isEmpty())
                <x-ui.empty-state
                    title="Sin órdenes activas"
                    description="No hay trabajos pendientes ni en progreso en este momento."
                />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($activeJobs as $job)
                        <li>
                            <a
                                href="{{ route('parkers.store') }}"
                                wire:navigate
                                class="flex items-center justify-between gap-4 px-5 py-3.5 transition-colors hover:bg-slate-50/70 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-slate-900"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-[11px] font-medium text-slate-500">#{{ $job->store_number }}</span>
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $job->site }}</p>
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $job->service_description }}</p>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $job->status->badgeClasses() }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $job->status->dotClasses() }}" aria-hidden="true"></span>
                                    {{ $job->status->label() }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

    </div>

    {{-- Proyectos en curso --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Proyectos en curso</h2>
                <p class="mt-0.5 text-xs text-slate-400">Avance de cobro respecto al contrato total</p>
            </div>
            <a href="{{ route('projects.index') }}" wire:navigate class="text-xs font-medium text-slate-500 transition-colors hover:text-slate-900">
                Ver todos →
            </a>
        </div>

        @if ($activeProjects->isEmpty())
            <x-ui.empty-state
                title="Sin proyectos activos"
                description="Cuando inicies un proyecto aparecerá aquí su progreso."
            />
        @else
            <div class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
                @foreach ($activeProjects as $project)
                    @php
                        $totalContract = (float) ($project->contract_amount ?? 0) + (float) ($project->approved_extras_sum_amount ?? 0);
                        $paid = (float) ($project->payments_sum_amount ?? 0);
                        $pct = $totalContract > 0 ? min(100, round(($paid / $totalContract) * 100, 1)) : 0;
                    @endphp
                    <a
                        href="{{ route('projects.show', $project) }}"
                        wire:navigate
                        class="block p-5 transition-colors hover:bg-slate-50/70 sm:border-e sm:border-b sm:border-slate-100 lg:border-b-0 lg:last:border-e-0 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-slate-900"
                    >
                        <p class="truncate text-sm font-medium text-slate-900">{{ $project->name }}</p>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $project->client?->name ?? $project->client_name }}</p>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-[11px] tabular-nums">
                                <span class="text-slate-500">Cobrado</span>
                                <span class="font-medium text-slate-700">{{ $totalContract > 0 ? number_format($pct, 1).'%' : '–' }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $pct }}%"></div>
                            </div>
                            <p class="mt-2 text-xs text-slate-400 tabular-nums">
                                ${{ number_format($paid, 2) }} / ${{ number_format($totalContract, 2) }}
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

</div>
