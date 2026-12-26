@php
    $statement = $this->statement;
    $worker = $statement['worker'];
    $balance = $statement['balance'];
    $methodCases = \App\Modules\Payroll\Enums\PayrollPaymentMethod::cases();
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-4">
        <a href="{{ route('payroll.workers') }}" wire:navigate class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900" title="Volver a trabajadores">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <flux:heading size="xl">{{ $worker->name }}</flux:heading>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $worker->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                    {{ $worker->is_active ? 'Activo' : 'Inactivo' }}
                </span>
            </div>
            <p class="mt-0.5 text-sm text-slate-500">
                @if ($worker->base_weekly_pay !== null)
                    Sueldo base semanal: <strong>${{ number_format($worker->base_weekly_pay, 2) }}</strong>
                @else
                    Pago variable por día / actividad
                @endif
            </p>
        </div>
        <a href="{{ route('payroll.pending') }}" wire:navigate class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Ver Por pagar
        </a>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-slate-700 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total generado</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">${{ number_format($statement['total_due'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total pagado</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">${{ number_format($statement['total_paid'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 {{ $balance > 0 ? 'border-l-rose-500' : ($balance < 0 ? 'border-l-sky-500' : 'border-l-emerald-500') }} bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">
                {{ $balance > 0 ? 'Saldo pendiente' : ($balance < 0 ? 'Adelanto a favor' : 'Al día') }}
            </p>
            <p class="mt-2 text-2xl font-bold {{ $balance > 0 ? 'text-rose-600' : ($balance < 0 ? 'text-sky-700' : 'text-emerald-700') }}">
                ${{ number_format(abs($balance), 2) }}
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Recibos pendientes</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $statement['pending_receipts'] }}</p>
        </div>
    </div>

    {{-- Historial semanal --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-bold text-slate-800">Estado de cuenta por semana</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-slate-900">
                        <th class="py-3 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Semana</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Generado</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Pagado</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Saldo</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Estado</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($statement['weeks'] as $item)
                        @php
                            $week = $item['week'];
                            $entry = $item['entry'];
                            $s = $item['summary'];
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 pl-5 pr-3">
                                <a href="{{ route('payroll.weeks.show', $week) }}" wire:navigate class="font-semibold text-slate-800 hover:text-amber-600">
                                    {{ $week->formattedRange() }}
                                </a>
                                @if ($s['pending_receipts'] > 0)
                                    <p class="text-xs font-medium text-amber-700">{{ $s['pending_receipts'] }} recibo(s) pendiente(s)</p>
                                @endif
                                @if ($entry->payment_notes)
                                    <p class="text-xs text-slate-400">{{ $entry->payment_notes }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right text-slate-700">${{ number_format($s['total_due'], 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-emerald-700">${{ number_format($s['total_paid'], 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-bold {{ $s['balance'] > 0 ? 'text-rose-600' : ($s['balance'] < 0 ? 'text-sky-700' : 'text-slate-400') }}">
                                ${{ number_format($s['balance'], 2) }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $s['status']->badgeClasses() }}">
                                    {{ $s['status']->label() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($s['balance'] > 0 && ! $week->is_closed)
                                        <button
                                            type="button"
                                            wire:click="openPayModal({{ $entry->id }}, '{{ addslashes($week->formattedRange()) }}', {{ $s['balance'] }})"
                                            class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700"
                                        >Pagar</button>
                                    @endif
                                    <a href="{{ route('payroll.weeks.show', $week) }}" wire:navigate class="text-xs font-semibold text-amber-600 hover:underline">Abrir →</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-400">Este trabajador aún no tiene semanas registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal pago --}}
    <flux:modal wire:model="showPayModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-white">Registrar pago</h2>
                    <p class="text-xs text-slate-300">{{ $worker->name }} · {{ $payWeekLabel }}</p>
                </div>
                <button type="button" wire:click="$set('showPayModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="submitPayment">
                <div class="space-y-3 px-6 py-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Fecha</label>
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
                        <label class="mb-1 block text-xs font-medium text-slate-700">Monto</label>
                        <input type="number" step="0.01" min="0.01" wire:model="payAmount" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        @error('payAmount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Referencia / Link</label>
                        <input type="text" wire:model="payReference" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <input type="text" wire:model="payNotes" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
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
