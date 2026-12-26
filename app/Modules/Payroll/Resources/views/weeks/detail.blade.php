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

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-4">
        <a
            href="{{ route('payroll.weeks') }}"
            wire:navigate
            class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-900"
            title="Volver a semanas"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>

        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2.5">
                <flux:heading size="xl">Semana del {{ $week->formattedRange() }}</flux:heading>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isClosed ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ $isClosed ? 'Cerrada' : 'Abierta' }}
                </span>
            </div>

            @if ($isClosed)
                @if ($week->notes)
                    <p class="text-sm text-slate-500">{{ $week->notes }}</p>
                @endif
            @else
                <form wire:submit="updateWeekNotes" class="flex max-w-xl items-center gap-2">
                    <input
                        type="text"
                        wire:model="weekNotes"
                        placeholder="Notas de la semana (opcional)…"
                        class="flex-1 rounded-md border border-slate-200 bg-white px-2.5 py-1 text-sm text-slate-700 placeholder-slate-300 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
                    />
                    <button type="submit" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50">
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
                    class="rounded-lg bg-amber-500 px-3.5 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600"
                >
                    Reabrir semana
                </button>
            @else
                <button
                    type="button"
                    wire:click="closeWeek"
                    wire:confirm="¿Cerrar esta semana? Quedará en solo lectura hasta que la reabras."
                    class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Cerrar semana
                </button>
            @endif

            <button
                type="button"
                wire:click="deleteWeek"
                wire:confirm="¿Eliminar esta semana? Se borrarán todos los pagos y registros diarios."
                class="rounded-lg border border-rose-200 bg-white p-2 text-rose-500 hover:bg-rose-50"
                title="Eliminar semana"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Banner solo lectura --}}
    @if ($isClosed)
        <div class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700">
            Esta semana está <strong>cerrada</strong> (solo lectura). Usa <strong>Reabrir semana</strong> para agregar o editar montos y pagos.
        </div>
    @endif

    {{-- Agregar trabajador faltante --}}
    @if (! $isClosed && $this->availableWorkers->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2 rounded-lg border border-dashed border-slate-300 bg-white px-4 py-2.5">
            <span class="text-xs font-medium text-slate-500">Agregar trabajador faltante:</span>
            <select wire:model="selectedWorkerToAdd" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs text-slate-800 focus:border-amber-500 focus:outline-none">
                <option value="">Seleccionar trabajador…</option>
                @foreach ($this->availableWorkers as $worker)
                    <option value="{{ $worker->id }}">{{ $worker->name }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="addWorker" class="rounded-md bg-amber-500 px-3 py-1 text-xs font-bold text-slate-900 hover:bg-amber-600">
                Agregar
            </button>
        </div>
    @endif

    {{-- KPIs de la semana --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-slate-700 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total generado</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900">${{ number_format($totals['total_due'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total pagado</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-700">${{ number_format($totals['total_paid'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 {{ $totals['balance'] > 0 ? 'border-l-rose-500' : 'border-l-emerald-500' }} bg-white p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Saldo pendiente</p>
            <p class="mt-1.5 text-2xl font-bold {{ $totals['balance'] > 0 ? 'text-rose-600' : ($totals['balance'] < 0 ? 'text-sky-700' : 'text-emerald-700') }}">
                ${{ number_format($totals['balance'], 2) }}
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Recibos pendientes</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ $totals['pending_receipts'] }}</p>
            <p class="text-xs text-slate-400">{{ $totals['paid_count'] }} de {{ $totals['total_count'] }} pagados</p>
        </div>
    </div>

    {{-- SECCIÓN 1 (ARRIBA): Resumen automático de pagos --}}
    <div class="space-y-2">
        <h2 class="text-xs font-semibold uppercase tracking-widest text-slate-500">Resumen de pagos (calculado automáticamente)</h2>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-slate-900">
                            <th class="py-3 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Trabajador</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Base</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Días</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Gastos</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Total</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Pagado</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Saldo</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Estado</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($week->entries as $entry)
                            @php $s = $entry->summary(); @endphp
                            <tr wire:key="summary-row-{{ $entry->id }}" class="{{ $s['status']->rowClasses() }}">
                                <td class="relative py-3 pl-5 pr-3">
                                    <span class="absolute inset-y-0 left-0 w-0.75 {{ $s['status']->indicatorClasses() }}"></span>
                                    <a href="{{ route('payroll.workers.show', $entry->worker_id) }}" wire:navigate class="font-semibold text-slate-800 hover:text-amber-600">
                                        {{ $entry->worker->name }}
                                    </a>
                                    @if ($s['pending_receipts'] > 0)
                                        <span class="ml-1.5 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                            {{ $s['pending_receipts'] }} recibo(s)
                                        </span>
                                    @endif
                                    @if ($s['legacy_extra'] > 0)
                                        <p class="text-[11px] text-slate-500">Extra previo: ${{ number_format($s['legacy_extra'], 2) }}{{ $entry->extra_notes ? ' · '.$entry->extra_notes : '' }}</p>
                                    @endif
                                    @if ($entry->payment_notes)
                                        <p class="text-[11px] text-slate-400">{{ $entry->payment_notes }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right text-slate-600">${{ number_format($s['base_pay'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right text-slate-600">${{ number_format($s['work_total'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right text-amber-700">${{ number_format($s['expense_total'] + $s['legacy_extra'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right font-bold text-slate-900">${{ number_format($s['total_due'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-emerald-700">${{ number_format($s['total_paid'], 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right font-bold {{ $s['balance'] > 0 ? 'text-rose-600' : ($s['balance'] < 0 ? 'text-sky-700' : 'text-slate-400') }}">
                                    ${{ number_format($s['balance'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $s['status']->badgeClasses() }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $s['status']->dotClasses() }}"></span>
                                        {{ $s['status']->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openPaymentsModal({{ $entry->id }})"
                                            class="rounded-md {{ $s['balance'] > 0 && ! $isClosed ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }} px-2.5 py-1 text-xs font-bold"
                                        >
                                            {{ $s['balance'] > 0 && ! $isClosed ? 'Pagar / Abonar' : 'Pagos ('.$entry->payments->count().')' }}
                                        </button>
                                        @unless ($isClosed)
                                            <button type="button" wire:click="openEditEntryModal({{ $entry->id }})" title="Editar sueldo base / nota" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                            <button type="button" wire:click="removeWorker({{ $entry->id }})" wire:confirm="¿Quitar a {{ $entry->worker->name }} de esta semana?" title="Quitar trabajador" class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-500">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-400">No hay trabajadores en esta semana.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- SECCIÓN 2 (DEBAJO): Registros por día (Jornadas y Gastos) --}}
    @if ($week->entries->isNotEmpty())
        <div class="space-y-4">
            <h2 class="text-xs font-semibold uppercase tracking-widest text-slate-500">Registro diario (jornadas y gastos — se suma solo arriba)</h2>

            @foreach ($week->entries as $entry)
                @php
                    $itemsByDate = $entry->dayAssignments->groupBy(fn ($item) => $item->work_date->format('Y-m-d'));
                    $s = $entry->summary();
                @endphp

                <div wire:key="worker-days-{{ $entry->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-5 py-3">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-800">{{ $entry->worker->name }}</span>
                            <span class="text-xs text-slate-400">
                                Días: ${{ number_format($s['work_total'], 2) }} · Gastos: ${{ number_format($s['expense_total'], 2) }}
                            </span>
                        </div>
                        <span class="text-xs font-bold text-slate-700">Total semana: ${{ number_format($s['total_due'], 2) }}</span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
                        @foreach ($this->weekDays as $day)
                            @php
                                $dateStr = $day->format('Y-m-d');
                                $dayItems = $itemsByDate->get($dateStr, collect());
                            @endphp
                            <div class="flex flex-col rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        {{ $dayAbbr[$day->dayOfWeek] }} {{ $day->day }}
                                    </span>
                                    @unless ($isClosed)
                                        <button
                                            type="button"
                                            wire:click="openAddItemModal({{ $entry->id }}, '{{ $dateStr }}')"
                                            class="inline-flex h-5 w-5 items-center justify-center rounded bg-amber-500 text-xs font-bold text-slate-900 hover:bg-amber-600"
                                            title="Agregar registro del día"
                                        >+</button>
                                    @endunless
                                </div>

                                <div class="space-y-1.5">
                                    @forelse ($dayItems as $item)
                                        <div wire:key="item-{{ $item->id }}" class="rounded-md border border-slate-200 bg-white p-2 text-xs shadow-xs">
                                            <div class="flex items-start justify-between gap-1">
                                                <span class="rounded border px-1.5 py-0.25 text-[9px] font-semibold {{ $item->entry_type->badgeClasses() }}">
                                                    {{ $item->entry_type->value === 'expense' ? ($item->category ?: 'Gasto') : 'Trabajo' }}
                                                </span>
                                                @if ($item->amount !== null)
                                                    <span class="font-bold text-slate-800">${{ number_format($item->amount, 2) }}</span>
                                                @endif
                                            </div>
                                            @if ($item->assignment_notes)
                                                <p class="mt-1 wrap-break-word text-[11px] leading-snug text-slate-600">{{ $item->assignment_notes }}</p>
                                            @endif
                                            @if ($item->entry_type->value === 'expense' && $item->receipt_pending)
                                                @if ($isClosed)
                                                    <span class="mt-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-semibold text-amber-800">Recibo pendiente</span>
                                                @else
                                                    <button type="button" wire:click="toggleReceiptPending({{ $entry->id }}, {{ $item->id }})" class="mt-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-semibold text-amber-800 hover:bg-amber-200" title="Marcar recibo entregado">
                                                        Recibo pendiente
                                                    </button>
                                                @endif
                                            @endif
                                            @unless ($isClosed)
                                                <div class="mt-1.5 flex justify-end gap-1.5 border-t border-slate-100 pt-1 text-[10px]">
                                                    <button type="button" wire:click="openEditItemModal({{ $entry->id }}, {{ $item->id }})" class="font-semibold text-slate-500 hover:text-slate-800">Editar</button>
                                                    <button type="button" wire:click="deleteItem({{ $entry->id }}, {{ $item->id }})" wire:confirm="¿Eliminar este registro?" class="font-semibold text-rose-500 hover:text-rose-700">Borrar</button>
                                                </div>
                                            @endunless
                                        </div>
                                    @empty
                                        <p class="py-2 text-center text-[11px] text-slate-300">–</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- MODAL: Agregar / Editar renglón diario --}}
    <flux:modal wire:model="showItemModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-white">{{ $editingItemId ? 'Editar registro' : 'Agregar registro diario' }}</h2>
                    <p class="text-xs text-slate-300">{{ $itemWorkerName }} · {{ $itemDate }}</p>
                </div>
                <button type="button" wire:click="$set('showItemModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveItem">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fecha</label>
                            <input type="date" wire:model="itemDate" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('itemDate') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Tipo</label>
                            <select wire:model.live="itemType" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none">
                                @foreach ($entryTypes as $typeCase)
                                    <option value="{{ $typeCase->value }}">{{ $typeCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if ($itemType === 'expense')
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Categoría del gasto</label>
                            <select wire:model="itemCategory" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none">
                                @foreach ($categoryValues as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Descripción / Lugar</label>
                        <input type="text" wire:model="itemNotes" placeholder="Ej. Bluffton pintura o Home Depot" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Monto ($)</label>
                        <input type="number" step="0.01" min="0" wire:model="itemAmount" placeholder="0.00 (opcional si solo es nota)" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('itemAmount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    @if ($itemType === 'expense')
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="itemReceiptPending" class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-400"/>
                            Recibo pendiente de entregar
                        </label>
                    @endif
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showItemModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar</button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- MODAL: Pagos / Abonos de una persona en la semana --}}
    <flux:modal wire:model="showPaymentsModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-white">Pagos — {{ $paymentsWorkerName }}</h2>
                    @if ($activePaymentEntry)
                        @php $ps = $activePaymentEntry->summary(); @endphp
                        <p class="text-xs text-slate-300">
                            Total ${{ number_format($ps['total_due'], 2) }} · Pagado ${{ number_format($ps['total_paid'], 2) }} · Saldo ${{ number_format($ps['balance'], 2) }}
                        </p>
                    @endif
                </div>
                <button type="button" wire:click="$set('showPaymentsModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>

            <div class="space-y-4 px-6 py-5">
                @if ($activePaymentEntry && $activePaymentEntry->payments->isNotEmpty())
                    <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($activePaymentEntry->payments as $payment)
                            @php $payUrl = $payment->referenceUrl(); @endphp
                            <div class="flex items-center justify-between gap-2 px-3 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800">
                                        {{ $payment->payment_date->format('d/m/Y') }} ·
                                        {{ \App\Modules\Payroll\Enums\PayrollPaymentMethod::tryFrom($payment->method)?->label() ?? $payment->method }}
                                    </p>
                                    @if ($payment->notes || $payment->reference)
                                        <p class="text-slate-400">
                                            {{ $payment->notes }}
                                            @if ($payUrl)
                                                <a href="{{ $payUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-600 hover:underline">Ver enlace ↗</a>
                                            @elseif ($payment->reference)
                                                · {{ $payment->reference }}
                                            @endif
                                        </p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span class="font-bold text-emerald-700">${{ number_format($payment->amount, 2) }}</span>
                                    @unless ($isClosed)
                                        <button type="button" wire:click="deletePayment({{ $payment->id }})" wire:confirm="¿Eliminar este pago?" class="text-rose-500 hover:text-rose-700">✕</button>
                                    @endunless
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="rounded-lg bg-slate-50 py-4 text-center text-xs text-slate-400">Aún no se han registrado pagos para esta semana.</p>
                @endif

                @unless ($isClosed)
                    <form wire:submit="addPayment" class="space-y-3 border-t border-slate-100 pt-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Registrar nuevo pago / abono</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Fecha real de pago</label>
                                <input type="date" wire:model="payDate" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                                @error('payDate') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Método</label>
                                <select wire:model="payMethod" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none">
                                    @foreach ($methodCases as $method)
                                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Monto ($)</label>
                            <input type="number" step="0.01" min="0.01" wire:model="payAmount" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('payAmount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <input type="text" wire:model="payReference" placeholder="Cheque #, link (opcional)" class="rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            <input type="text" wire:model="payNotes" placeholder="Nota (opcional)" class="rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="$set('showPaymentsModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cerrar</button>
                            <button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Registrar pago</button>
                        </div>
                    </form>
                @endunless
            </div>
        </div>
    </flux:modal>

    {{-- MODAL: Editar sueldo base / nota de fila / extra previo --}}
    <flux:modal wire:model="showEntryModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">Editar resumen — {{ $editingEntryWorkerName }}</h2>
                <button type="button" wire:click="$set('showEntryModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveEntryDetails">
                <div class="space-y-3 px-6 py-5">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Sueldo base semanal ($)</label>
                        <input type="number" step="0.01" min="0" wire:model="entryBasePay" placeholder="Vacío si es variable por día" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('entryBasePay') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Extra fijo / previo ($) <span class="font-normal text-slate-400">(opcional)</span></label>
                        <input type="number" step="0.01" min="0" wire:model="entryLegacyExtraAmount" placeholder="0.00" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nota del extra</label>
                        <input type="text" wire:model="entryLegacyExtraNotes" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nota general de pago</label>
                        <input type="text" wire:model="entryPaymentNotes" placeholder="Observación visible en la semana" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showEntryModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
