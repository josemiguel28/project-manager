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

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-4">
        <a
            href="{{ route('projects.index') }}"
            wire:navigate
            class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-900"
            title="Volver a proyectos"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <flux:heading size="xl">{{ $project->name }}</flux:heading>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->status->badgeClasses() }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}"></span>
                    {{ $project->status->label() }}
                </span>
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500">
                @if ($project->client)
                    <a href="{{ route('clients.show', $project->client) }}" wire:navigate class="font-medium text-slate-700 hover:text-amber-600 hover:underline">
                        {{ $project->client->name }}
                    </a>
                @else
                    <span class="font-medium text-slate-700">{{ $project->client_name }}</span>
                @endif
                @if ($project->location)
                    <span>{{ $project->location }}</span>
                @endif
                @if ($project->started_at)
                    <span class="text-xs text-slate-400">
                        Inicio: {{ $project->started_at->format('d/m/Y') }}
                        @if ($project->estimated_end_at)
                            · Fin est.: {{ $project->estimated_end_at->format('d/m/Y') }}
                        @endif
                        @if ($project->completed_at)
                            · Cerrado: {{ $project->completed_at->format('d/m/Y') }}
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
                    class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3.5 py-2 text-sm font-bold text-slate-900 shadow-sm transition-colors hover:bg-amber-600"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Reabrir proyecto
                </button>
            @else
                <flux:dropdown position="bottom" align="end">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        Cambiar estado
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <flux:menu>
                        @foreach ($statusCases as $opt)
                            @if ($opt !== $project->status)
                                <flux:menu.item wire:click="changeStatus('{{ $opt->value }}')">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2 w-2 rounded-full {{ $opt->dotClasses() }}"></span>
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
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                >
                    Editar
                </button>
            @endif

            <button
                type="button"
                wire:click="deleteProject"
                wire:confirm="¿Archivar este proyecto?"
                title="Archivar proyecto"
                class="rounded-lg border border-rose-200 bg-white p-2 text-rose-500 transition-colors hover:bg-rose-50"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Banner solo lectura si está cerrado --}}
    @if ($isClosed)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700">
            <span class="inline-flex items-center gap-2 font-medium">
                <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                Este proyecto está marcado como <strong>{{ $project->status->label() }}</strong> (solo lectura). Usa <strong>Reabrir proyecto</strong> si necesitas editarlo o agregar registros.
            </span>
        </div>
    @endif

    {{-- KPIs financieros --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-slate-800 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Contrato total</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">${{ number_format($summary['total_contract'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">
                Base ${{ number_format($summary['base_contract'], 2) }}
                @if ($summary['approved_extras'] > 0)
                    + Extras ${{ number_format($summary['approved_extras'], 2) }}
                @endif
            </p>
            @if ($summary['pending_extras'] > 0)
                <p class="mt-1 text-xs font-medium text-amber-600">
                    ${{ number_format($summary['pending_extras'], 2) }} en extras pendientes de aprobar
                </p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Cobrado</p>
                @if ($summary['paid_percent'] !== null)
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">{{ number_format($summary['paid_percent'], 1) }}%</span>
                @endif
            </div>
            <p class="mt-2 text-2xl font-bold text-emerald-700">${{ number_format($summary['total_paid'], 2) }}</p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $paidBarPct }}%"></div>
            </div>
            <p class="mt-1.5 text-xs text-slate-400">
                @if ($summary['total_contract'] > 0)
                    Por cobrar: ${{ number_format($summary['pending_to_collect'], 2) }}
                @else
                    Define el contrato para calcular %
                @endif
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-rose-400 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Gastado</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">${{ number_format($summary['total_expenses'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">
                @if ($summary['estimated_budget'] !== null)
                    Presupuesto ${{ number_format($summary['estimated_budget'], 2) }}
                    @if ($summary['budget_used_percent'] !== null)
                        ({{ number_format($summary['budget_used_percent'], 1) }}%)
                    @endif
                @else
                    Sin presupuesto estimado definido
                @endif
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Balance actual (caja)</p>
            <p class="mt-2 text-2xl font-bold {{ $summary['cash_balance'] < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                ${{ number_format($summary['cash_balance'], 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                @if ($summary['projected_profit'] !== null)
                    Utilidad proyectada:
                    <span class="font-semibold {{ $summary['projected_profit'] < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                        ${{ number_format($summary['projected_profit'], 2) }}
                    </span>
                @else
                    Cobrado − Gastado
                @endif
            </p>
        </div>
    </div>

    {{-- Navegación por pestañas --}}
    <div class="overflow-x-auto border-b border-slate-200">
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
                    class="inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition-colors
                        {{ $activeTab === $tabKey
                            ? 'border-amber-500 text-slate-900'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' }}"
                >
                    {{ $tabLabel }}
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $activeTab === $tabKey ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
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
                        class="rounded-full px-3 py-1 text-xs font-semibold transition-colors {{ $expenseCategoryFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                        Todas
                    </button>
                    @foreach ($categoryCases as $cat)
                        <button type="button" wire:click="$set('expenseCategoryFilter', '{{ $cat->value }}')"
                            class="rounded-full px-3 py-1 text-xs font-semibold transition-colors {{ $expenseCategoryFilter === $cat->value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            {{ $cat->value }}
                            @if (isset($summary['expenses_by_category'][$cat->value]))
                                <span class="opacity-70">(${{ number_format($summary['expenses_by_category'][$cat->value], 0) }})</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @unless ($isClosed)
                    <button type="button" wire:click="openCreateExpense"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-bold text-slate-900 transition-colors hover:bg-amber-600">
                        + Registrar gasto
                    </button>
                @endunless
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-900">
                                <th class="py-3 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Fecha</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Categoría</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Descripción / Nota</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Referencia</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Monto</th>
                                @unless ($isClosed)
                                    <th class="px-3 py-3"></th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($this->expenses as $expense)
                                @php $url = $expense->referenceUrl(); @endphp
                                <tr wire:key="expense-{{ $expense->id }}" class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap py-3 pl-5 pr-3 text-xs text-slate-600">{{ $expense->expense_date->format('d/m/Y') }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $expense->category->badgeClasses() }}">
                                            {{ $expense->category->value }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <p class="font-medium text-slate-800">{{ $expense->description }}</p>
                                        @if ($expense->notes)
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $expense->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-xs">
                                        @if ($url)
                                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-600 hover:underline">
                                                Ver enlace ↗
                                            </a>
                                        @elseif ($expense->reference)
                                            <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">{{ $expense->reference }}</span>
                                        @else
                                            <span class="text-slate-300">–</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-900">
                                        ${{ number_format($expense->amount, 2) }}
                                    </td>
                                    @unless ($isClosed)
                                        <td class="whitespace-nowrap px-3 py-3 text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" wire:click="openEditExpense({{ $expense->id }})" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Editar">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" wire:click="deleteExpense({{ $expense->id }})" wire:confirm="¿Eliminar este gasto?" class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Eliminar">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isClosed ? 5 : 6 }}" class="py-12 text-center text-sm text-slate-400">
                                        No hay gastos registrados con este filtro.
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
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-slate-500">
                    Total cobrado: <strong class="text-emerald-700">${{ number_format($summary['total_paid'], 2) }}</strong>
                    @if ($summary['paid_percent'] !== null)
                        ({{ number_format($summary['paid_percent'], 1) }}% del contrato total)
                    @endif
                </p>
                @unless ($isClosed)
                    <button type="button" wire:click="openCreatePayment"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-bold text-slate-900 transition-colors hover:bg-amber-600">
                        + Registrar pago
                    </button>
                @endunless
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-900">
                                <th class="py-3 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Fecha</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Concepto</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Método</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Referencia</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">% Contrato</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Monto</th>
                                @unless ($isClosed)
                                    <th class="px-3 py-3"></th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($this->payments as $payment)
                                @php
                                    $url = $payment->referenceUrl();
                                    $pct = $summary['total_contract'] > 0 ? round(((float) $payment->amount / $summary['total_contract']) * 100, 1) : null;
                                @endphp
                                <tr wire:key="payment-{{ $payment->id }}" class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap py-3 pl-5 pr-3 text-xs text-slate-600">{{ $payment->payment_date->format('d/m/Y') }}</td>
                                    <td class="px-3 py-3">
                                        <p class="font-medium text-slate-800">{{ $payment->concept }}</p>
                                        @if ($payment->notes)
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $payment->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $payment->method->label() }}</td>
                                    <td class="px-3 py-3 text-xs">
                                        @if ($url)
                                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-600 hover:underline">
                                                Ver comprobante ↗
                                            </a>
                                        @elseif ($payment->reference)
                                            <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">{{ $payment->reference }}</span>
                                        @else
                                            <span class="text-slate-300">–</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right text-xs font-medium text-slate-500">
                                        {{ $pct !== null ? number_format($pct, 1).'%' : '–' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-emerald-700">
                                        ${{ number_format($payment->amount, 2) }}
                                    </td>
                                    @unless ($isClosed)
                                        <td class="whitespace-nowrap px-3 py-3 text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" wire:click="openEditPayment({{ $payment->id }})" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Editar">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" wire:click="deletePayment({{ $payment->id }})" wire:confirm="¿Eliminar este pago?" class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Eliminar">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isClosed ? 6 : 7 }}" class="py-12 text-center text-sm text-slate-400">
                                        Aún no hay pagos registrados para este proyecto.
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
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-slate-500">
                    Extras aprobados: <strong class="text-slate-800">${{ number_format($summary['approved_extras'], 2) }}</strong>
                    @if ($summary['pending_extras'] > 0)
                        · Pendientes: <strong class="text-amber-600">${{ number_format($summary['pending_extras'], 2) }}</strong>
                    @endif
                </p>
                @unless ($isClosed)
                    <button type="button" wire:click="openCreateExtra"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-bold text-slate-900 transition-colors hover:bg-amber-600">
                        + Agregar extra
                    </button>
                @endunless
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-900">
                                <th class="py-3 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Fecha</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Descripción / Nota</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Estado</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Monto</th>
                                @unless ($isClosed)
                                    <th class="px-3 py-3"></th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($this->extras as $extra)
                                <tr wire:key="extra-{{ $extra->id }}" class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap py-3 pl-5 pr-3 text-xs text-slate-600">{{ $extra->extra_date->format('d/m/Y') }}</td>
                                    <td class="px-3 py-3">
                                        <p class="font-medium text-slate-800">{{ $extra->description }}</p>
                                        @if ($extra->notes)
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $extra->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        @if ($isClosed)
                                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $extra->is_approved ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $extra->is_approved ? 'Aprobado' : 'Pendiente' }}
                                            </span>
                                        @else
                                            <button type="button" wire:click="toggleExtraApproved({{ $extra->id }})"
                                                class="rounded-full px-2.5 py-0.5 text-xs font-semibold transition-colors {{ $extra->is_approved ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-amber-100 text-amber-800 hover:bg-amber-200' }}">
                                                {{ $extra->is_approved ? 'Aprobado' : 'Pendiente' }}
                                            </button>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-900">
                                        ${{ number_format($extra->amount, 2) }}
                                    </td>
                                    @unless ($isClosed)
                                        <td class="whitespace-nowrap px-3 py-3 text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" wire:click="openEditExtra({{ $extra->id }})" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Editar">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" wire:click="deleteExtra({{ $extra->id }})" wire:confirm="¿Eliminar este extra?" class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Eliminar">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isClosed ? 4 : 5 }}" class="py-12 text-center text-sm text-slate-400">
                                        No hay trabajos extras registrados.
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
                        class="rounded-full px-3 py-1 text-xs font-semibold transition-colors {{ $noteTypeFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                        Todas
                    </button>
                    @foreach ($noteTypeCases as $typeCase)
                        <button type="button" wire:click="$set('noteTypeFilter', '{{ $typeCase->value }}')"
                            class="rounded-full px-3 py-1 text-xs font-semibold transition-colors {{ $noteTypeFilter === $typeCase->value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            {{ $typeCase->label() }}
                        </button>
                    @endforeach
                </div>

                @unless ($isClosed)
                    <button type="button" wire:click="openCreateNote"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-bold text-slate-900 transition-colors hover:bg-amber-600">
                        + Nueva entrada
                    </button>
                @endunless
            </div>

            @if ($this->notes->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 bg-white py-12 text-center text-sm text-slate-400">
                    La bitácora está vacía con este filtro.
                </div>
            @else
                <div class="relative space-y-4 pl-6 before:absolute before:inset-y-2 before:left-2 before:w-px before:bg-slate-200">
                    @foreach ($this->notes as $note)
                        <div wire:key="note-{{ $note->id }}" class="relative rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <span class="absolute -left-5 top-5 h-2.5 w-2.5 rounded-full ring-4 ring-slate-50 {{ $note->type->dotClasses() }}"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $note->type->badgeClasses() }}">
                                        {{ $note->type->label() }}
                                    </span>
                                    <span class="text-xs font-medium text-slate-400">{{ $note->entry_date->format('d/m/Y') }}</span>
                                </div>
                                @unless ($isClosed)
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" wire:click="openEditNote({{ $note->id }})" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Editar">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        <button type="button" wire:click="deleteNote({{ $note->id }})" wire:confirm="¿Eliminar esta entrada de la bitácora?" class="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Eliminar">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                @endunless
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $note->content }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- MODAL: Editar Proyecto --}}
    <flux:modal wire:model="showProjectModal" class="w-full max-w-2xl overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">Editar Proyecto</h2>
                <button type="button" wire:click="$set('showProjectModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveProject">
                <div class="grid grid-cols-1 gap-3 px-6 py-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nombre <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="projectForm.name" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                        @error('projectForm.name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-medium text-slate-700">Cliente <span class="text-red-400">*</span></label>
                            <button type="button" wire:click="openQuickClientModal" class="text-[11px] font-semibold text-amber-600 hover:underline">
                                + Nuevo cliente
                            </button>
                        </div>
                        <select wire:model="projectForm.client_id" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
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
                        @error('projectForm.client_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        @error('projectForm.client_name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Ubicación</label>
                        <input type="text" wire:model="projectForm.location" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Monto contrato base</label>
                        <input type="number" step="0.01" min="0" wire:model="projectForm.contract_amount" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Presupuesto estimado</label>
                        <input type="number" step="0.01" min="0" wire:model="projectForm.estimated_budget" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Estado</label>
                        <select wire:model="projectForm.status" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                            @foreach ($statusCases as $statusCase)
                                <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Inicio</label>
                            <input type="date" wire:model="projectForm.started_at" class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fin est.</label>
                            <input type="date" wire:model="projectForm.estimated_end_at" class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('projectForm.estimated_end_at') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-700">Descripción</label>
                        <textarea wire:model="projectForm.description" rows="3" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showProjectModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Gasto --}}
    <flux:modal wire:model="showExpenseModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">{{ $editingExpenseId ? 'Editar Gasto' : 'Registrar Gasto' }}</h2>
                <button type="button" wire:click="$set('showExpenseModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveExpense">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fecha <span class="text-red-400">*</span></label>
                            <input type="date" wire:model="expenseForm.expense_date" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('expenseForm.expense_date') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Categoría <span class="text-red-400">*</span></label>
                            <select wire:model="expenseForm.category" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none">
                                @foreach ($categoryCases as $cat)
                                    <option value="{{ $cat->value }}">{{ $cat->value }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Descripción <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="expenseForm.description" placeholder="Ej. Madera, cemento, factura Home Depot" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('expenseForm.description') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Monto <span class="text-red-400">*</span></label>
                        <input type="number" step="0.01" min="0.01" wire:model="expenseForm.amount" placeholder="0.00" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('expenseForm.amount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link (opcional)</label>
                        <input type="text" wire:model="expenseForm.reference" placeholder="Ej. Cheque #104 o https://drive.google.com/…" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('expenseForm.reference') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea wire:model="expenseForm.notes" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showExpenseModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar gasto</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Pago --}}
    <flux:modal wire:model="showPaymentModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">{{ $editingPaymentId ? 'Editar Pago' : 'Registrar Pago' }}</h2>
                <button type="button" wire:click="$set('showPaymentModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="savePayment">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fecha <span class="text-red-400">*</span></label>
                            <input type="date" wire:model="paymentForm.payment_date" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('paymentForm.payment_date') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Método <span class="text-red-400">*</span></label>
                            <select wire:model="paymentForm.method" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none">
                                @foreach ($methodCases as $methodCase)
                                    <option value="{{ $methodCase->value }}">{{ $methodCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Concepto <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="paymentForm.concept" placeholder="Ej. Anticipo, Avance 2, Liquidación" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('paymentForm.concept') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    @if ($summary['total_contract'] > 0)
                        <div class="flex items-end gap-2 rounded-lg bg-slate-50 p-3">
                            <div class="flex-1">
                                <label class="mb-1 block text-[11px] font-medium text-slate-600">Atajo: calcular monto por % del contrato (${{ number_format($summary['total_contract'], 2) }})</label>
                                <input type="number" step="0.1" min="0" max="100" wire:model="paymentPercentHelper" placeholder="Ej. 30"
                                    class="w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            </div>
                            <button type="button" wire:click="applyPaymentPercent" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                Aplicar %
                            </button>
                        </div>
                    @endif
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Monto <span class="text-red-400">*</span></label>
                        <input type="number" step="0.01" min="0.01" wire:model="paymentForm.amount" placeholder="0.00" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('paymentForm.amount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link (opcional)</label>
                        <input type="text" wire:model="paymentForm.reference" placeholder="Ej. Cheque #205, folio o https://…" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea wire:model="paymentForm.notes" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showPaymentModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar pago</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Extra --}}
    <flux:modal wire:model="showExtraModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">{{ $editingExtraId ? 'Editar Extra' : 'Agregar Extra' }}</h2>
                <button type="button" wire:click="$set('showExtraModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveExtra">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fecha <span class="text-red-400">*</span></label>
                            <input type="date" wire:model="extraForm.extra_date" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('extraForm.extra_date') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Monto <span class="text-red-400">*</span></label>
                            <input type="number" step="0.01" min="0.01" wire:model="extraForm.amount" placeholder="0.00" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('extraForm.amount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Descripción <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="extraForm.description" placeholder="Ej. Cambio de puerta adicional" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('extraForm.description') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="extraForm.is_approved" class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-400"/>
                        Aprobado por el cliente (se suma al contrato total)
                    </label>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea wire:model="extraForm.notes" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showExtraModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar extra</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Nota de Bitácora --}}
    <flux:modal wire:model="showNoteModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">{{ $editingNoteId ? 'Editar Entrada' : 'Nueva Entrada de Bitácora' }}</h2>
                <button type="button" wire:click="$set('showNoteModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveNote">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fecha <span class="text-red-400">*</span></label>
                            <input type="date" wire:model="noteForm.entry_date" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('noteForm.entry_date') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Tipo <span class="text-red-400">*</span></label>
                            <select wire:model="noteForm.type" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none">
                                @foreach ($noteTypeCases as $typeCase)
                                    <option value="{{ $typeCase->value }}">{{ $typeCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Contenido <span class="text-red-400">*</span></label>
                        <textarea wire:model="noteForm.content" rows="4" placeholder="Escribe avances, acuerdos con el cliente o incidencias…" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"></textarea>
                        @error('noteForm.content') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showNoteModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar nota</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Nuevo Cliente Rápido --}}
    <flux:modal wire:model="showQuickClientModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">Nuevo Cliente Rápido</h2>
                <button type="button" wire:click="$set('showQuickClientModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveQuickClient">
                <div class="space-y-3 px-6 py-5">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nombre <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="quickClientForm.name" placeholder="Nombre del cliente" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                        @error('quickClientForm.name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input type="text" wire:model="quickClientForm.company" placeholder="Opcional" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Correo</label>
                            <input type="email" wire:model="quickClientForm.email" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('quickClientForm.email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input type="text" wire:model="quickClientForm.phone" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input type="text" wire:model="quickClientForm.address" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea wire:model="quickClientForm.notes" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showQuickClientModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar y usar</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
