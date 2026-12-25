@php
    $overview = $this->overview;
    $summary = $overview['summary'];
    $rows = $overview['rows'];
    $methodCases = \App\Modules\Payroll\Enums\PayrollPaymentMethod::cases();
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Por pagar</flux:heading>
            <p class="mt-0.5 text-sm text-slate-500">Saldos pendientes acumulados por trabajador, sin importar en qué semana se trabajaron.</p>
        </div>
        <a
            href="{{ route('payroll.weeks') }}"
            wire:navigate
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
        >
            Ir a Semanas
        </a>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-rose-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total por pagar hoy</p>
            <p class="mt-2 text-2xl font-bold text-rose-600 sm:text-3xl">${{ number_format($summary['total_owed'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">Suma de saldos pendientes</p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Trabajadores con saldo</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['workers_owed'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Por liquidar</p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-slate-700 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Semanas con deuda</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['weeks_owed'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Entradas sin liquidar</p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-sky-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Recibos pendientes</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['pending_receipts'] }}</p>
            @if ($summary['total_advance'] > 0)
                <p class="mt-1 text-xs text-sky-700">Adelantos: ${{ number_format($summary['total_advance'], 2) }}</p>
            @else
                <p class="mt-1 text-xs text-slate-400">Gastos por comprobar</p>
            @endif
        </div>
    </div>

    {{-- Filtros --}}
    <div class="flex flex-wrap gap-1.5">
        @foreach ([
            'owed' => 'Con saldo pendiente',
            'advance' => 'Adelantos a favor',
            'all' => 'Todos',
        ] as $val => $lbl)
            <button
                type="button"
                wire:click="$set('filter', '{{ $val }}')"
                class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors
                    {{ $filter === $val ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900' }}"
            >{{ $lbl }}</button>
        @endforeach
    </div>

    {{-- Tabla de saldos por trabajador --}}
    @if (empty($rows))
        <div class="rounded-xl border border-dashed border-slate-300 bg-white py-16 text-center">
            <svg class="mx-auto h-12 w-12 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="mt-3 font-semibold text-slate-700">
                {{ $filter === 'owed' ? '¡Todo al día! No hay pagos pendientes.' : 'No hay registros para este filtro.' }}
            </p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($rows as $row)
                @php
                    $worker = $row['worker'];
                    $balance = $row['balance'];
                    $unpaidWeeks = array_filter($row['weeks'], fn ($w) => $w['summary']['balance'] > 0 || $w['summary']['pending_receipts'] > 0);
                @endphp

                <div wire:key="payable-{{ $worker->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 bg-slate-50 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('payroll.workers.show', $worker) }}" wire:navigate class="text-lg font-bold text-slate-900 hover:text-amber-600">
                                    {{ $worker->name }}
                                </a>
                                @if ($row['pending_receipts'] > 0)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                        {{ $row['pending_receipts'] }} recibo{{ $row['pending_receipts'] !== 1 ? 's' : '' }} pendiente{{ $row['pending_receipts'] !== 1 ? 's' : '' }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Generado: ${{ number_format($row['total_due'], 2) }} · Pagado: ${{ number_format($row['total_paid'], 2) }}
                            </p>
                        </div>

                        <div class="text-right">
                            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-400">
                                {{ $balance > 0 ? 'Se le debe' : ($balance < 0 ? 'Adelanto a favor' : 'Al día') }}
                            </p>
                            <p class="text-2xl font-bold {{ $balance > 0 ? 'text-rose-600' : ($balance < 0 ? 'text-sky-700' : 'text-emerald-700') }}">
                                ${{ number_format(abs($balance), 2) }}
                            </p>
                        </div>

                        <a
                            href="{{ route('payroll.workers.show', $worker) }}"
                            wire:navigate
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800"
                        >
                            Ver cuenta
                        </a>
                    </div>

                    @if (! empty($unpaidWeeks))
                        <div class="divide-y divide-slate-100">
                            @foreach ($unpaidWeeks as $item)
                                @php
                                    $week = $item['week'];
                                    $entry = $item['entry'];
                                    $s = $item['summary'];
                                @endphp
                                <div class="flex flex-wrap items-center gap-3 px-5 py-3 text-sm hover:bg-slate-50">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('payroll.weeks.show', $week) }}" wire:navigate class="font-semibold text-slate-800 hover:text-amber-600">
                                            Semana {{ $week->formattedRange() }}
                                        </a>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $s['status']->badgeClasses() }}">{{ $s['status']->label() }}</span>
                                            <span>Total ${{ number_format($s['total_due'], 2) }}</span>
                                            @if ($s['total_paid'] > 0)
                                                <span>· Pagado ${{ number_format($s['total_paid'], 2) }}</span>
                                            @endif
                                            @if ($s['pending_receipts'] > 0)
                                                <span class="font-medium text-amber-700">· {{ $s['pending_receipts'] }} recibo(s) pendiente(s)</span>
                                            @endif
                                            @if ($week->is_closed)
                                                <span class="font-medium text-slate-400">· Cerrada</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($s['balance'] > 0)
                                        <span class="font-bold text-rose-600">${{ number_format($s['balance'], 2) }}</span>
                                    @endif

                                    <div class="flex items-center gap-1.5">
                                        @if ($s['balance'] > 0 && ! $week->is_closed)
                                            <button
                                                type="button"
                                                wire:click="openPayModal({{ $entry->id }}, '{{ addslashes($worker->name) }}', '{{ addslashes($week->formattedRange()) }}', {{ $s['balance'] }})"
                                                class="rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition-colors hover:bg-emerald-700"
                                            >
                                                Pagar / Abonar
                                            </button>
                                        @endif
                                        <a
                                            href="{{ route('payroll.weeks.show', $week) }}"
                                            wire:navigate
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                                        >
                                            Ver semana
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal rápido: Registrar pago --}}
    <flux:modal wire:model="showPayModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-white">Registrar pago</h2>
                    <p class="text-xs text-slate-300">{{ $payWorkerName }} · {{ $payWeekLabel }}</p>
                </div>
                <button type="button" wire:click="$set('showPayModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="submitPayment">
                <div class="space-y-3 px-6 py-5">
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        Saldo pendiente de esta semana: <strong class="text-rose-600">${{ number_format($payBalance, 2) }}</strong>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fecha del pago <span class="text-red-400">*</span></label>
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
                        <label class="mb-1 block text-xs font-medium text-slate-700">Monto pagado <span class="text-red-400">*</span></label>
                        <input type="number" step="0.01" min="0.01" wire:model="payAmount" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('payAmount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link (opcional)</label>
                        <input type="text" wire:model="payReference" placeholder="Ej. Cheque #12 o https://…" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <input type="text" wire:model="payNotes" placeholder="Ej. Liquidación semanal" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showPayModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Confirmar pago</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
