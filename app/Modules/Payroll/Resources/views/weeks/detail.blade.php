<div class="space-y-5">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-4">
        <a
            href="{{ route('payroll.weeks') }}"
            wire:navigate
            class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700"
            title="Volver a semanas"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-3">
                <flux:heading size="xl">Semana del {{ $this->week->formattedRange() }}</flux:heading>
                <span
                    x-data="{ saved: false, timeout: null }"
                    x-on:week-entry-saved.window="saved = true; clearTimeout(timeout); timeout = setTimeout(() => saved = false, 1800)"
                    class="inline-flex items-center gap-1.5 text-xs font-medium"
                >
                    <span wire:loading class="text-amber-600">Guardando…</span>
                    <span x-show="saved" x-cloak wire:loading.remove class="text-emerald-600">Guardado</span>
                </span>
            </div>
            <form wire:submit="updateWeekNotes" class="flex max-w-xl items-center gap-2">
                <input
                    type="text"
                    wire:model="weekNotes"
                    placeholder="Notas de la semana (opcional)…"
                    class="flex-1 rounded-md border border-slate-200 bg-white px-2.5 py-1 text-sm text-slate-700 placeholder-slate-300 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
                />
                <button
                    type="submit"
                    class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50"
                >
                    Guardar nota
                </button>
            </form>
            @error('weekNotes')
                <p class="text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>
        <button
            type="button"
            wire:click="deleteWeek"
            wire:confirm="¿Eliminar esta semana? Se borrarán todos los pagos y asignaciones."
            class="inline-flex items-center gap-1.5 rounded-md border border-rose-200 bg-white px-3 py-1.5 text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
            Eliminar semana
        </button>
    </div>

    @if ($this->availableWorkers->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2 rounded-lg border border-dashed border-slate-300 bg-white px-4 py-2.5">
            <span class="text-xs font-medium text-slate-500">Agregar trabajador faltante:</span>
            <select
                wire:model="selectedWorkerToAdd"
                class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
            >
                <option value="">Seleccionar trabajador…</option>
                @foreach ($this->availableWorkers as $worker)
                    <option value="{{ $worker->id }}">{{ $worker->name }}</option>
                @endforeach
            </select>
            <button
                type="button"
                wire:click="addWorker"
                class="rounded-md bg-amber-500 px-3 py-1 text-xs font-bold text-slate-900 transition-colors hover:bg-amber-600"
            >
                Agregar
            </button>
        </div>
    @endif

    {{-- Divider: Asignaciones del día --}}
    <div class="flex items-center py-1">
        <div class="grow border-t border-slate-200"></div>
        <span class="mx-4 shrink-0 text-[10px] font-semibold uppercase tracking-widest text-slate-500">Asignaciones del día</span>
        <div class="grow border-t border-slate-200"></div>
    </div>

    {{-- Cards de asignaciones diarias --}}
    @if (count($entries) > 0)
        @php
            $dayAbbr = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        @endphp
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($entries as $entryId => $entry)
                <div wire:key="card-{{ $entryId }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50 px-4 py-2.5">
                        <p class="font-semibold text-slate-800">{{ $entry['worker_name'] }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 p-4 lg:grid-cols-4">
                        @foreach ($this->weekDays as $day)
                            @php $dateKey = $day->format('Y_m_d'); @endphp
                            <div wire:key="day-{{ $entryId }}-{{ $dateKey }}">
                                <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                    {{ $dayAbbr[$day->dayOfWeek] }} {{ $day->day }}
                                </span>
                                <textarea
                                    wire:model.live.debounce.500ms="assignments.{{ $entryId }}.{{ $dateKey }}"
                                    placeholder="Sin asignación"
                                    rows="2"
                                    x-data="{ resize() { $el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'; } }"
                                    x-init="resize()"
                                    @input="resize()"
                                    class="w-full resize-none rounded-md border py-1.5 px-2 text-sm text-slate-800 placeholder-slate-300 focus:border-amber-300 focus:outline-none focus:ring-1 focus:ring-amber-200 {{ ! empty($assignments[$entryId][$dateKey] ?? '') ? 'border-amber-300 bg-white' : 'border-slate-200 bg-slate-50' }}"
                                ></textarea>
                                @error("assignments.{$entryId}.{$dateKey}")
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Divider: Pagos de la semana --}}
    <div class="flex items-center py-1">
        <div class="grow border-t border-slate-200"></div>
        <span class="mx-4 shrink-0 text-[10px] font-semibold uppercase tracking-widest text-slate-500">Pagos de la semana</span>
        <div class="grow border-t border-slate-200"></div>
    </div>

    {{-- Tabla de pagos --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">

                <thead>
                    <tr class="bg-slate-900">
                        <th class="py-3.5 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Trabajador</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Pago base</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Extra $</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Categorías / Nota</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Total</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Estado</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Nota de pago</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Fecha de pago</th>
                        <th class="px-3 py-3.5"></th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @php
                        $totals = $this->totals;
                        $categoryOptions = \App\Modules\Payroll\Enums\ExpenseCategory::values();
                        $statusCases = \App\Modules\Payroll\Enums\PaymentStatus::cases();
                    @endphp

                    @forelse ($entries as $entryId => $entry)
                        @php
                            $basePay = $entry['base_pay'] !== '' ? (float) $entry['base_pay'] : null;
                            $extraAmount = $entry['extra_amount'] !== '' ? (float) $entry['extra_amount'] : null;
                            $rowTotal = ($basePay !== null || $extraAmount !== null)
                                ? ($basePay ?? 0) + ($extraAmount ?? 0)
                                : null;
                            $selectedCategories = $entry['extra_categories'] ?? [];
                            $statusEnum = \App\Modules\Payroll\Enums\PaymentStatus::from($entry['payment_status']);
                        @endphp

                        <tr wire:key="entry-{{ $entryId }}" class="{{ $statusEnum->rowClasses() }} transition-colors">

                            <td class="relative whitespace-nowrap py-3 pl-5 pr-3">
                                <span class="absolute inset-y-0 left-0 w-0.75 {{ $statusEnum->indicatorClasses() }}"></span>
                                <span class="font-semibold text-slate-800">{{ $entry['worker_name'] }}</span>
                                @error("entries.{$entryId}")
                                    <p class="mt-1 text-[11px] font-normal text-rose-500">{{ $message }}</p>
                                @enderror
                            </td>

                            <td class="whitespace-nowrap px-3 py-3">
                                <div class="relative">
                                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-xs text-slate-400">$</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        wire:model.live.debounce.500ms="entries.{{ $entryId }}.base_pay"
                                        placeholder="0.00"
                                        class="w-24 rounded-md border border-slate-200 bg-white py-1.5 pl-5 pr-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
                                    />
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-3 py-3">
                                <div class="relative">
                                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-xs text-slate-400">$</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        wire:model.live.debounce.500ms="entries.{{ $entryId }}.extra_amount"
                                        placeholder="0.00"
                                        class="w-24 rounded-md border border-slate-200 bg-white py-1.5 pl-5 pr-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
                                    />
                                </div>
                            </td>

                            <td class="px-3 py-3" style="min-width: 220px;">
                                <div class="mb-2 flex flex-wrap gap-1">
                                    @foreach ($categoryOptions as $cat)
                                        <button
                                            type="button"
                                            wire:click="toggleCategory({{ $entryId }}, '{{ $cat }}')"
                                            class="rounded-full border px-2 py-0.5 text-xs transition-colors
                                                {{ in_array($cat, $selectedCategories, true)
                                                    ? 'border-amber-400 bg-amber-500 font-semibold text-slate-900'
                                                    : 'border-slate-200 bg-slate-100 font-medium text-slate-600' }}"
                                        >{{ $cat }}</button>
                                    @endforeach
                                </div>
                                <input
                                    type="text"
                                    wire:model.live.debounce.500ms="entries.{{ $entryId }}.extra_free_note"
                                    placeholder="Nota adicional..."
                                    class="w-full rounded-md border border-slate-200 bg-white py-1 px-2 text-xs text-slate-700 placeholder-slate-300 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
                                />
                            </td>

                            <td class="whitespace-nowrap px-3 py-3 font-semibold">
                                @if ($rowTotal !== null)
                                    <span class="text-slate-900">${{ number_format($rowTotal, 2) }}</span>
                                @else
                                    <span class="text-slate-300">–</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-3">
                                <select
                                    wire:model.live="entries.{{ $entryId }}.payment_status"
                                    class="rounded-md border py-1.5 px-2 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-amber-200 {{ $statusEnum->selectClasses() }}"
                                >
                                    @foreach ($statusCases as $statusCase)
                                        <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                                    @endforeach
                                </select>
                            </td>

                            <td class="px-3 py-3" style="min-width: 140px;">
                                <input
                                    type="text"
                                    wire:model.live.debounce.500ms="entries.{{ $entryId }}.payment_notes"
                                    placeholder="ej. recibos pendientes…"
                                    class="w-full rounded-md border border-slate-200 bg-white py-1.5 px-2.5 text-sm text-slate-800 placeholder-slate-300 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
                                />
                            </td>

                            <td class="whitespace-nowrap px-3 py-3">
                                @if ($entry['payment_status'] !== 'pending')
                                    <input
                                        type="date"
                                        wire:model.live="entries.{{ $entryId }}.paid_at"
                                        class="rounded-md border border-slate-200 bg-white py-1.5 px-2.5 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-200"
                                    />
                                @else
                                    <span class="text-slate-300">–</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-3">
                                <button
                                    type="button"
                                    wire:click="removeWorker({{ $entryId }})"
                                    wire:confirm="¿Quitar a {{ $entry['worker_name'] }} de esta semana?"
                                    class="rounded-md border border-slate-200 bg-white p-1.5 text-slate-400 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-500"
                                    title="Quitar trabajador"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-16 text-center text-slate-400">
                                No hay trabajadores en esta semana.
                            </td>
                        </tr>
                    @endforelse

                    {{-- Fila de totales --}}
                    @if ($totals['total_count'] > 0)
                        <tr class="border-t-2 border-slate-200 bg-slate-50">
                            <td class="whitespace-nowrap py-3 pl-5 pr-3 text-xs text-slate-400">
                                {{ $totals['paid_count'] }} de {{ $totals['total_count'] }} pagado{{ $totals['paid_count'] !== 1 ? 's' : '' }}
                            </td>
                            <td class="px-3 py-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Sueldos</p>
                                <p class="text-sm font-semibold text-slate-700">${{ number_format($totals['base_total'], 2) }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Gastos</p>
                                <p class="text-sm font-semibold text-amber-600">${{ number_format($totals['extra_total'], 2) }}</p>
                            </td>
                            <td class="px-3 py-3"></td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Gran Total</p>
                                <p class="text-base font-bold text-slate-900">${{ number_format($totals['grand_total'], 2) }}</p>
                            </td>
                            <td colspan="4" class="px-3 py-3"></td>
                        </tr>
                    @endif

                </tbody>

            </table>
        </div>
    </div>

</div>
