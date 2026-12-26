@php
    $week = $this->week;
    $totals = $this->totals;
    $isClosed = $week->is_closed;
    $dayAbbr = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    $entryTypes = \App\Modules\Payroll\Enums\PayrollEntryType::cases();
    $categoryValues = \App\Modules\Payroll\Enums\ExpenseCategory::values();
    $methodCases = \App\Modules\Payroll\Enums\PayrollPaymentMethod::cases();
    $activePaymentEntry = $this->activePaymentEntry;
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-3.5">
        <a
            href="{{ route('payroll.weeks') }}"
            wire:navigate
            aria-label="Volver a semanas"
            class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 shadow-[0_1px_2px_0_rgba(15,23,42,0.02)] transition-colors hover:border-slate-300 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-slate-900"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>

        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Semana del {{ $week->formattedRange() }}</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $isClosed ? 'bg-slate-100 text-slate-600' : 'bg-emerald-50 text-emerald-700' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $isClosed ? 'bg-slate-400' : 'bg-emerald-500' }}" aria-hidden="true"></span>
                    {{ $isClosed ? 'Cerrada' : 'Abierta' }}
                </span>
            </div>

            @if ($isClosed)
                @if ($week->notes)
                    <p class="text-sm text-slate-500">{{ $week->notes }}</p>
                @endif
            @else
                <form wire:submit="updateWeekNotes" class="flex max-w-xl items-center gap-2">
                    <label for="week-detail-notes" class="sr-only">Notas de la semana</label>
                    <input
                        id="week-detail-notes"
                        type="text"
                        wire:model="weekNotes"
                        placeholder="Notas de la semana (opcional)…"
                        class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                    />
                    <button
                        type="submit"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50"
                    >
                        Guardar nota
                    </button>
                </form>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isClosed)
                <button
                    type="button"
                    wire:click="reopenWeek"
                    class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800"
                >
                    Reabrir semana
                </button>
            @else
                <button
                    type="button"
                    wire:click="closeWeek"
                    wire:confirm="¿Cerrar esta semana? Quedará en solo lectura hasta que la reabras."
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50"
                >
                    Cerrar semana
                </button>
            @endif

            <button
                type="button"
                wire:click="deleteWeek"
                wire:confirm="¿Eliminar esta semana? Se borrarán todos los pagos y registros diarios."
                aria-label="Eliminar semana"
                class="rounded-lg border border-rose-200/80 bg-white p-2 text-rose-500 transition-colors hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-rose-600"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Banner solo lectura --}}
    @if ($isClosed)
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
            Esta semana está <strong class="font-semibold text-slate-800">cerrada</strong> (solo lectura). Usa <strong class="font-semibold text-slate-800">Reabrir semana</strong> para agregar o editar montos y pagos.
        </div>
    @endif

    {{-- Agregar trabajador faltante --}}
    @if (! $isClosed && $this->availableWorkers->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2.5 rounded-xl border border-dashed border-slate-200 bg-white px-4 py-2.5">
            <label for="add-missing-worker" class="text-xs font-medium text-slate-500">Agregar trabajador faltante:</label>
            <select
                id="add-missing-worker"
                wire:model="selectedWorkerToAdd"
                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-slate-400 focus:outline-none"
            >
                <option value="">Seleccionar trabajador…</option>
                @foreach ($this->availableWorkers as $worker)
                    <option value="{{ $worker->id }}">{{ $worker->name }}</option>
                @endforeach
            </select>
            <button
                type="button"
                wire:click="addWorker"
                class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-slate-800"
            >
                Agregar
            </button>
        </div>
    @endif

    {{-- KPIs --}}
    <section aria-label="Resumen de la semana" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.kpi-card
            label="Total generado"
            :value="'$'.number_format($totals['total_due'], 2)"
            :hint="'Mano de obra $'.number_format($totals['labor_total'], 2).' · Gastos $'.number_format($totals['expense_total'] + $totals['legacy_extra_total'], 2)"
            tone="neutral"
        />

        <x-ui.kpi-card
            label="Total pagado"
            :value="'$'.number_format($totals['total_paid'], 2)"
            :hint="$totals['paid_count'].' de '.$totals['total_count'].' liquidados'"
            tone="emerald"
        />

        <x-ui.kpi-card
            label="Saldo pendiente"
            :value="'$'.number_format($totals['balance'], 2)"
            :hint="$totals['balance'] > 0 ? 'Por liquidar' : ($totals['balance'] < 0 ? 'Adelanto a favor' : 'Semana al día')"
            :tone="$totals['balance'] > 0 ? 'rose' : ($totals['balance'] < 0 ? 'sky' : 'emerald')"
        />

        <x-ui.kpi-card
            label="Recibos pendientes"
            :value="$totals['pending_receipts']"
            hint="Gastos por comprobar"
            tone="amber"
        />
    </section>

    {{-- Desglose de gastos de la semana --}}
    @if (! empty($totals['expenses_by_category']) || $totals['legacy_extra_total'] > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-white px-5 py-3 shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Desglose de gastos de la semana</span>
                @foreach ($totals['expenses_by_category'] as $category => $amount)
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50/80 px-2.5 py-0.5 text-xs font-medium tabular-nums text-amber-800">
                        {{ $category }} <span class="font-semibold">${{ number_format($amount, 2) }}</span>
                    </span>
                @endforeach
                @if ($totals['legacy_extra_total'] > 0)
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium tabular-nums text-slate-600">
                        Extra previo <span class="font-semibold">${{ number_format($totals['legacy_extra_total'], 2) }}</span>
                    </span>
                @endif
            </div>
            <span class="text-xs tabular-nums text-slate-500">
                Total gastos: <strong class="font-semibold text-slate-800">${{ number_format($totals['expense_total'] + $totals['legacy_extra_total'], 2) }}</strong>
            </span>
        </div>
    @endif

    {{-- SECCIÓN 1 (ARRIBA): Resumen automático de pagos --}}
    <section class="space-y-2.5" aria-labelledby="week-summary-heading">
        <h2 id="week-summary-heading" class="text-xs font-semibold uppercase tracking-wider text-slate-500">
            Resumen de pagos · calculado automáticamente
        </h2>

        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div tabindex="0" role="region" aria-labelledby="week-summary-caption" class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <caption id="week-summary-caption" class="sr-only">Resumen semanal de pagos por trabajador</caption>
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80">
                            <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Trabajador</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Base</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Días</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Gastos</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Total</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Pagado</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Saldo</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Estado</th>
                            <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($week->entries as $entry)
                            @php $s = $entry->summary(); @endphp
                            <tr wire:key="summary-row-{{ $entry->id }}" class="transition-colors hover:bg-slate-50/70">
                                <td class="py-3.5 pl-5 pr-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('payroll.workers.show', $entry->worker_id) }}" wire:navigate class="font-medium text-slate-900 hover:text-amber-700">
                                            {{ $entry->worker->name }}
                                        </a>
                                        @if ($s['pending_receipts'] > 0)
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-800">
                                                {{ $s['pending_receipts'] }} {{ $s['pending_receipts'] === 1 ? 'recibo' : 'recibos' }}
                                            </span>
                                        @endif
                                    </div>
                                    @if ($s['legacy_extra'] > 0)
                                        <p class="mt-0.5 text-[11px] text-slate-500 tabular-nums">Extra previo: ${{ number_format($s['legacy_extra'], 2) }}{{ $entry->extra_notes ? ' · '.$entry->extra_notes : '' }}</p>
                                    @endif
                                    @if ($entry->payment_notes)
                                        <p class="mt-0.5 text-[11px] text-slate-400">{{ $entry->payment_notes }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums text-slate-500">${{ number_format($s['base_pay'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums text-slate-500">${{ number_format($s['work_total'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums text-amber-700">${{ number_format($s['expense_total'] + $s['legacy_extra'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right font-semibold tabular-nums text-slate-900">${{ number_format($s['total_due'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right font-medium tabular-nums text-emerald-700">${{ number_format($s['total_paid'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right font-semibold tabular-nums {{ $s['balance'] > 0 ? 'text-rose-600' : ($s['balance'] < 0 ? 'text-sky-700' : 'text-slate-400') }}">
                                    ${{ number_format($s['balance'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $s['status']->badgeClasses() }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $s['status']->dotClasses() }}" aria-hidden="true"></span>
                                        {{ $s['status']->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openPaymentsModal({{ $entry->id }})"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-slate-900
                                                {{ $s['balance'] > 0 && ! $isClosed ? 'bg-slate-900 text-white hover:bg-slate-800' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
                                        >
                                            {{ $s['balance'] > 0 && ! $isClosed ? 'Pagar / Abonar' : 'Pagos ('.$entry->payments->count().')' }}
                                            <span class="sr-only"> {{ $entry->worker->name }}</span>
                                        </button>
                                        @unless ($isClosed)
                                            <button
                                                type="button"
                                                wire:click="openEditEntryModal({{ $entry->id }})"
                                                aria-label="Editar sueldo base y nota de {{ $entry->worker->name }}"
                                                class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-slate-900"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="removeWorker({{ $entry->id }})"
                                                wire:confirm="¿Quitar a {{ $entry->worker->name }} de esta semana?"
                                                aria-label="Quitar a {{ $entry->worker->name }} de esta semana"
                                                class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-2 focus-visible:outline-rose-600"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-sm text-slate-400">No hay trabajadores en esta semana.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- SECCIÓN 2 (DEBAJO): Registros por día (tarjetas anchas y cómodas) --}}
    @if ($week->entries->isNotEmpty())
        <section class="space-y-4" aria-labelledby="week-daily-heading">
            <h2 id="week-daily-heading" class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Registro diario · jornadas y gastos (se suma automáticamente arriba)
            </h2>

            @foreach ($week->entries as $entry)
                @php
                    $itemsByDate = $entry->dayAssignments->groupBy(fn ($item) => $item->work_date->format('Y-m-d'));
                    $s = $entry->summary();
                @endphp

                <article
                    wire:key="worker-days-{{ $entry->id }}"
                    class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h3 class="text-sm font-semibold text-slate-900">{{ $entry->worker->name }}</h3>
                            <span class="text-xs tabular-nums text-slate-400">
                                Días: ${{ number_format($s['work_total'], 2) }} · Gastos: ${{ number_format($s['expense_total'], 2) }}
                            </span>
                        </div>
                        <span class="text-xs font-semibold tabular-nums text-slate-700">
                            Total semana: ${{ number_format($s['total_due'], 2) }}
                        </span>
                    </div>

                    {{-- Grid amplio: hasta 4 columnas en escritorio en lugar de 7 apretadas --}}
                    <div class="grid grid-cols-1 gap-3.5 p-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($this->weekDays as $day)
                            @php
                                $dateStr = $day->format('Y-m-d');
                                $dayItems = $itemsByDate->get($dateStr, collect());
                                $dayTotal = (float) $dayItems->sum(fn ($item) => (float) ($item->amount ?? 0));
                            @endphp
                            <div class="flex min-h-[112px] flex-col rounded-lg border border-slate-200/80 bg-slate-50/50 p-3">
                                <div class="mb-2.5 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">
                                            {{ $dayAbbr[$day->dayOfWeek] }} {{ $day->day }}
                                        </span>
                                        @if ($dayTotal > 0)
                                            <span class="text-[11px] font-medium tabular-nums text-slate-400">
                                                ${{ number_format($dayTotal, 2) }}
                                            </span>
                                        @endif
                                    </div>
                                    @unless ($isClosed)
                                        <button
                                            type="button"
                                            wire:click="openAddItemModal({{ $entry->id }}, '{{ $dateStr }}')"
                                            aria-label="Agregar registro para {{ $entry->worker->name }} el {{ $dayAbbr[$day->dayOfWeek] }} {{ $day->day }}"
                                            class="inline-flex h-6 w-6 items-center justify-center rounded-md border border-slate-200 bg-white text-sm font-medium leading-none text-slate-600 transition-colors hover:border-slate-900 hover:bg-slate-900 hover:text-white focus-visible:outline-2 focus-visible:outline-slate-900"
                                        >+</button>
                                    @endunless
                                </div>

                                <div class="flex-1 space-y-2">
                                    @forelse ($dayItems as $item)
                                        <div wire:key="item-{{ $item->id }}" class="rounded-lg border border-slate-200/80 bg-white p-2.5 text-xs shadow-[0_1px_2px_0_rgba(15,23,42,0.02)]">
                                            <div class="flex items-start justify-between gap-2">
                                                <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $item->entry_type->badgeClasses() }}">
                                                    {{ $item->entry_type->value === 'expense' ? ($item->category ?: 'Gasto') : 'Trabajo' }}
                                                </span>
                                                @if ($item->amount !== null)
                                                    <span class="font-semibold tabular-nums text-slate-900">${{ number_format($item->amount, 2) }}</span>
                                                @endif
                                            </div>
                                            @if ($item->assignment_notes)
                                                <p class="mt-1.5 wrap-break-word text-xs leading-relaxed text-slate-600">{{ $item->assignment_notes }}</p>
                                            @endif
                                            @if ($item->entry_type->value === 'expense' && $item->receipt_pending)
                                                @if ($isClosed)
                                                    <span class="mt-1.5 inline-block rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-800">Recibo pendiente</span>
                                                @else
                                                    <button
                                                        type="button"
                                                        wire:click="toggleReceiptPending({{ $entry->id }}, {{ $item->id }})"
                                                        class="mt-1.5 inline-block rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-800 transition-colors hover:bg-amber-100"
                                                    >
                                                        Recibo pendiente
                                                    </button>
                                                @endif
                                            @endif
                                            @unless ($isClosed)
                                                <div class="mt-2 flex justify-end gap-2.5 border-t border-slate-100 pt-1.5 text-[11px]">
                                                    <button type="button" wire:click="openEditItemModal({{ $entry->id }}, {{ $item->id }})" class="font-medium text-slate-500 hover:text-slate-900">Editar</button>
                                                    <button type="button" wire:click="deleteItem({{ $entry->id }}, {{ $item->id }})" wire:confirm="¿Eliminar este registro?" class="font-medium text-rose-500 hover:text-rose-700">Borrar</button>
                                                </div>
                                            @endunless
                                        </div>
                                    @empty
                                        <p class="py-3 text-center text-xs text-slate-300">Sin registros</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    {{-- MODAL: Agregar / Editar renglón diario --}}
    <flux:modal wire:model="showItemModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="min-w-0">
                    <h2 id="item-modal-title" class="text-base font-semibold text-slate-900">{{ $editingItemId ? 'Editar registro' : 'Agregar registro diario' }}</h2>
                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $itemWorkerName }} · {{ $itemDate }}</p>
                </div>
                <button type="button" wire:click="$set('showItemModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveItem" aria-labelledby="item-modal-title">
                <div class="space-y-3.5 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label for="item-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha</label>
                            <input
                                id="item-date"
                                type="date"
                                wire:model="itemDate"
                                aria-invalid="{{ $errors->has('itemDate') ? 'true' : 'false' }}"
                                @error('itemDate') aria-describedby="item-date-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('itemDate') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('itemDate') <p id="item-date-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="item-type" class="mb-1 block text-xs font-medium text-slate-700">Tipo</label>
                            <select
                                id="item-type"
                                wire:model.live="itemType"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"
                            >
                                @foreach ($entryTypes as $typeCase)
                                    <option value="{{ $typeCase->value }}">{{ $typeCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if ($itemType === 'expense')
                        <div>
                            <label for="item-category" class="mb-1 block text-xs font-medium text-slate-700">Categoría del gasto</label>
                            <select
                                id="item-category"
                                wire:model="itemCategory"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"
                            >
                                @foreach ($categoryValues as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="item-notes" class="mb-1 block text-xs font-medium text-slate-700">Descripción / Lugar</label>
                        <input
                            id="item-notes"
                            type="text"
                            wire:model="itemNotes"
                            placeholder="Ej. Bluffton pintura o Home Depot"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        />
                    </div>

                    <div>
                        <label for="item-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto ($)</label>
                        <input
                            id="item-amount"
                            type="number"
                            step="0.01"
                            min="0"
                            wire:model="itemAmount"
                            placeholder="0.00 (opcional si solo es nota)"
                            aria-invalid="{{ $errors->has('itemAmount') ? 'true' : 'false' }}"
                            @error('itemAmount') aria-describedby="item-amount-error" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm tabular-nums text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('itemAmount') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                        />
                        @error('itemAmount') <p id="item-amount-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($itemType === 'expense')
                        <div class="flex items-center gap-2 pt-0.5">
                            <input
                                id="item-receipt-pending"
                                type="checkbox"
                                wire:model="itemReceiptPending"
                                class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500"
                            />
                            <label for="item-receipt-pending" class="text-sm text-slate-700">Recibo pendiente de entregar</label>
                        </div>
                    @endif
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showItemModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Pagos / Abonos --}}
    <flux:modal wire:model="showPaymentsModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="min-w-0">
                    <h2 id="payments-modal-title" class="text-base font-semibold text-slate-900">Pagos — {{ $paymentsWorkerName }}</h2>
                    @if ($activePaymentEntry)
                        @php $ps = $activePaymentEntry->summary(); @endphp
                        <p class="mt-0.5 text-xs tabular-nums text-slate-500">
                            Total ${{ number_format($ps['total_due'], 2) }} · Pagado ${{ number_format($ps['total_paid'], 2) }} · Saldo ${{ number_format($ps['balance'], 2) }}
                        </p>
                    @endif
                </div>
                <button type="button" wire:click="$set('showPaymentsModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>

            <div class="space-y-4 px-6 py-5">
                @if ($activePaymentEntry && $activePaymentEntry->payments->isNotEmpty())
                    <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200/80">
                        @foreach ($activePaymentEntry->payments as $payment)
                            @php $payUrl = $payment->referenceUrl(); @endphp
                            <li class="flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-800 tabular-nums">
                                        {{ $payment->payment_date->format('d/m/Y') }} ·
                                        {{ \App\Modules\Payroll\Enums\PayrollPaymentMethod::tryFrom($payment->method)?->label() ?? $payment->method }}
                                    </p>
                                    @if ($payment->notes || $payment->reference)
                                        <p class="mt-0.5 text-slate-500">
                                            {{ $payment->notes }}
                                            @if ($payUrl)
                                                <a href="{{ $payUrl }}" target="_blank" rel="noopener noreferrer" class="font-medium text-amber-700 hover:underline">Ver enlace ↗</a>
                                            @elseif ($payment->reference)
                                                {{ $payment->notes ? '· ' : '' }}{{ $payment->reference }}
                                            @endif
                                        </p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span class="font-semibold tabular-nums text-emerald-700">${{ number_format($payment->amount, 2) }}</span>
                                    @unless ($isClosed)
                                        <button
                                            type="button"
                                            wire:click="deletePayment({{ $payment->id }})"
                                            wire:confirm="¿Eliminar este pago?"
                                            aria-label="Eliminar pago de ${{ number_format($payment->amount, 2) }}"
                                            class="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                        >✕</button>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="rounded-lg border border-dashed border-slate-200 bg-slate-50/50 py-5 text-center text-xs text-slate-400">
                        Aún no se han registrado pagos para esta semana.
                    </p>
                @endif

                @unless ($isClosed)
                    <form wire:submit="addPayment" aria-labelledby="payments-form-heading" class="space-y-3.5 border-t border-slate-100 pt-4">
                        <h3 id="payments-form-heading" class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Registrar nuevo pago / abono</h3>
                        <div class="grid grid-cols-2 gap-3.5">
                            <div>
                                <label for="wd-pay-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha real de pago</label>
                                <input
                                    id="wd-pay-date"
                                    type="date"
                                    wire:model="payDate"
                                    required
                                    aria-invalid="{{ $errors->has('payDate') ? 'true' : 'false' }}"
                                    @error('payDate') aria-describedby="wd-pay-date-error" @enderror
                                    class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none {{ $errors->has('payDate') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                                />
                                @error('payDate') <p id="wd-pay-date-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="wd-pay-method" class="mb-1 block text-xs font-medium text-slate-700">Método</label>
                                <select
                                    id="wd-pay-method"
                                    wire:model="payMethod"
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"
                                >
                                    @foreach ($methodCases as $method)
                                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="wd-pay-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto ($)</label>
                            <input
                                id="wd-pay-amount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                wire:model="payAmount"
                                required
                                aria-invalid="{{ $errors->has('payAmount') ? 'true' : 'false' }}"
                                @error('payAmount') aria-describedby="wd-pay-amount-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none {{ $errors->has('payAmount') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('payAmount') <p id="wd-pay-amount-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="wd-pay-ref" class="mb-1 block text-xs font-medium text-slate-700">Referencia (opcional)</label>
                                <input id="wd-pay-ref" type="text" wire:model="payReference" placeholder="Cheque #, link…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"/>
                            </div>
                            <div>
                                <label for="wd-pay-notes" class="mb-1 block text-xs font-medium text-slate-700">Nota (opcional)</label>
                                <input id="wd-pay-notes" type="text" wire:model="payNotes" placeholder="Ej. Abono parcial" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"/>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" wire:click="$set('showPaymentsModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cerrar</button>
                            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Registrar pago</button>
                        </div>
                    </form>
                @endunless
            </div>
        </div>
    </flux:modal>

    {{-- MODAL: Editar sueldo base / nota de fila / extra previo --}}
    <flux:modal wire:model="showEntryModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 id="entry-modal-title" class="text-base font-semibold text-slate-900">Editar resumen — {{ $editingEntryWorkerName }}</h2>
                <button type="button" wire:click="$set('showEntryModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveEntryDetails" aria-labelledby="entry-modal-title">
                <div class="space-y-3.5 px-6 py-5">
                    <div>
                        <label for="entry-base-pay" class="mb-1 block text-xs font-medium text-slate-700">Sueldo base semanal ($)</label>
                        <input
                            id="entry-base-pay"
                            type="number"
                            step="0.01"
                            min="0"
                            wire:model="entryBasePay"
                            placeholder="Vacío si es variable por día"
                            aria-invalid="{{ $errors->has('entryBasePay') ? 'true' : 'false' }}"
                            @error('entryBasePay') aria-describedby="entry-base-error" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm tabular-nums text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none {{ $errors->has('entryBasePay') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                        />
                        @error('entryBasePay') <p id="entry-base-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="entry-legacy-extra" class="mb-1 block text-xs font-medium text-slate-700">Extra fijo / previo ($) <span class="font-normal text-slate-400">(opcional)</span></label>
                        <input id="entry-legacy-extra" type="number" step="0.01" min="0" wire:model="entryLegacyExtraAmount" placeholder="0.00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="entry-legacy-notes" class="mb-1 block text-xs font-medium text-slate-700">Nota del extra</label>
                        <input id="entry-legacy-notes" type="text" wire:model="entryLegacyExtraNotes" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="entry-payment-notes" class="mb-1 block text-xs font-medium text-slate-700">Nota general de pago</label>
                        <input id="entry-payment-notes" type="text" wire:model="entryPaymentNotes" placeholder="Observación visible en la semana" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"/>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showEntryModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
