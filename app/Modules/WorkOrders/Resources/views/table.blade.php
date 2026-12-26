<div class="space-y-4">

    {{-- Buscador + filtros segmentados --}}
    <search aria-label="Buscar y filtrar órdenes">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative flex-1 sm:max-w-md">
                <label for="wo-search" class="sr-only">Buscar órdenes</label>
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    id="wo-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Buscar tienda, sitio, Work Order, invoice…"
                    class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder-slate-400 shadow-[0_1px_2px_0_rgba(15,23,42,0.02)] transition-colors focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                />
            </div>

            <div class="inline-flex flex-wrap gap-0.5 rounded-lg border border-slate-200/80 bg-slate-100/80 p-1">
                <button
                    type="button"
                    wire:click="$set('statusFilter', 'all')"
                    class="rounded-md px-3 py-1 text-xs font-medium transition-all focus-visible:outline-2 focus-visible:outline-slate-900
                        {{ $statusFilter === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                >Todos</button>
                @foreach (\App\Modules\WorkOrders\Enums\WorkOrderStatus::cases() as $statusCase)
                    <button
                        type="button"
                        wire:click="$set('statusFilter', '{{ $statusCase->value }}')"
                        class="rounded-md px-3 py-1 text-xs font-medium transition-all focus-visible:outline-2 focus-visible:outline-slate-900
                            {{ $statusFilter === $statusCase->value ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                    >{{ $statusCase->label() }}</button>
                @endforeach
            </div>
        </div>
    </search>

    {{-- Tabla limpia y compacta (7 columnas en vez de 11 apretadas) --}}
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
        <div tabindex="0" role="region" aria-labelledby="parkers-table-caption" class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <caption id="parkers-table-caption" class="sr-only">Órdenes de servicio de Parker's Job Store</caption>
                <thead class="border-b border-slate-200/80 bg-slate-50/80">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Tienda</th>
                        <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Servicio</th>
                        <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Work Order</th>
                        <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Fechas</th>
                        <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Asignado</th>
                        <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Monto / Invoice</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Estado</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($this->workOrders as $wo)
                        <tr wire:key="row-{{ $wo->id }}" class="group transition-colors hover:bg-slate-50/70">

                            {{-- Tienda + Sitio --}}
                            <td class="whitespace-nowrap py-3.5 pl-5 pr-3 align-top">
                                <p class="font-medium text-slate-900">{{ $wo->site }}</p>
                                <p class="mt-0.5 font-mono text-xs text-slate-400">Store #{{ $wo->store_number }}</p>
                            </td>

                            {{-- Servicio + Nota --}}
                            <td class="max-w-xs px-3 py-3.5 align-top">
                                <p class="line-clamp-2 font-medium text-slate-800" title="{{ $wo->service_description }}">{{ $wo->service_description }}</p>
                                @if ($wo->notes)
                                    <p class="mt-1 line-clamp-1 text-xs text-slate-400" title="{{ $wo->notes }}">{{ $wo->notes }}</p>
                                @endif
                            </td>

                            {{-- Work Order ID (+ link Gmail) --}}
                            <td class="whitespace-nowrap px-3 py-3.5 align-top">
                                @if ($wo->gmail_link)
                                    <a
                                        href="{{ $wo->gmail_link }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 font-mono text-xs font-medium text-slate-700 underline decoration-slate-300 underline-offset-2 transition-colors hover:text-amber-700 hover:decoration-amber-400"
                                    >
                                        {{ $wo->work_order_id }}
                                        <svg class="h-3 w-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </a>
                                @else
                                    <span class="font-mono text-xs text-slate-600">{{ $wo->work_order_id }}</span>
                                @endif
                            </td>

                            {{-- Fechas agrupadas --}}
                            <td class="whitespace-nowrap px-3 py-3.5 align-top text-xs tabular-nums">
                                <p class="text-slate-600">
                                    <span class="text-slate-400">Ini:</span> {{ $wo->date_started?->format('m/d/Y') ?? '–' }}
                                </p>
                                <p class="mt-0.5 text-slate-600">
                                    <span class="text-slate-400">Fin:</span> {{ $wo->day_done?->format('m/d/Y') ?? '–' }}
                                </p>
                            </td>

                            {{-- Asignado --}}
                            <td class="whitespace-nowrap px-3 py-3.5 align-top text-xs text-slate-600">
                                {{ $wo->assigned_name ?: '–' }}
                            </td>

                            {{-- Monto + Invoice --}}
                            <td class="whitespace-nowrap px-3 py-3.5 text-right align-top tabular-nums">
                                <p class="text-sm font-medium text-slate-900">
                                    {{ $wo->amount !== null ? '$'.number_format($wo->amount, 2) : '–' }}
                                </p>
                                @if ($wo->invoice_number && $wo->invoice_link)
                                    <a
                                        href="{{ $wo->invoice_link }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="mt-0.5 inline-flex items-center gap-0.5 text-xs text-slate-500 underline decoration-slate-300 underline-offset-2 hover:text-amber-700 hover:decoration-amber-400"
                                    >
                                        {{ $wo->invoice_number }} ↗
                                    </a>
                                @elseif ($wo->invoice_number)
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $wo->invoice_number }}</p>
                                @endif
                            </td>

                            {{-- Estado + acciones discretas --}}
                            <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right align-top">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <flux:dropdown position="bottom" align="end">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-slate-900 {{ $wo->status->badgeClasses() }}"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ $wo->status->dotClasses() }}" aria-hidden="true"></span>
                                            {{ $wo->status->label() }}
                                            <svg class="h-3 w-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>

                                        <flux:menu>
                                            @foreach (\App\Modules\WorkOrders\Enums\WorkOrderStatus::cases() as $opt)
                                                @if ($opt !== $wo->status)
                                                    <flux:menu.item wire:click="quickChangeStatus({{ $wo->id }}, '{{ $opt->value }}')">
                                                        <span class="inline-flex items-center gap-2">
                                                            <span class="h-1.5 w-1.5 rounded-full {{ $opt->dotClasses() }}" aria-hidden="true"></span>
                                                            {{ $opt->label() }}
                                                        </span>
                                                    </flux:menu.item>
                                                @endif
                                            @endforeach
                                        </flux:menu>
                                    </flux:dropdown>

                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $wo->id }})"
                                        aria-label="Editar orden {{ $wo->work_order_id }}"
                                        class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="delete({{ $wo->id }})"
                                        wire:confirm="¿Eliminar la orden {{ $wo->work_order_id }}? Esta acción no se puede deshacer."
                                        aria-label="Eliminar orden {{ $wo->work_order_id }}"
                                        class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-2 focus-visible:outline-rose-600"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-ui.empty-state
                                    title="No se encontraron órdenes"
                                    :description="$search ? 'Intenta con otros términos de búsqueda o cambia el filtro de estado.' : 'Crea tu primera orden con el botón Nueva orden.'"
                                >
                                    <x-slot:icon>
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($this->workOrders->hasPages())
        <div class="pt-1">
            {{ $this->workOrders->links() }}
        </div>
    @endif

</div>
