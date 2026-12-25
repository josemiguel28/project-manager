@php
    $summary = $this->summary;
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Clientes</flux:heading>
            <p class="mt-0.5 text-sm text-slate-500">Catálogo de clientes para vincular proyectos y consultar su historial.</p>
        </div>

        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 shadow-sm transition-colors hover:bg-amber-600 active:scale-95"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            Nuevo Cliente
        </button>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Clientes activos</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['active_clients'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-slate-700 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total registrados</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['total_clients'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Con proyectos</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['with_projects'] }}</p>
        </div>
    </div>

    {{-- Búsqueda + Filtros --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Buscar por nombre, empresa, correo o teléfono…"
                class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-4 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
            />
        </div>

        <div class="flex gap-1.5">
            @foreach ([
                'active' => 'Activos',
                'inactive' => 'Inactivos',
                'all' => 'Todos',
            ] as $val => $lbl)
                <button
                    type="button"
                    wire:click="$set('statusFilter', '{{ $val }}')"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors
                        {{ $statusFilter === $val ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900' }}"
                >{{ $lbl }}</button>
            @endforeach
        </div>
    </div>

    {{-- Tabla --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-slate-900">
                        <th class="py-3.5 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Cliente</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Contacto</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Dirección</th>
                        <th class="px-3 py-3.5 text-center text-xs font-semibold uppercase tracking-wider text-white">Proyectos</th>
                        <th class="px-3 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-white">Estado</th>
                        <th class="px-3 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($this->clients as $client)
                        <tr wire:key="client-{{ $client->id }}" class="group {{ $client->is_active ? 'hover:bg-amber-50/50' : 'bg-slate-50 opacity-70' }} transition-colors">
                            <td class="relative whitespace-nowrap py-4 pl-5 pr-3">
                                <span class="absolute inset-y-0 left-0 w-0.75 {{ $client->is_active ? 'bg-amber-400' : 'bg-slate-300' }}"></span>
                                <a href="{{ route('clients.show', $client) }}" wire:navigate class="font-semibold text-slate-900 hover:text-amber-600">
                                    {{ $client->name }}
                                </a>
                                @if ($client->company)
                                    <p class="text-xs text-slate-400">{{ $client->company }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-xs text-slate-600">
                                @if ($client->email)
                                    <p>{{ $client->email }}</p>
                                @endif
                                @if ($client->phone)
                                    <p class="text-slate-400">{{ $client->phone }}</p>
                                @endif
                                @if (! $client->email && ! $client->phone)
                                    <span class="text-slate-300">–</span>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-xs text-slate-600">
                                {{ $client->address ?: '–' }}
                            </td>
                            <td class="px-3 py-4 text-center">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                    {{ $client->projects_count }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-4">
                                @if ($client->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Activo
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Inactivo
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-4 text-right">
                                <div class="inline-flex items-center gap-1 opacity-100 sm:opacity-0 sm:transition-opacity sm:group-hover:opacity-100">
                                    <a href="{{ route('clients.show', $client) }}" wire:navigate title="Ver ficha" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                    <button type="button" wire:click="openEditModal({{ $client->id }})" title="Editar" class="rounded p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button type="button" wire:click="toggleActive({{ $client->id }})" title="{{ $client->is_active ? 'Desactivar' : 'Activar' }}" class="rounded p-1.5 text-slate-400 hover:bg-amber-50 hover:text-amber-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-16 text-center text-sm text-slate-400">
                                {{ $search ? 'No se encontraron clientes para esa búsqueda.' : 'No hay clientes en esta vista. Crea uno con "Nuevo Cliente".' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($this->clients->hasPages())
        <div class="pt-1">
            {{ $this->clients->links() }}
        </div>
    @endif

    {{-- Modal Crear/Editar Cliente --}}
    <flux:modal wire:model="showModal" class="w-full max-w-lg overflow-hidden !p-0" @close="closeModal">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">{{ $editingId ? 'Editar Cliente' : 'Nuevo Cliente' }}</h2>
                <button type="button" wire:click="closeModal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="save">
                <div class="space-y-3 px-6 py-5">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nombre <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="form.name" placeholder="Nombre del cliente" class="w-full rounded-md border px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200 {{ $errors->has('form.name') ? 'border-red-300 bg-red-50' : 'border-slate-300' }}"/>
                        @error('form.name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input type="text" wire:model="form.company" placeholder="Opcional" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Correo electrónico</label>
                            <input type="email" wire:model="form.email" placeholder="cliente@ejemplo.com" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                            @error('form.email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input type="text" wire:model="form.phone" placeholder="(000) 000-0000" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input type="text" wire:model="form.address" placeholder="Dirección o ciudad" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea wire:model="form.notes" rows="2" placeholder="Observaciones adicionales…" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"></textarea>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="form.is_active" class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-400"/>
                        Cliente activo
                    </label>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="closeModal" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar cliente</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
