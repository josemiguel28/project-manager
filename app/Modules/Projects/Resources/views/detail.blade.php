@php
    $project = $this->project;
    $summary = $this->summary;
    $isClosed = $project->isClosed();
    $statusCases = \App\Modules\Projects\Enums\ProjectStatus::cases();
    $categoryCases = \App\Modules\Projects\Enums\ProjectExpenseCategory::cases();
    $methodCases = \App\Modules\Projects\Enums\ProjectPaymentMethod::cases();
    $noteTypeCases = \App\Modules\Projects\Enums\ProjectNoteType::cases();
    $paidBarPct = $summary['paid_percent'] !== null ? min(100, $summary['paid_percent']) : 0;
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-3.5">
        <a
            href="{{ route('projects.index') }}"
            wire:navigate
            aria-label="Volver a proyectos"
            class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 shadow-[0_1px_2px_0_rgba(15,23,42,0.02)] transition-colors hover:border-slate-300 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-slate-900"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ $project->name }}</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $project->status->badgeClasses() }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}" aria-hidden="true"></span>
                    {{ $project->status->label() }}
                </span>
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                @if ($project->client)
                    <a href="{{ route('clients.show', $project->client) }}" wire:navigate class="font-medium text-slate-700 hover:text-amber-700 hover:underline">
                        {{ $project->client->name }}
                    </a>
                @else
                    <span class="font-medium text-slate-700">{{ $project->client_name }}</span>
                @endif
                @if ($project->location)
                    <span class="text-slate-300">·</span>
                    <span>{{ $project->location }}</span>
                @endif
                @if ($project->started_at)
                    <span class="text-slate-300">·</span>
                    <span class="tabular-nums text-slate-400">
                        Inicio {{ $project->started_at->format('d/m/Y') }}
                        @if ($project->estimated_end_at)
                            · Fin est. {{ $project->estimated_end_at->format('d/m/Y') }}
                        @endif
                        @if ($project->completed_at)
                            · Cerrado {{ $project->completed_at->format('d/m/Y') }}
                        @endif
                    </span>
                @endif
            </div>
            @if ($project->description)
                <p class="mt-2 max-w-3xl text-sm text-slate-600">{{ $project->description }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isClosed)
                <button
                    type="button"
                    wire:click="reopenProject"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800"
                >
                    Reabrir proyecto
                </button>
            @else
                <flux:dropdown position="bottom" align="end">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50"
                    >
                        Cambiar estado
                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <flux:menu>
                        @foreach ($statusCases as $opt)
                            @if ($opt !== $project->status)
                                <flux:menu.item wire:click="changeStatus('{{ $opt->value }}')">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $opt->dotClasses() }}" aria-hidden="true"></span>
                                        {{ $opt->label() }}
                                    </span>
                                </flux:menu.item>
                            @endif
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                <button
                    type="button"
                    wire:click="openEditProject"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50"
                >
                    Editar
                </button>
            @endif

            <button
                type="button"
                wire:click="deleteProject"
                wire:confirm="¿Archivar este proyecto?"
                aria-label="Archivar proyecto"
                class="rounded-lg border border-slate-200 bg-white p-2 text-slate-400 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Banner solo lectura si está cerrado --}}
    @if ($isClosed)
        <div class="rounded-xl border border-slate-200 bg-slate-100/80 px-4 py-3 text-xs text-slate-600">
            Este proyecto está marcado como <strong class="text-slate-800">{{ $project->status->label() }}</strong> (solo lectura). Usa <strong class="text-slate-800">Reabrir proyecto</strong> si necesitas editarlo o agregar registros.
        </div>
    @endif

    {{-- KPIs financieros --}}
    <section aria-label="Resumen financiero del proyecto" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200/80 bg-white px-5 py-4 shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div class="flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-slate-500" aria-hidden="true"></span>
                <p class="text-xs font-medium text-slate-500">Contrato total</p>
            </div>
            <p class="mt-2.5 text-xl font-semibold tracking-tight tabular-nums text-slate-900 sm:text-2xl">${{ number_format($summary['total_contract'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400 tabular-nums">
                Base ${{ number_format($summary['base_contract'], 2) }}@if ($summary['approved_extras'] > 0) + Extras ${{ number_format($summary['approved_extras'], 2) }}@endif
            </p>
            @if ($summary['pending_extras'] > 0)
                <p class="mt-0.5 text-[11px] font-medium text-amber-700 tabular-nums">${{ number_format($summary['pending_extras'], 2) }} en extras pendientes</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white px-5 py-4 shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    <p class="text-xs font-medium text-slate-500">Cobrado</p>
                </div>
                @if ($summary['paid_percent'] !== null)
                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium tabular-nums text-emerald-700">{{ number_format($summary['paid_percent'], 1) }}%</span>
                @endif
            </div>
            <p class="mt-2.5 text-xl font-semibold tracking-tight tabular-nums text-emerald-700 sm:text-2xl">${{ number_format($summary['total_paid'], 2) }}</p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $paidBarPct }}%"></div>
            </div>
            <p class="mt-1.5 text-xs text-slate-400 tabular-nums">
                {{ $summary['total_contract'] > 0 ? 'Por cobrar: $'.number_format($summary['pending_to_collect'], 2) : 'Define el contrato para calcular %' }}
            </p>
        </div>

        <x-ui.kpi-card
            label="Gastado"
            :value="'$'.number_format($summary['total_expenses'], 2)"
            :hint="$summary['estimated_budget'] !== null ? 'Presupuesto: $'.number_format($summary['estimated_budget'], 2).($summary['budget_used_percent'] !== null ? ' ('.number_format($summary['budget_used_percent'], 1).'%)' : '') : 'Sin presupuesto estimado'"
            tone="rose"
        />

        <x-ui.kpi-card
            label="Dinero en mano"
            :value="'$'.number_format($summary['cash_balance'], 2)"
            :hint="$summary['projected_profit'] !== null ? 'Cobrado − Gastado · Utilidad est.: $'.number_format($summary['projected_profit'], 2) : 'Cobrado − Gastado'"
            :tone="$summary['cash_balance'] < 0 ? 'rose' : 'amber'"
        />
    </section>

    {{-- Navegación por pestañas --}}
    <div class="overflow-x-auto border-b border-slate-200/80">
        <nav class="flex gap-1" aria-label="Secciones del proyecto">
            @foreach ([
                'expenses' => ['Gastos', $this->expenses->count()],
                'payments' => ['Pagos', $this->payments->count()],
                'extras' => ['Extras', $this->extras->count()],
                'notes' => ['Bitácora', $this->notes->count()],
            ] as $tabKey => [$tabLabel, $tabCount])
                <button
                    type="button"
                    wire:click="setTab('{{ $tabKey }}')"
                    class="inline-flex shrink-0 items-center gap-2 border-b-2 px-3.5 py-2.5 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-slate-900
                        {{ $activeTab === $tabKey
                            ? 'border-slate-900 text-slate-900'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' }}"
                >
                    {{ $tabLabel }}
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums {{ $activeTab === $tabKey ? 'bg-slate-100 text-slate-800' : 'bg-slate-100/80 text-slate-500' }}">
                        {{ $tabCount }}
                    </span>
                </button>
            @endforeach
        </nav>
    </div>

    {{-- TAB: GASTOS --}}
    @if ($activeTab === 'expenses')
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="$set('expenseCategoryFilter', 'all')"
                        class="rounded-full px-3 py-1 text-xs font-medium transition-colors {{ $expenseCategoryFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                        Todas
                    </button>
                    @foreach ($categoryCases as $cat)
                        <button type="button" wire:click="$set('expenseCategoryFilter', '{{ $cat->value }}')"
                            class="rounded-full px-3 py-1 text-xs font-medium transition-colors {{ $expenseCategoryFilter === $cat->value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            {{ $cat->value }}
                            @if (isset($summary['expenses_by_category'][$cat->value]))
                                <span class="opacity-70 tabular-nums">(${{ number_format($summary['expenses_by_category'][$cat->value], 0) }})</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @unless ($isClosed)
                    <button type="button" wire:click="openCreateExpense"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800">
                        + Registrar gasto
                    </button>
                @endunless
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
                <div tabindex="0" role="region" aria-labelledby="project-expenses-caption" class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <caption id="project-expenses-caption" class="sr-only">Gastos del proyecto</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/80">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Fecha</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Categoría</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Descripción / Nota</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Referencia</th>
                                <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Monto</th>
                                @unless ($isClosed)
                                    <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($this->expenses as $expense)
                                @php $url = $expense->referenceUrl(); @endphp
                                <tr wire:key="expense-{{ $expense->id }}" class="transition-colors hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap py-3.5 pl-5 pr-3 text-xs tabular-nums text-slate-500">{{ $expense->expense_date->format('d/m/Y') }}</td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $expense->category->badgeClasses() }}">
                                            {{ $expense->category->value }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <p class="font-medium text-slate-800">{{ $expense->description }}</p>
                                        @if ($expense->notes)
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $expense->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-xs">
                                        @if ($url)
                                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-slate-700 underline decoration-slate-300 underline-offset-2 hover:text-amber-700 hover:decoration-amber-400">
                                                Ver enlace ↗
                                            </a>
                                        @elseif ($expense->reference)
                                            <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">{{ $expense->reference }}</span>
                                        @else
                                            <span class="text-slate-300">–</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right font-medium tabular-nums text-slate-900">
                                        ${{ number_format($expense->amount, 2) }}
                                    </td>
                                    @unless ($isClosed)
                                        <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" wire:click="openEditExpense({{ $expense->id }})" aria-label="Editar gasto {{ $expense->description }}" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" wire:click="deleteExpense({{ $expense->id }})" wire:confirm="¿Eliminar este gasto?" aria-label="Eliminar gasto {{ $expense->description }}" class="rounded-md p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isClosed ? 5 : 6 }}">
                                        <x-ui.empty-state title="Sin gastos registrados" description="No hay gastos para el filtro seleccionado." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB: PAGOS --}}
    @if ($activeTab === 'payments')
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-500 tabular-nums">
                    Total cobrado: <strong class="font-semibold text-emerald-700">${{ number_format($summary['total_paid'], 2) }}</strong>
                    @if ($summary['paid_percent'] !== null)
                        ({{ number_format($summary['paid_percent'], 1) }}% del contrato total)
                    @endif
                </p>
                @unless ($isClosed)
                    <button type="button" wire:click="openCreatePayment"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800">
                        + Registrar pago
                    </button>
                @endunless
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
                <div tabindex="0" role="region" aria-labelledby="project-payments-caption" class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <caption id="project-payments-caption" class="sr-only">Pagos recibidos del proyecto</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/80">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Fecha</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Concepto</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Método</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Referencia</th>
                                <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">% Contrato</th>
                                <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Monto</th>
                                @unless ($isClosed)
                                    <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($this->payments as $payment)
                                @php
                                    $url = $payment->referenceUrl();
                                    $pct = $summary['total_contract'] > 0 ? round(((float) $payment->amount / $summary['total_contract']) * 100, 1) : null;
                                @endphp
                                <tr wire:key="payment-{{ $payment->id }}" class="transition-colors hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap py-3.5 pl-5 pr-3 text-xs tabular-nums text-slate-500">{{ $payment->payment_date->format('d/m/Y') }}</td>
                                    <td class="px-3 py-3.5">
                                        <p class="font-medium text-slate-800">{{ $payment->concept }}</p>
                                        @if ($payment->notes)
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $payment->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">{{ $payment->method->label() }}</td>
                                    <td class="px-3 py-3.5 text-xs">
                                        @if ($url)
                                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-slate-700 underline decoration-slate-300 underline-offset-2 hover:text-amber-700 hover:decoration-amber-400">
                                                Ver comprobante ↗
                                            </a>
                                        @elseif ($payment->reference)
                                            <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">{{ $payment->reference }}</span>
                                        @else
                                            <span class="text-slate-300">–</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right text-xs tabular-nums text-slate-500">
                                        {{ $pct !== null ? number_format($pct, 1).'%' : '–' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right font-medium tabular-nums text-emerald-700">
                                        ${{ number_format($payment->amount, 2) }}
                                    </td>
                                    @unless ($isClosed)
                                        <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" wire:click="openEditPayment({{ $payment->id }})" aria-label="Editar pago {{ $payment->concept }}" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" wire:click="deletePayment({{ $payment->id }})" wire:confirm="¿Eliminar este pago?" aria-label="Eliminar pago {{ $payment->concept }}" class="rounded-md p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isClosed ? 6 : 7 }}">
                                        <x-ui.empty-state title="Sin pagos registrados" description="Aún no se han registrado pagos para este proyecto." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB: EXTRAS --}}
    @if ($activeTab === 'extras')
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-500 tabular-nums">
                    Aprobados: <strong class="font-semibold text-slate-800">${{ number_format($summary['approved_extras'], 2) }}</strong>
                    @if ($summary['pending_extras'] > 0)
                        · Pendientes: <strong class="font-semibold text-amber-700">${{ number_format($summary['pending_extras'], 2) }}</strong>
                    @endif
                </p>
                @unless ($isClosed)
                    <button type="button" wire:click="openCreateExtra"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800">
                        + Agregar extra
                    </button>
                @endunless
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
                <div tabindex="0" role="region" aria-labelledby="project-extras-caption" class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <caption id="project-extras-caption" class="sr-only">Trabajos extras del proyecto</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/80">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Fecha</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Descripción / Nota</th>
                                <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Estado</th>
                                <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Monto</th>
                                @unless ($isClosed)
                                    <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($this->extras as $extra)
                                <tr wire:key="extra-{{ $extra->id }}" class="transition-colors hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap py-3.5 pl-5 pr-3 text-xs tabular-nums text-slate-500">{{ $extra->extra_date->format('d/m/Y') }}</td>
                                    <td class="px-3 py-3.5">
                                        <p class="font-medium text-slate-800">{{ $extra->description }}</p>
                                        @if ($extra->notes)
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $extra->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        @if ($isClosed)
                                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $extra->is_approved ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                                {{ $extra->is_approved ? 'Aprobado' : 'Pendiente' }}
                                            </span>
                                        @else
                                            <button type="button" wire:click="toggleExtraApproved({{ $extra->id }})"
                                                class="rounded-full px-2.5 py-0.5 text-[11px] font-medium transition-colors {{ $extra->is_approved ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                                                {{ $extra->is_approved ? 'Aprobado' : 'Pendiente' }}
                                            </button>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right font-medium tabular-nums text-slate-900">
                                        ${{ number_format($extra->amount, 2) }}
                                    </td>
                                    @unless ($isClosed)
                                        <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" wire:click="openEditExtra({{ $extra->id }})" aria-label="Editar extra {{ $extra->description }}" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" wire:click="deleteExtra({{ $extra->id }})" wire:confirm="¿Eliminar este extra?" aria-label="Eliminar extra {{ $extra->description }}" class="rounded-md p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isClosed ? 4 : 5 }}">
                                        <x-ui.empty-state title="Sin trabajos extras" description="Los extras aprobados se suman automáticamente al contrato total." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB: BITÁCORA --}}
    @if ($activeTab === 'notes')
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="$set('noteTypeFilter', 'all')"
                        class="rounded-full px-3 py-1 text-xs font-medium transition-colors {{ $noteTypeFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                        Todas
                    </button>
                    @foreach ($noteTypeCases as $typeCase)
                        <button type="button" wire:click="$set('noteTypeFilter', '{{ $typeCase->value }}')"
                            class="rounded-full px-3 py-1 text-xs font-medium transition-colors {{ $noteTypeFilter === $typeCase->value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            {{ $typeCase->label() }}
                        </button>
                    @endforeach
                </div>

                @unless ($isClosed)
                    <button type="button" wire:click="openCreateNote"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800">
                        + Nueva entrada
                    </button>
                @endunless
            </div>

            @if ($this->notes->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 bg-white">
                    <x-ui.empty-state title="Bitácora vacía" description="Registra avances, acuerdos con el cliente o incidencias." />
                </div>
            @else
                <div class="relative space-y-3 pl-6 before:absolute before:inset-y-3 before:left-2 before:w-px before:bg-slate-200">
                    @foreach ($this->notes as $note)
                        <article wire:key="note-{{ $note->id }}" class="relative rounded-xl border border-slate-200/80 bg-white p-4 shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
                            <span class="absolute -left-5 top-5 h-2 w-2 rounded-full ring-4 ring-[#f8fafc] {{ $note->type->dotClasses() }}" aria-hidden="true"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $note->type->badgeClasses() }}">
                                        {{ $note->type->label() }}
                                    </span>
                                    <span class="text-xs tabular-nums text-slate-400">{{ $note->entry_date->format('d/m/Y') }}</span>
                                </div>
                                @unless ($isClosed)
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" wire:click="openEditNote({{ $note->id }})" aria-label="Editar entrada de bitácora" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        <button type="button" wire:click="deleteNote({{ $note->id }})" wire:confirm="¿Eliminar esta entrada de la bitácora?" aria-label="Eliminar entrada de bitácora" class="rounded-md p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                @endunless
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $note->content }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- MODAL: Editar Proyecto --}}
    <flux:modal wire:model="showProjectModal" class="w-full max-w-2xl overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">Editar proyecto</h2>
                <button type="button" wire:click="$set('showProjectModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveProject">
                <div class="grid grid-cols-1 gap-3.5 px-6 py-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="ep-name" class="mb-1 block text-xs font-medium text-slate-700">Nombre <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="ep-name" type="text" wire:model="projectForm.name" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                        @error('projectForm.name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label for="ep-client" class="block text-xs font-medium text-slate-700">Cliente <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <button type="button" wire:click="openQuickClientModal" class="text-[11px] font-medium text-amber-700 hover:underline">+ Nuevo cliente</button>
                        </div>
                        <select id="ep-client" wire:model="projectForm.client_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none">
                            <option value="">Seleccionar cliente…</option>
                            @foreach ($this->clientOptions as $clientOption)
                                <option value="{{ $clientOption->id }}">
                                    {{ $clientOption->name }}{{ $clientOption->company ? ' — '.$clientOption->company : '' }}
                                </option>
                            @endforeach
                        </select>
                        @if ($project->client_id === null && $project->client_name !== '')
                            <p class="mt-1 text-[11px] text-amber-700">Actual sin vincular: <strong>{{ $project->client_name }}</strong></p>
                        @endif
                        @error('projectForm.client_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        @error('projectForm.client_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ep-location" class="mb-1 block text-xs font-medium text-slate-700">Ubicación</label>
                        <input id="ep-location" type="text" wire:model="projectForm.location" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="ep-contract" class="mb-1 block text-xs font-medium text-slate-700">Monto contrato base</label>
                        <input id="ep-contract" type="number" step="0.01" min="0" wire:model="projectForm.contract_amount" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="ep-budget" class="mb-1 block text-xs font-medium text-slate-700">Presupuesto estimado</label>
                        <input id="ep-budget" type="number" step="0.01" min="0" wire:model="projectForm.estimated_budget" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="ep-status" class="mb-1 block text-xs font-medium text-slate-700">Estado</label>
                        <select id="ep-status" wire:model="projectForm.status" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none">
                            @foreach ($statusCases as $statusCase)
                                <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="ep-start" class="mb-1 block text-xs font-medium text-slate-700">Inicio</label>
                            <input id="ep-start" type="date" wire:model="projectForm.started_at" class="w-full rounded-lg border border-slate-200 px-2.5 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        </div>
                        <div>
                            <label for="ep-end" class="mb-1 block text-xs font-medium text-slate-700">Fin est.</label>
                            <input id="ep-end" type="date" wire:model="projectForm.estimated_end_at" class="w-full rounded-lg border border-slate-200 px-2.5 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('projectForm.estimated_end_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="ep-desc" class="mb-1 block text-xs font-medium text-slate-700">Descripción</label>
                        <textarea id="ep-desc" wire:model="projectForm.description" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showProjectModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Gasto --}}
    <flux:modal wire:model="showExpenseModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ $editingExpenseId ? 'Editar gasto' : 'Registrar gasto' }}</h2>
                <button type="button" wire:click="$set('showExpenseModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveExpense">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="exp-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <input id="exp-date" type="date" wire:model="expenseForm.expense_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('expenseForm.expense_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="exp-cat" class="mb-1 block text-xs font-medium text-slate-700">Categoría</label>
                            <select id="exp-cat" wire:model="expenseForm.category" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none">
                                @foreach ($categoryCases as $cat)
                                    <option value="{{ $cat->value }}">{{ $cat->value }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="exp-desc" class="mb-1 block text-xs font-medium text-slate-700">Descripción <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="exp-desc" type="text" wire:model="expenseForm.description" required placeholder="Ej. Madera, cemento, Home Depot" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        @error('expenseForm.description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="exp-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="exp-amount" type="number" step="0.01" min="0.01" wire:model="expenseForm.amount" required placeholder="0.00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        @error('expenseForm.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="exp-ref" class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link (opcional)</label>
                        <input id="exp-ref" type="text" wire:model="expenseForm.reference" placeholder="Ej. Cheque #104 o https://drive.google.com/…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="exp-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea id="exp-notes" wire:model="expenseForm.notes" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showExpenseModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar gasto</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Pago --}}
    <flux:modal wire:model="showPaymentModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ $editingPaymentId ? 'Editar pago' : 'Registrar pago' }}</h2>
                <button type="button" wire:click="$set('showPaymentModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="savePayment">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="pay-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <input id="pay-date" type="date" wire:model="paymentForm.payment_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('paymentForm.payment_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="pay-method" class="mb-1 block text-xs font-medium text-slate-700">Método</label>
                            <select id="pay-method" wire:model="paymentForm.method" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none">
                                @foreach ($methodCases as $methodCase)
                                    <option value="{{ $methodCase->value }}">{{ $methodCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="pay-concept" class="mb-1 block text-xs font-medium text-slate-700">Concepto <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="pay-concept" type="text" wire:model="paymentForm.concept" required placeholder="Ej. Anticipo, Avance 2, Liquidación" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        @error('paymentForm.concept') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    @if ($summary['total_contract'] > 0)
                        <div class="flex items-end gap-2 rounded-lg border border-slate-100 bg-slate-50/80 p-3">
                            <div class="flex-1">
                                <label for="pay-pct-helper" class="mb-1 block text-[11px] font-medium text-slate-600">Calcular monto por % del contrato (${{ number_format($summary['total_contract'], 2) }})</label>
                                <input id="pay-pct-helper" type="number" step="0.1" min="0" max="100" wire:model="paymentPercentHelper" placeholder="Ej. 30"
                                    class="w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            </div>
                            <button type="button" wire:click="applyPaymentPercent" class="rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                Aplicar %
                            </button>
                        </div>
                    @endif
                    <div>
                        <label for="pay-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="pay-amount" type="number" step="0.01" min="0.01" wire:model="paymentForm.amount" required placeholder="0.00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        @error('paymentForm.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="pay-ref" class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link (opcional)</label>
                        <input id="pay-ref" type="text" wire:model="paymentForm.reference" placeholder="Ej. Cheque #205, folio o https://…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="pay-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea id="pay-notes" wire:model="paymentForm.notes" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showPaymentModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar pago</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Extra --}}
    <flux:modal wire:model="showExtraModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ $editingExtraId ? 'Editar extra' : 'Agregar extra' }}</h2>
                <button type="button" wire:click="$set('showExtraModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveExtra">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="ext-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <input id="ext-date" type="date" wire:model="extraForm.extra_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('extraForm.extra_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="ext-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <input id="ext-amount" type="number" step="0.01" min="0.01" wire:model="extraForm.amount" required placeholder="0.00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('extraForm.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="ext-desc" class="mb-1 block text-xs font-medium text-slate-700">Descripción <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="ext-desc" type="text" wire:model="extraForm.description" required placeholder="Ej. Cambio de puerta adicional" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        @error('extraForm.description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="ext-approved" type="checkbox" wire:model="extraForm.is_approved" class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-400"/>
                        <label for="ext-approved" class="text-xs text-slate-700">Aprobado por el cliente (se suma al contrato total)</label>
                    </div>
                    <div>
                        <label for="ext-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea id="ext-notes" wire:model="extraForm.notes" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showExtraModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar extra</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Nota de Bitácora --}}
    <flux:modal wire:model="showNoteModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ $editingNoteId ? 'Editar entrada' : 'Nueva entrada de bitácora' }}</h2>
                <button type="button" wire:click="$set('showNoteModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveNote">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="note-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <input id="note-date" type="date" wire:model="noteForm.entry_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('noteForm.entry_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="note-type" class="mb-1 block text-xs font-medium text-slate-700">Tipo</label>
                            <select id="note-type" wire:model="noteForm.type" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none">
                                @foreach ($noteTypeCases as $typeCase)
                                    <option value="{{ $typeCase->value }}">{{ $typeCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="note-content" class="mb-1 block text-xs font-medium text-slate-700">Contenido <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <textarea id="note-content" wire:model="noteForm.content" required rows="4" placeholder="Escribe avances, acuerdos con el cliente o incidencias…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"></textarea>
                        @error('noteForm.content') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showNoteModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar nota</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Nuevo Cliente Rápido --}}
    <flux:modal wire:model="showQuickClientModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Nuevo cliente rápido</h2>
                    <p class="text-xs text-slate-400">Se seleccionará automáticamente en el proyecto.</p>
                </div>
                <button type="button" wire:click="$set('showQuickClientModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveQuickClient">
                <div class="space-y-3 px-6 py-5">
                    <div>
                        <label for="dqc-name" class="mb-1 block text-xs font-medium text-slate-700">Nombre <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="dqc-name" type="text" wire:model="quickClientForm.name" required placeholder="Nombre del cliente" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                        @error('quickClientForm.name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dqc-company" class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input id="dqc-company" type="text" wire:model="quickClientForm.company" placeholder="Opcional" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="dqc-email" class="mb-1 block text-xs font-medium text-slate-700">Correo</label>
                            <input id="dqc-email" type="email" wire:model="quickClientForm.email" autocomplete="email" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('quickClientForm.email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="dqc-phone" class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input id="dqc-phone" type="tel" wire:model="quickClientForm.phone" autocomplete="tel" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        </div>
                    </div>
                    <div>
                        <label for="dqc-address" class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input id="dqc-address" type="text" wire:model="quickClientForm.address" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="dqc-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea id="dqc-notes" wire:model="quickClientForm.notes" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showQuickClientModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar y usar</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
