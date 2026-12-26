<div>
    @php
        $groups = $this->groupedWeeks;
        $currentMonthKey = now()->format('Y-m');
        $defaultOpen = array_key_exists($currentMonthKey, $groups) ? $currentMonthKey : array_key_first($groups);
    @endphp

    @if (empty($groups))
        <div class="flex flex-col items-center justify-center py-20 text-center">
            <svg class="h-14 w-14 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <p class="mt-4 font-semibold text-slate-500">No hay semanas registradas</p>
            <p class="mt-1 text-sm text-slate-400">Crea una nueva semana con el botón superior</p>
        </div>
    @else
        <div x-data="{ open: @js($defaultOpen) }" class="space-y-3">

            @foreach ($groups as $monthKey => $group)
                @php
                    $weekCount = count($group['weeks']);
                    $pendingCount = $group['pending_count'];
                    $monthTotal = $group['total_due'];
                    $monthBalance = $group['balance'];
                @endphp

                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <button
                        type="button"
                        x-on:click="open = (open === @js($monthKey)) ? null : @js($monthKey)"
                        class="flex w-full items-center gap-4 px-5 py-4 text-left transition-colors hover:bg-slate-50"
                    >
                        <svg
                            :class="open === @js($monthKey) ? 'rotate-180' : ''"
                            class="h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>

                        <div class="flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-lg font-bold text-slate-900">{{ $group['label'] }}</span>
                                @if ($pendingCount > 0)
                                    <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                        {{ $pendingCount }} saldo{{ $pendingCount !== 1 ? 's' : '' }} pendiente{{ $pendingCount !== 1 ? 's' : '' }}
                                    </span>
                                @endif
                                @if ($group['pending_receipts'] > 0)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                        {{ $group['pending_receipts'] }} recibo{{ $group['pending_receipts'] !== 1 ? 's' : '' }}
                                    </span>
                                @endif
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-3 text-sm">
                                <span class="text-slate-400">{{ $weekCount }} semana{{ $weekCount !== 1 ? 's' : '' }}</span>
                                @if ($monthTotal > 0)
                                    <span class="font-semibold text-slate-700">Total: ${{ number_format($monthTotal, 2) }}</span>
                                @endif
                                @if ($monthBalance > 0)
                                    <span class="font-semibold text-rose-600">Debe: ${{ number_format($monthBalance, 2) }}</span>
                                @endif
                            </div>
                        </div>
                    </button>

                    <div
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
                                $paidCount = $item['paid_count'];
                                $totalWorkers = $item['worker_count'];
                            @endphp

                            <div wire:key="week-{{ $week->id }}" class="relative flex flex-wrap items-center gap-4 py-4 pl-6 pr-5 transition-colors hover:bg-amber-50">
                                <span class="absolute inset-y-0 left-0 w-0.75 {{ $weekBalance > 0 ? 'bg-rose-400' : 'bg-emerald-400' }}"></span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold text-slate-700">{{ $week->formattedRange(includeYear: false) }}</p>
                                        @if ($week->is_closed)
                                            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Cerrada</span>
                                        @endif
                                        @if ($item['pending_receipts'] > 0)
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">{{ $item['pending_receipts'] }} recibo(s)</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-sm text-slate-400">
                                        {{ $totalWorkers }} trabajador{{ $totalWorkers !== 1 ? 'es' : '' }}
                                        @if ($totalWorkers > 0)
                                            &middot; {{ $paidCount }} pagado{{ $paidCount !== 1 ? 's' : '' }}
                                        @endif
                                        @if ($week->notes)
                                            &middot; <em>{{ $week->notes }}</em>
                                        @endif
                                    </p>
                                </div>

                                <div class="shrink-0 text-right">
                                    @if ($weekTotal > 0)
                                        <p class="font-semibold text-slate-800">${{ number_format($weekTotal, 2) }}</p>
                                        @if ($weekBalance > 0)
                                            <p class="text-xs font-semibold text-rose-600">Saldo: ${{ number_format($weekBalance, 2) }}</p>
                                        @elseif ($weekBalance < 0)
                                            <p class="text-xs font-semibold text-sky-700">Adelanto: ${{ number_format(abs($weekBalance), 2) }}</p>
                                        @else
                                            <p class="text-xs font-medium text-emerald-600">Liquidada</p>
                                        @endif
                                    @else
                                        <span class="text-slate-300">–</span>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <a
                                        href="{{ route('payroll.weeks.show', $week) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:border-amber-400 hover:bg-amber-50 hover:text-amber-700"
                                    >
                                        Ver detalle
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>

                                    <button
                                        type="button"
                                        wire:click="deleteWeek({{ $week->id }})"
                                        wire:confirm="¿Eliminar esta semana? Se borrarán todos los pagos y registros diarios."
                                        class="inline-flex items-center rounded-md border border-slate-200 bg-white p-1.5 text-slate-400 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-500"
                                        title="Eliminar semana"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

        </div>
    @endif
</div>
