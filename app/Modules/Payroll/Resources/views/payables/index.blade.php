@php
    $overview = $this->overview;
    $summary = $overview['summary'];
    $rows = $overview['rows'];
    $methodCases = \App\Modules\Payroll\Enums\PayrollPaymentMethod::cases();
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <x-ui.page-header
        title="Por pagar"
        subtitle="Saldos pendientes acumulados por trabajador, sin importar en qué semana se trabajaron."
    >
        <x-slot:actions>
            <a
                href="{{ route('payroll.weeks') }}"
                wire:navigate
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 shadow-[0_1px_2px_0_rgba(15,23,42,0.02)] transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
            >
                Ir a Semanas
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- KPIs --}}
    <section aria-label="Resumen por pagar" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.kpi-card
            label="Total por pagar hoy"
            :value="'$'.number_format($summary['total_owed'], 2)"
            hint="Suma de saldos pendientes"
            :tone="$summary['total_owed'] > 0 ? 'rose' : 'emerald'"
        />

        <x-ui.kpi-card
            label="Trabajadores con saldo"
            :value="$summary['workers_owed']"
            hint="Por liquidar"
            tone="amber"
        />

        <x-ui.kpi-card
            label="Semanas con deuda"
            :value="$summary['weeks_owed']"
            hint="Entradas sin liquidar"
            tone="neutral"
        />

        <x-ui.kpi-card
            label="Recibos pendientes"
            :value="$summary['pending_receipts']"
            :hint="$summary['total_advance'] > 0 ? 'Adelantos: $'.number_format($summary['total_advance'], 2) : 'Gastos por comprobar'"
            tone="sky"
        />
    </section>

    {{-- Filtros segmentados --}}
    <div class="inline-flex flex-wrap gap-0.5 rounded-lg border border-slate-200/80 bg-slate-100/80 p-1" role="group" aria-label="Filtrar saldos">
        @foreach ([
            'owed' => 'Con saldo pendiente',
            'advance' => 'Adelantos a favor',
            'all' => 'Todos',
        ] as $val => $lbl)
            <button
                type="button"
                wire:click="$set('filter', '{{ $val }}')"
                aria-pressed="{{ $filter === $val ? 'true' : 'false' }}"
                class="rounded-md px-3 py-1 text-xs font-medium transition-all focus-visible:outline-2 focus-visible:outline-slate-900
                    {{ $filter === $val ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
            >{{ $lbl }}</button>
        @endforeach
    </div>

    {{-- Lista de saldos por trabajador --}}
    @if (empty($rows))
        <div class="rounded-xl border border-dashed border-slate-200 bg-white">
            <x-ui.empty-state
                :title="$filter === 'owed' ? 'Todo al día' : 'No hay registros'"
                :description="$filter === 'owed' ? 'No hay pagos pendientes con trabajadores en este momento.' : 'No se encontraron trabajadores para el filtro seleccionado.'"
            >
                <x-slot:icon>
                    <svg class="h-5 w-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.empty-state>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($rows as $row)
                @php
                    $worker = $row['worker'];
                    $balance = $row['balance'];
                    $unpaidWeeks = array_filter($row['weeks'], fn ($w) => $w['summary']['balance'] > 0 || $w['summary']['pending_receipts'] > 0);
                @endphp

                <article
                    wire:key="payable-{{ $worker->id }}"
                    class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]"
                >
                    <div class="flex flex-wrap items-center gap-4 px-5 py-4 {{ ! empty($unpaidWeeks) ? 'border-b border-slate-100' : '' }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-semibold text-slate-900">
                                    <a href="{{ route('payroll.workers.show', $worker) }}" wire:navigate class="hover:text-amber-700">
                                        {{ $worker->name }}
                                    </a>
                                </h2>
                                @if ($row['pending_receipts'] > 0)
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-800">
                                        {{ $row['pending_receipts'] }} {{ $row['pending_receipts'] === 1 ? 'recibo pendiente' : 'recibos pendientes' }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs tabular-nums text-slate-400">
                                Generado: ${{ number_format($row['total_due'], 2) }} · Pagado: ${{ number_format($row['total_paid'], 2) }}
                            </p>
                        </div>

                        <div class="text-right">
                            <p class="text-[11px] text-slate-400">
                                {{ $balance > 0 ? 'Se le debe' : ($balance < 0 ? 'Adelanto a favor' : 'Al día') }}
                            </p>
                            <p class="text-lg font-semibold tracking-tight tabular-nums {{ $balance > 0 ? 'text-rose-600' : ($balance < 0 ? 'text-sky-700' : 'text-emerald-700') }}">
                                ${{ number_format(abs($balance), 2) }}
                            </p>
                        </div>

                        <a
                            href="{{ route('payroll.workers.show', $worker) }}"
                            wire:navigate
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
                        >
                            Ver cuenta<span class="sr-only"> de {{ $worker->name }}</span>
                        </a>
                    </div>

                    @if (! empty($unpaidWeeks))
                        <ul class="divide-y divide-slate-100 bg-slate-50/30">
                            @foreach ($unpaidWeeks as $item)
                                @php
                                    $week = $item['week'];
                                    $entry = $item['entry'];
                                    $s = $item['summary'];
                                @endphp
                                <li class="flex flex-wrap items-center gap-3 px-5 py-3 text-sm transition-colors hover:bg-slate-50/90">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('payroll.weeks.show', $week) }}" wire:navigate class="text-xs font-medium text-slate-800 hover:text-amber-700">
                                            Semana {{ $week->formattedRange() }}
                                        </a>
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-medium {{ $s['status']->badgeClasses() }}">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $s['status']->dotClasses() }}" aria-hidden="true"></span>
                                                {{ $s['status']->label() }}
                                            </span>
                                            <span class="tabular-nums">Total ${{ number_format($s['total_due'], 2) }}</span>
                                            @if ($s['total_paid'] > 0)
                                                <span class="tabular-nums">· Pagado ${{ number_format($s['total_paid'], 2) }}</span>
                                            @endif
                                            @if ($s['pending_receipts'] > 0)
                                                <span class="font-medium text-amber-700">· {{ $s['pending_receipts'] }} {{ $s['pending_receipts'] === 1 ? 'recibo pendiente' : 'recibos pendientes' }}</span>
                                            @endif
                                            @if ($week->is_closed)
                                                <span class="text-slate-400">· Cerrada</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($s['balance'] > 0)
                                        <span class="text-sm font-semibold tabular-nums text-rose-600">${{ number_format($s['balance'], 2) }}</span>
                                    @endif

                                    <div class="flex items-center gap-1.5">
                                        @if ($s['balance'] > 0 && ! $week->is_closed)
                                            <button
                                                type="button"
                                                wire:click="openPayModal({{ $entry->id }}, '{{ addslashes($worker->name) }}', '{{ addslashes($week->formattedRange()) }}', {{ $s['balance'] }})"
                                                class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
                                            >
                                                Pagar / Abonar<span class="sr-only"> a {{ $worker->name }}, semana {{ $week->formattedRange() }}</span>
                                            </button>
                                        @endif
                                        <a
                                            href="{{ route('payroll.weeks.show', $week) }}"
                                            wire:navigate
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
                                        >
                                            Ver semana<span class="sr-only"> {{ $week->formattedRange() }}</span>
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        </div>
    @endif

    {{-- Modal rápido: Registrar pago --}}
    <flux:modal wire:model="showPayModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="min-w-0">
                    <h2 id="pay-modal-title" class="text-base font-semibold text-slate-900">Registrar pago</h2>
                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $payWorkerName }} · {{ $payWeekLabel }}</p>
                </div>
                <button
                    type="button"
                    wire:click="$set('showPayModal', false)"
                    aria-label="Cerrar modal"
                    class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                >✕</button>
            </div>
            <form wire:submit="submitPayment" aria-labelledby="pay-modal-title">
                <div class="space-y-3.5 px-6 py-5">
                    <div class="flex items-center justify-between rounded-lg border border-slate-200/70 bg-slate-50/80 px-3.5 py-2.5 text-xs">
                        <span class="text-slate-500">Saldo pendiente de esta semana</span>
                        <span class="font-semibold tabular-nums text-rose-600">${{ number_format($payBalance, 2) }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label for="pay-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha del pago <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <input
                                id="pay-date"
                                type="date"
                                wire:model="payDate"
                                required
                                aria-invalid="{{ $errors->has('payDate') ? 'true' : 'false' }}"
                                @error('payDate') aria-describedby="pay-date-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('payDate') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('payDate') <p id="pay-date-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="pay-method" class="mb-1 block text-xs font-medium text-slate-700">Método</label>
                            <select
                                id="pay-method"
                                wire:model="payMethod"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                            >
                                @foreach ($methodCases as $method)
                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="pay-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto pagado <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input
                            id="pay-amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            wire:model="payAmount"
                            required
                            aria-invalid="{{ $errors->has('payAmount') ? 'true' : 'false' }}"
                            @error('payAmount') aria-describedby="pay-amount-error" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('payAmount') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                        />
                        @error('payAmount') <p id="pay-amount-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="pay-reference" class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link (opcional)</label>
                        <input
                            id="pay-reference"
                            type="text"
                            wire:model="payReference"
                            placeholder="Ej. Cheque #12 o https://…"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        />
                    </div>
                    <div>
                        <label for="pay-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <input
                            id="pay-notes"
                            type="text"
                            wire:model="payNotes"
                            placeholder="Ej. Liquidación semanal"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showPayModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Confirmar pago</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
