@php
    $client = $this->client;
    $overview = $this->overview;
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-4">
        <a href="{{ route('clients.index') }}" wire:navigate class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900" title="Volver a clientes">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <flux:heading size="xl">{{ $client->name }}</flux:heading>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $client->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $client->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    {{ $client->is_active ? 'Activo' : 'Inactivo' }}
                </span>
            </div>
            @if ($client->company)
                <p class="mt-0.5 text-sm font-medium text-slate-600">{{ $client->company }}</p>
            @endif
            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                @if ($client->email)
                    <span>{{ $client->email }}</span>
                @endif
                @if ($client->phone)
                    <span>{{ $client->phone }}</span>
                @endif
                @if ($client->address)
                    <span>{{ $client->address }}</span>
                @endif
            </div>
            @if ($client->notes)
                <p class="mt-2 max-w-2xl text-sm text-slate-600">{{ $client->notes }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="openEditModal" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Editar</button>
            <button type="button" wire:click="toggleActive" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                {{ $client->is_active ? 'Desactivar' : 'Activar' }}
            </button>
            <button type="button" wire:click="deleteClient" wire:confirm="¿Archivar este cliente?" class="rounded-lg border border-rose-200 bg-white p-2 text-rose-500 hover:bg-rose-50" title="Archivar">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-slate-700 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Proyectos</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $overview['project_count'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total contratado</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">${{ number_format($overview['total_contract'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Total cobrado</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">${{ number_format($overview['total_paid'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-rose-400 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Por cobrar</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">${{ number_format($overview['pending_to_collect'], 2) }}</p>
        </div>
    </div>

    {{-- Proyectos del cliente --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-bold text-slate-800">Proyectos vinculados</h2>
            <a href="{{ route('projects.index') }}" wire:navigate class="text-xs font-semibold text-amber-600 hover:underline">Ir a Proyectos →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-slate-900">
                        <th class="py-3 pl-5 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Proyecto</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white">Estado</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Contrato</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Cobrado</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white">Gastos</th>
                        <th class="px-3 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($overview['projects'] as $project)
                        @php
                            $totalContract = (float) ($project->contract_amount ?? 0) + (float) ($project->approved_extras_sum_amount ?? 0);
                            $paid = (float) ($project->payments_sum_amount ?? 0);
                            $expenses = (float) ($project->expenses_sum_amount ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 pl-5 pr-3">
                                <a href="{{ route('projects.show', $project) }}" wire:navigate class="font-semibold text-slate-900 hover:text-amber-600">{{ $project->name }}</a>
                                @if ($project->location)
                                    <p class="text-xs text-slate-400">{{ $project->location }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->status->badgeClasses() }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}"></span>
                                    {{ $project->status->label() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-800">${{ number_format($totalContract, 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-emerald-700">${{ number_format($paid, 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right text-slate-600">${{ number_format($expenses, 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">
                                <a href="{{ route('projects.show', $project) }}" wire:navigate class="text-xs font-semibold text-amber-600 hover:underline">Abrir →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-400">
                                Este cliente aún no tiene proyectos vinculados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Editar Cliente --}}
    <flux:modal wire:model="showEditModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">Editar Cliente</h2>
                <button type="button" wire:click="$set('showEditModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="save">
                <div class="space-y-3 px-6 py-5">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nombre <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="form.name" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                        @error('form.name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input type="text" wire:model="form.company" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Correo electrónico</label>
                            <input type="email" wire:model="form.email" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                            @error('form.email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input type="text" wire:model="form.phone" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input type="text" wire:model="form.address" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea wire:model="form.notes" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showEditModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar cambios</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
