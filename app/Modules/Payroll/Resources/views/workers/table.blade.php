<div>
    @if (empty($this->workers))
        <div class="rounded-xl border border-dashed border-slate-200 bg-white">
            <x-ui.empty-state
                title="No hay trabajadores registrados"
                description="Agrega un trabajador con el botón Nuevo trabajador."
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.empty-state>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div tabindex="0" role="region" aria-labelledby="workers-table-caption" class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <caption id="workers-table-caption" class="sr-only">Listado de trabajadores y su saldo actual</caption>

                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80">
                            <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Nombre</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Sueldo base semanal</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Saldo actual</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Estado</th>
                            <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->workers as $item)
                            @php
                                $worker = $item['worker'];
                                $balance = $item['balance'];
                            @endphp
                            <tr
                                wire:key="worker-{{ $worker->id }}"
                                class="transition-colors {{ $worker->is_active ? 'hover:bg-slate-50/70' : 'bg-slate-50/40 text-slate-500' }}"
                            >
                                <td class="whitespace-nowrap py-3.5 pl-5 pr-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('payroll.workers.show', $worker) }}" wire:navigate class="font-medium text-slate-900 hover:text-amber-700">
                                            {{ $worker->name }}
                                        </a>
                                        @if ($item['pending_receipts'] > 0)
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-800">
                                                {{ $item['pending_receipts'] }} {{ $item['pending_receipts'] === 1 ? 'recibo' : 'recibos' }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-3 py-3.5 tabular-nums text-slate-700">
                                    @if ($worker->base_weekly_pay !== null)
                                        <span class="font-medium">${{ number_format($worker->base_weekly_pay, 2) }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">Variable por día</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-3.5 text-right font-semibold tabular-nums">
                                    @if ($balance > 0)
                                        <span class="text-rose-600">Debe ${{ number_format($balance, 2) }}</span>
                                    @elseif ($balance < 0)
                                        <span class="text-sky-700">Adelanto ${{ number_format(abs($balance), 2) }}</span>
                                    @else
                                        <span class="font-medium text-emerald-700">Al día</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-3.5">
                                    @if ($worker->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                            Activo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                                            Inactivo
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a
                                            href="{{ route('payroll.workers.show', $worker) }}"
                                            wire:navigate
                                            class="rounded-md px-2.5 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-amber-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                                        >Cuenta<span class="sr-only"> de {{ $worker->name }}</span> →</a>

                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $worker->id }})"
                                            aria-label="Editar {{ $worker->name }}"
                                            class="rounded-md p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-slate-900"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>

                                        @if ($worker->is_active)
                                            <button
                                                type="button"
                                                wire:click="toggleActive({{ $worker->id }})"
                                                wire:confirm="¿Desactivar a {{ $worker->name }}?"
                                                aria-label="Desactivar {{ $worker->name }}"
                                                class="rounded-md p-2 text-slate-400 transition-colors hover:bg-amber-50 hover:text-amber-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="toggleActive({{ $worker->id }})"
                                                aria-label="Activar {{ $worker->name }}"
                                                class="rounded-md p-2 text-slate-400 transition-colors hover:bg-emerald-50 hover:text-emerald-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                </table>
            </div>
        </div>
    @endif
</div>
