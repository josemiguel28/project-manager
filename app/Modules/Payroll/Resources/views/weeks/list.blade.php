<div>
    @php
        $groups = $this->groupedWeeks;
        $currentMonthKey = now()->format('Y-m');
        $defaultOpen = array_key_exists($currentMonthKey, $groups) ? $currentMonthKey : array_key_first($groups);
    @endphp

    @if (empty($groups))
        <div class="rounded-xl border border-dashed border-slate-200 bg-white">
            <x-ui.empty-state
                title="No hay semanas registradas"
                description="Crea tu primera semana con el botón Nueva semana."
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.empty-state>
        </div>
    @else
        <div x-data="{ open: @js($defaultOpen) }" class="space-y-3">

            @foreach ($groups as $monthKey => $group)
                @php
                    $weekCount = count($group['weeks']);
                    $pendingCount = $group['pending_count'];
                    $monthTotal = $group['total_due'];
                    $monthBalance = $group['balance'];
                    $monthLabor = $group['labor_total'];
                    $monthExpenses = $group['expense_total'];
                    $monthLegacyExtra = $group['legacy_extra_total'];
                    $monthCategories = $group['expenses_by_category'];
                    $panelId = 'month-panel-'.$loop->index;
                @endphp

                <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
                    <h2 class="m-0">
                        <button
                            type="button"
                            x-on:click="open = (open === @js($monthKey)) ? null : @js($monthKey)"
                            :aria-expanded="open === @js($monthKey) ? 'true' : 'false'"
                            aria-controls="{{ $panelId }}"
                            class="flex w-full items-center gap-3.5 px-5 py-4 text-left transition-colors hover:bg-slate-50/70 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-slate-900"
                        >
                            <svg
                                :class="open === @js($monthKey) ? 'rotate-180' : ''"
                                class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900">{{ $group['label'] }}</span>
                                    @if ($pendingCount > 0)
                                        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-medium text-rose-700">
                                            {{ $pendingCount }} {{ $pendingCount === 1 ? 'saldo pendiente' : 'saldos pendientes' }}
                                        </span>
                                    @endif
                                    @if ($group['pending_receipts'] > 0)
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-800">
                                            {{ $group['pending_receipts'] }} {{ $group['pending_receipts'] === 1 ? 'recibo' : 'recibos' }}
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs tabular-nums">
                                    <span class="text-slate-400">{{ $weekCount }} {{ $weekCount === 1 ? 'semana' : 'semanas' }}</span>
                                    @if ($monthTotal > 0)
                                        <span class="text-slate-600">Total: <strong class="font-medium text-slate-800">${{ number_format($monthTotal, 2) }}</strong></span>
                                    @endif
                                    @if ($monthLabor > 0)
                                        <span class="text-slate-500">Mano de obra: ${{ number_format($monthLabor, 2) }}</span>
                                    @endif
                                    @if ($monthExpenses > 0)
                                        <span class="font-medium text-amber-700">Gastos: ${{ number_format($monthExpenses, 2) }}</span>
                                    @endif
                                    @if ($monthLegacyExtra > 0)
                                        <span class="text-slate-500">Extra previo: ${{ number_format($monthLegacyExtra, 2) }}</span>
                                    @endif
                                    @if ($monthBalance > 0)
                                        <span class="font-medium text-rose-600">Debe: ${{ number_format($monthBalance, 2) }}</span>
                                    @endif
                                </div>
                                @if (! empty($monthCategories))
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        @foreach ($monthCategories as $category => $amount)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50/70 px-2 py-0.5 text-[10px] font-medium tabular-nums text-amber-800">
                                                {{ $category }} <span class="text-amber-700/90">${{ number_format($amount, 2) }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </button>
                    </h2>

                    <ul
                        id="{{ $panelId }}"
                        x-show="open === @js($monthKey)"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-1"
                        class="divide-y divide-slate-100 border-t border-slate-100"
                    >
                        @foreach ($group['weeks'] as $item)
                            @php
                                $week = $item['week'];
                                $weekTotal = $item['total_due'];
                                $weekBalance = $item['balance'];
                                $weekLabor = $item['labor_total'];
                                $weekExpenses = $item['expense_total'];
                                $weekLegacyExtra = $item['legacy_extra_total'];
                                $weekCategories = $item['expenses_by_category'];
                                $paidCount = $item['paid_count'];
                                $totalWorkers = $item['worker_count'];
                            @endphp

                            <li wire:key="week-{{ $week->id }}" class="flex flex-wrap items-center gap-4 px-5 py-3.5 transition-colors hover:bg-slate-50/70">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $weekBalance > 0 ? 'bg-rose-500' : 'bg-emerald-500' }}" aria-hidden="true"></span>
                                        <a href="{{ route('payroll.weeks.show', $week) }}" wire:navigate class="text-sm font-medium text-slate-900 hover:text-amber-700">
                                            {{ $week->formattedRange(includeYear: false) }}
                                        </a>
                                        @if ($week->is_closed)
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">Cerrada</span>
                                        @endif
                                        @if ($item['pending_receipts'] > 0)
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-800">
                                                {{ $item['pending_receipts'] }} {{ $item['pending_receipts'] === 1 ? 'recibo' : 'recibos' }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 pl-3.5 text-xs text-slate-400">
                                        {{ $totalWorkers }} {{ $totalWorkers === 1 ? 'trabajador' : 'trabajadores' }}
                                        @if ($totalWorkers > 0)
                                            · {{ $paidCount }} {{ $paidCount === 1 ? 'pagado' : 'pagados' }}
                                        @endif
                                        @if ($week->notes)
                                            · <span class="italic">{{ $week->notes }}</span>
                                        @endif
                                    </p>
                                    @if ($weekLabor > 0 || $weekExpenses > 0 || $weekLegacyExtra > 0)
                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 pl-3.5 text-[11px] tabular-nums">
                                            @if ($weekLabor > 0)
                                                <span class="text-slate-500">Mano de obra ${{ number_format($weekLabor, 2) }}</span>
                                            @endif
                                            @if ($weekExpenses > 0)
                                                <span class="font-medium text-amber-700">Gastos ${{ number_format($weekExpenses, 2) }}</span>
                                            @endif
                                            @foreach ($weekCategories as $category => $amount)
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                                                    {{ $category }} ${{ number_format($amount, 2) }}
                                                </span>
                                            @endforeach
                                            @if ($weekLegacyExtra > 0)
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">
                                                    Extra previo ${{ number_format($weekLegacyExtra, 2) }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="shrink-0 text-right tabular-nums">
                                    @if ($weekTotal > 0)
                                        <p class="text-sm font-semibold text-slate-800">${{ number_format($weekTotal, 2) }}</p>
                                        @if ($weekBalance > 0)
                                            <p class="text-[11px] font-medium text-rose-600">Saldo: ${{ number_format($weekBalance, 2) }}</p>
                                        @elseif ($weekBalance < 0)
                                            <p class="text-[11px] font-medium text-sky-700">Adelanto: ${{ number_format(abs($weekBalance), 2) }}</p>
                                        @else
                                            <p class="text-[11px] font-medium text-emerald-700">Liquidada</p>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-300">–</span>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <a
                                        href="{{ route('payroll.weeks.show', $week) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
                                    >
                                        Ver detalle<span class="sr-only"> semana {{ $week->formattedRange(includeYear: false) }}</span>
                                        <svg class="h-3 w-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>

                                    <button
                                        type="button"
                                        wire:click="deleteWeek({{ $week->id }})"
                                        wire:confirm="¿Eliminar esta semana? Se borrarán todos los pagos y registros diarios."
                                        aria-label="Eliminar semana {{ $week->formattedRange(includeYear: false) }}"
                                        class="inline-flex items-center rounded-lg border border-slate-200 bg-white p-1.5 text-slate-400 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-2 focus-visible:outline-rose-600"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

        </div>
    @endif
</div>
