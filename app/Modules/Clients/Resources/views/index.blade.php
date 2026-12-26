@php
    $summary = $this->summary;
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <x-ui.page-header
        title="Clientes"
        subtitle="Catálogo de clientes para vincular proyectos y consultar su historial."
    >
        <x-slot:actions>
            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white shadow-[0_1px_2px_0_rgba(15,23,42,0.08)] transition-colors hover:bg-slate-800 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
            >
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                </svg>
                Nuevo cliente
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- KPIs --}}
    <section aria-label="Resumen de clientes" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.kpi-card
            label="Clientes activos"
            :value="$summary['active_clients']"
            hint="Disponibles para nuevos proyectos"
            tone="amber"
        />

        <x-ui.kpi-card
            label="Total registrados"
            :value="$summary['total_clients']"
            hint="Activos e inactivos"
            tone="neutral"
        />

        <x-ui.kpi-card
            label="Con proyectos"
            :value="$summary['with_projects']"
            hint="Clientes con historial de obra"
            tone="emerald"
        />
    </section>

    {{-- Búsqueda + filtros segmentados --}}
    <search aria-label="Buscar y filtrar clientes">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative flex-1 sm:max-w-md">
                <label for="clients-search" class="sr-only">Buscar clientes</label>
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    id="clients-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Buscar por nombre, empresa, correo o teléfono…"
                    class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder-slate-400 shadow-[0_1px_2px_0_rgba(15,23,42,0.02)] transition-colors focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                />
            </div>

            <div class="inline-flex flex-wrap gap-0.5 rounded-lg border border-slate-200/80 bg-slate-100/80 p-1">
                @foreach ([
                    'active' => 'Activos',
                    'inactive' => 'Inactivos',
                    'all' => 'Todos',
                ] as $val => $lbl)
                    <button
                        type="button"
                        wire:click="$set('statusFilter', '{{ $val }}')"
                        aria-pressed="{{ $statusFilter === $val ? 'true' : 'false' }}"
                        class="rounded-md px-3 py-1 text-xs font-medium transition-all focus-visible:outline-2 focus-visible:outline-slate-900
                            {{ $statusFilter === $val ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                    >{{ $lbl }}</button>
                @endforeach
            </div>
        </div>
    </search>

    {{-- Tabla de clientes --}}
    @if ($this->clients->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-200 bg-white">
            <x-ui.empty-state
                title="No hay clientes para mostrar"
                :description="$search ? 'Prueba con otro término de búsqueda o cambia el filtro de estado.' : 'Registra tu primer cliente con el botón Nuevo cliente.'"
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.empty-state>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
            <div tabindex="0" role="region" aria-labelledby="clients-table-caption" class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <caption id="clients-table-caption" class="sr-only">Directorio de clientes</caption>
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80">
                            <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Cliente</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Contacto</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Dirección</th>
                            <th scope="col" class="px-3 py-3 text-center text-[11px] font-medium uppercase tracking-wider text-slate-500">Proyectos</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Estado</th>
                            <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->clients as $client)
                            <tr
                                wire:key="client-{{ $client->id }}"
                                class="transition-colors {{ $client->is_active ? 'hover:bg-slate-50/70' : 'bg-slate-50/40 text-slate-500' }}"
                            >
                                <td class="whitespace-nowrap py-3.5 pl-5 pr-3">
                                    <a
                                        href="{{ route('clients.show', $client) }}"
                                        wire:navigate
                                        class="font-medium text-slate-900 hover:text-amber-700"
                                    >
                                        {{ $client->name }}
                                    </a>
                                    @if ($client->company)
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $client->company }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-xs text-slate-600">
                                    @if ($client->email)
                                        <p>{{ $client->email }}</p>
                                    @endif
                                    @if ($client->phone)
                                        <p class="mt-0.5 tabular-nums text-slate-400">{{ $client->phone }}</p>
                                    @endif
                                    @if (! $client->email && ! $client->phone)
                                        <span class="text-slate-300">–</span>
                                    @endif
                                </td>
                                <td class="max-w-xs truncate px-3 py-3.5 text-xs text-slate-500">
                                    {{ $client->address ?: '–' }}
                                </td>
                                <td class="px-3 py-3.5 text-center">
                                    <span class="inline-flex min-w-7 items-center justify-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium tabular-nums text-slate-700">
                                        {{ $client->projects_count }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    @if ($client->is_active)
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
                                            href="{{ route('clients.show', $client) }}"
                                            wire:navigate
                                            aria-label="Ver ficha de {{ $client->name }}"
                                            class="rounded-md p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-slate-900"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </a>
                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $client->id }})"
                                            aria-label="Editar {{ $client->name }}"
                                            class="rounded-md p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-slate-900"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $client->id }})"
                                            aria-label="{{ $client->is_active ? 'Desactivar' : 'Activar' }} {{ $client->name }}"
                                            class="rounded-md p-2 text-slate-400 transition-colors hover:bg-amber-50 hover:text-amber-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($this->clients->hasPages())
        <div class="pt-1">
            {{ $this->clients->links() }}
        </div>
    @endif

    {{-- Modal Crear/Editar Cliente --}}
    <flux:modal wire:model="showModal" class="w-full max-w-lg overflow-hidden !p-0" @close="closeModal">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 id="client-modal-title" class="text-base font-semibold text-slate-900">{{ $editingId ? 'Editar cliente' : 'Nuevo cliente' }}</h2>
                <button
                    type="button"
                    wire:click="closeModal"
                    aria-label="Cerrar modal"
                    class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                >✕</button>
            </div>
            <form wire:submit="save" aria-labelledby="client-modal-title">
                <div class="space-y-3.5 px-6 py-5">
                    <div>
                        <label for="client-name" class="mb-1 block text-xs font-medium text-slate-700">Nombre <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input
                            id="client-name"
                            type="text"
                            wire:model="form.name"
                            required
                            autocomplete="name"
                            placeholder="Nombre del cliente"
                            aria-invalid="{{ $errors->has('form.name') ? 'true' : 'false' }}"
                            @error('form.name') aria-describedby="client-name-error" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.name') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                        />
                        @error('form.name') <p id="client-name-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="client-company" class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input
                            id="client-company"
                            type="text"
                            wire:model="form.company"
                            autocomplete="organization"
                            placeholder="Opcional"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="client-email" class="mb-1 block text-xs font-medium text-slate-700">Correo electrónico</label>
                            <input
                                id="client-email"
                                type="email"
                                wire:model="form.email"
                                autocomplete="email"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="cliente@ejemplo.com"
                                aria-invalid="{{ $errors->has('form.email') ? 'true' : 'false' }}"
                                @error('form.email') aria-describedby="client-email-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.email') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('form.email') <p id="client-email-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="client-phone" class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input
                                id="client-phone"
                                type="tel"
                                wire:model="form.phone"
                                autocomplete="tel"
                                placeholder="(000) 000-0000"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                            />
                        </div>
                    </div>
                    <div>
                        <label for="client-address" class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input
                            id="client-address"
                            type="text"
                            wire:model="form.address"
                            autocomplete="street-address"
                            placeholder="Dirección o ciudad"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        />
                    </div>
                    <div>
                        <label for="client-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea
                            id="client-notes"
                            wire:model="form.notes"
                            rows="2"
                            placeholder="Observaciones adicionales…"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        ></textarea>
                    </div>
                    <div class="flex items-center gap-2 pt-0.5">
                        <input
                            id="client-active"
                            type="checkbox"
                            wire:model="form.is_active"
                            class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500"
                        />
                        <label for="client-active" class="text-sm text-slate-700">Cliente activo</label>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="closeModal" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar cliente</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
