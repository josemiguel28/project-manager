@php
    $statement = $this->statement;
    $worker = $statement['worker'];
    $balance = $statement['balance'];
    $methodCases = \App\Modules\Payroll\Enums\PayrollPaymentMethod::cases();
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-3.5">
        <a
            href="{{ route('payroll.workers') }}"
            wire:navigate
            aria-label="Volver a trabajadores"
            class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 shadow-[0_1px_2px_0_rgba(15,23,42,0.02)] transition-colors hover:border-slate-300 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-slate-900"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ $worker->name }}</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $worker->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $worker->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}" aria-hidden="true"></span>
                    {{ $worker->is_active ? 'Activo' : 'Inactivo' }}
                </span>
            </div>
            <p class="mt-0.5 text-sm text-slate-500">
                @if ($worker->base_weekly_pay !== null)
                    Sueldo base semanal: <strong class="font-medium tabular-nums text-slate-700">${{ number_format($worker->base_weekly_pay, 2) }}</strong>
                @else
                    Pago variable por día / actividad
                @endif
            </p>
        </div>

        <a
            href="{{ route('payroll.pending') }}"
            wire:navigate
            class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
        >
            Ver Por pagar
        </a>
    </div>

    {{-- KPIs --}}
    <section aria-label="Resumen de cuenta del trabajador" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.kpi-card
            label="Total generado"
            :value="'$'.number_format($statement['total_due'], 2)"
            hint="Histórico acumulado"
            tone="neutral"
        />

        <x-ui.kpi-card
            label="Total pagado"
            :value="'$'.number_format($statement['total_paid'], 2)"
            hint="Pagos registrados"
            tone="emerald"
        />

        <x-ui.kpi-card
            :label="$balance > 0 ? 'Saldo pendiente' : ($balance < 0 ? 'Adelanto a favor' : 'Al día')"
            :value="'$'.number_format(abs($balance), 2)"
            :hint="$balance > 0 ? 'Por liquidar' : ($balance < 0 ? 'Pagado de más' : 'Sin saldo pendiente')"
            :tone="$balance > 0 ? 'rose' : ($balance < 0 ? 'sky' : 'emerald')"
        />

        <x-ui.kpi-card
            label="Recibos pendientes"
            :value="$statement['pending_receipts']"
            hint="Gastos por comprobar"
            tone="amber"
        />
    </section>

    {{-- Historial semanal --}}
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
        <div class="border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-semibold text-slate-900">Estado de cuenta por semana</h2>
        </div>

        @if (empty($statement['weeks']))
            <x-ui.empty-state
                title="Sin semanas registradas"
                description="Este trabajador aparecerá aquí cuando se incluya en una semana."
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.empty-state>
        @else
            <div tabindex="0" role="region" aria-labelledby="worker-statement-caption" class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <caption id="worker-statement-caption" class="sr-only">Estado de cuenta semanal de {{ $worker->name }}</caption>
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80">
                            <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Semana</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Generado</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Pagado</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Saldo</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Estado</th>
                            <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($statement['weeks'] as $item)
                            @php
                                $week = $item['week'];
                                $entry = $item['entry'];
                                $s = $item['summary'];
                            @endphp
                            <tr wire:key="statement-week-{{ $entry->id }}" class="transition-colors hover:bg-slate-50/70">
                                <td class="py-3.5 pl-5 pr-3">
                                    <a href="{{ route('payroll.weeks.show', $week) }}" wire:navigate class="font-medium text-slate-900 hover:text-amber-700">
                                        {{ $week->formattedRange() }}
                                    </a>
                                    @if ($s['pending_receipts'] > 0)
                                        <p class="mt-0.5 text-xs font-medium text-amber-700">{{ $s['pending_receipts'] }} {{ $s['pending_receipts'] === 1 ? 'recibo pendiente' : 'recibos pendientes' }}</p>
                                    @endif
                                    @if ($entry->payment_notes)
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $entry->payment_notes }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums text-slate-700">${{ number_format($s['total_due'], 2) }}</td>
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
                                    <div class="inline-flex items-center gap-2">
                                        @if ($s['balance'] > 0 && ! $week->is_closed)
                                            <button
                                                type="button"
                                                wire:click="openPayModal({{ $entry->id }}, '{{ addslashes($week->formattedRange()) }}', {{ $s['balance'] }})"
                                                class="rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white transition-colors hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-slate-900"
                                            >
                                                Pagar<span class="sr-only"> semana {{ $week->formattedRange() }}</span>
                                            </button>
                                        @endif
                                        <a href="{{ route('payroll.weeks.show', $week) }}" wire:navigate class="text-xs font-medium text-slate-600 hover:text-amber-700 hover:underline">
                                            Abrir<span class="sr-only"> semana {{ $week->formattedRange() }}</span> →
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal pago --}}
    <flux:modal wire:model="showPayModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="min-w-0">
                    <h2 id="worker-pay-modal-title" class="text-base font-semibold text-slate-900">Registrar pago</h2>
                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $worker->name }} · {{ $payWeekLabel }}</p>
                </div>
                <button type="button" wire:click="$set('showPayModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="submitPayment" aria-labelledby="worker-pay-modal-title">
                <div class="space-y-3.5 px-6 py-5">
                    <div class="flex items-center justify-between rounded-lg border border-slate-200/70 bg-slate-50/80 px-3.5 py-2.5 text-xs">
                        <span class="text-slate-500">Saldo pendiente de esta semana</span>
                        <span class="font-semibold tabular-nums text-rose-600">${{ number_format($payBalance, 2) }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label for="st-pay-date" class="mb-1 block text-xs font-medium text-slate-700">Fecha <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <input
                                id="st-pay-date"
                                type="date"
                                wire:model="payDate"
                                required
                                aria-invalid="{{ $errors->has('payDate') ? 'true' : 'false' }}"
                                @error('payDate') aria-describedby="st-pay-date-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none {{ $errors->has('payDate') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('payDate') <p id="st-pay-date-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="st-pay-method" class="mb-1 block text-xs font-medium text-slate-700">Método</label>
                            <select
                                id="st-pay-method"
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
                        <label for="st-pay-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input
                            id="st-pay-amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            wire:model="payAmount"
                            required
                            aria-invalid="{{ $errors->has('payAmount') ? 'true' : 'false' }}"
                            @error('payAmount') aria-describedby="st-pay-amount-error" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none {{ $errors->has('payAmount') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                        />
                        @error('payAmount') <p id="st-pay-amount-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="st-pay-ref" class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link (opcional)</label>
                        <input id="st-pay-ref" type="text" wire:model="payReference" placeholder="Ej. Cheque #12 o https://…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="st-pay-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <input id="st-pay-notes" type="text" wire:model="payNotes" placeholder="Ej. Liquidación semanal" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none"/>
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
