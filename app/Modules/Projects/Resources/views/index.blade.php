@php
    $summary = $this->summary;
    $statusCases = \App\Modules\Projects\Enums\ProjectStatus::cases();
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Proyectos</flux:heading>
            <p class="mt-0.5 text-sm text-slate-500">Control de contratos, gastos, pagos, extras y bitácora por proyecto.</p>
        </div>

        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 shadow-sm transition-colors hover:bg-amber-600 active:scale-95"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            Nuevo Proyecto
        </button>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Proyectos activos</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['active_count'] }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $summary['completed_count'] }} finalizado{{ $summary['completed_count'] !== 1 ? 's' : '' }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-slate-700 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Contratado</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">${{ number_format($summary['total_contract'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">Base + extras aprobados</p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Cobrado</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700 sm:text-3xl">${{ number_format($summary['total_collected'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">Pagos recibidos</p>
        </div>

        <div class="rounded-xl border border-slate-200 border-l-4 border-l-rose-400 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Gastos</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">${{ number_format($summary['total_expenses'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">Acumulado no cancelados</p>
        </div>
    </div>

    {{-- Búsqueda + Filtros --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Buscar por proyecto, cliente o ubicación…"
                class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-4 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
            />
        </div>

        <div class="flex flex-wrap gap-1.5">
            <button
                type="button"
                wire:click="$set('statusFilter', 'all')"
                class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors
                    {{ $statusFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900' }}"
            >Todos</button>
            @foreach ($statusCases as $statusCase)
                <button
                    type="button"
                    wire:click="$set('statusFilter', '{{ $statusCase->value }}')"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors
                        {{ $statusFilter === $statusCase->value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900' }}"
                >{{ $statusCase->label() }}</button>
            @endforeach
        </div>
    </div>

    {{-- Grid de proyectos --}}
    @if ($this->projects->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white py-16 text-center">
            <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
            </svg>
            <p class="mt-4 font-semibold text-slate-600">No hay proyectos registrados</p>
            <p class="mt-1 text-sm text-slate-400">
                {{ $search ? 'Prueba con otro término de búsqueda.' : 'Crea tu primer proyecto con el botón "Nuevo Proyecto".' }}
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->projects as $project)
                @php
                    $totalContract = (float) ($project->contract_amount ?? 0) + (float) ($project->approved_extras_sum_amount ?? 0);
                    $paid = (float) ($project->payments_sum_amount ?? 0);
                    $expenses = (float) ($project->expenses_sum_amount ?? 0);
                    $paidPct = $totalContract > 0 ? min(100, round(($paid / $totalContract) * 100, 1)) : 0;
                    $balance = $paid - $expenses;
                @endphp

                <div wire:key="project-{{ $project->id }}" class="group relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition-shadow hover:shadow-md">
                    <span class="absolute inset-x-0 top-0 h-1 {{ $project->status->indicatorClasses() }}"></span>

                    <div class="flex flex-1 flex-col p-5 pt-6">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('projects.show', $project) }}" wire:navigate class="block truncate text-base font-bold text-slate-900 hover:text-amber-600">
                                    {{ $project->name }}
                                </a>
                                @if ($project->client)
                                    <a href="{{ route('clients.show', $project->client) }}" wire:navigate class="mt-0.5 block truncate text-sm text-slate-500 hover:text-amber-600 hover:underline">
                                        {{ $project->client->name }}
                                    </a>
                                @else
                                    <p class="mt-0.5 truncate text-sm text-slate-500">{{ $project->client_name }}</p>
                                @endif
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->status->badgeClasses() }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}"></span>
                                {{ $project->status->label() }}
                            </span>
                        </div>

                        @if ($project->location)
                            <p class="mt-2 inline-flex items-center gap-1 truncate text-xs text-slate-400">
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                {{ $project->location }}
                            </p>
                        @endif

                        {{-- Progreso de cobro --}}
                        <div class="mt-4 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-500">Cobrado</span>
                                @if ($totalContract > 0)
                                    <span class="font-semibold text-slate-700">{{ number_format($paidPct, 1) }}%</span>
                                @else
                                    <span class="text-slate-400">Sin monto pactado</span>
                                @endif
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $paidPct }}%"></div>
                            </div>
                        </div>

                        {{-- Resumen numérico --}}
                        <div class="mt-4 grid grid-cols-3 gap-2 rounded-lg bg-slate-50 p-3 text-center">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Contrato</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-800">${{ number_format($totalContract, 0) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Gastos</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-800">${{ number_format($expenses, 0) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Balance</p>
                                <p class="mt-0.5 text-xs font-bold {{ $balance < 0 ? 'text-rose-600' : 'text-emerald-700' }}">${{ number_format($balance, 0) }}</p>
                            </div>
                        </div>

                        {{-- Footer acciones --}}
                        <div class="mt-4 flex items-center justify-between gap-2 pt-2">
                            <a
                                href="{{ route('projects.show', $project) }}"
                                wire:navigate
                                class="inline-flex flex-1 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800"
                            >
                                Abrir proyecto
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                            <button
                                type="button"
                                wire:click="deleteProject({{ $project->id }})"
                                wire:confirm="¿Archivar el proyecto {{ $project->name }}? Podrás recuperarlo desde la base de datos si lo necesitas."
                                title="Archivar proyecto"
                                class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-400 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($this->projects->hasPages())
            <div class="pt-1">
                {{ $this->projects->links() }}
            </div>
        @endif
    @endif

    {{-- Modal Crear Proyecto --}}
    <flux:modal wire:model="showModal" class="w-full max-w-2xl overflow-hidden !p-0" @close="closeModal">
        <div class="w-full overflow-hidden bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">Nuevo Proyecto</h2>
                <button type="button" wire:click="closeModal" class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-700 hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form wire:submit="save">
                <div class="space-y-4 px-6 py-5">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-700">Nombre del proyecto <span class="text-red-400">*</span></label>
                            <input type="text" wire:model="form.name" placeholder="Ej. Remodelación cocina casa norte"
                                class="w-full rounded-md border px-3 py-2 text-sm text-slate-800 placeholder-slate-300 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200 {{ $errors->has('form.name') ? 'border-red-300 bg-red-50' : 'border-slate-300' }}"/>
                            @error('form.name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <div class="mb-1 flex items-center justify-between gap-2">
                                <label class="block text-xs font-medium text-slate-700">Cliente <span class="text-red-400">*</span></label>
                                <button type="button" wire:click="openQuickClientModal" class="text-[11px] font-semibold text-amber-600 hover:underline">
                                    + Nuevo cliente
                                </button>
                            </div>
                            <select wire:model="form.client_id"
                                class="w-full rounded-md border px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200 {{ $errors->has('form.client_id') || $errors->has('form.client_name') ? 'border-red-300 bg-red-50' : 'border-slate-300' }}">
                                <option value="">Seleccionar cliente…</option>
                                @foreach ($this->clientOptions as $clientOption)
                                    <option value="{{ $clientOption->id }}">
                                        {{ $clientOption->name }}{{ $clientOption->company ? ' — '.$clientOption->company : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('form.client_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            @error('form.client_name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Ubicación / Dirección</label>
                            <input type="text" wire:model="form.location" placeholder="Ciudad o dirección"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 placeholder-slate-300 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Monto contrato base</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">$</span>
                                <input type="number" step="0.01" min="0" wire:model="form.contract_amount" placeholder="0.00"
                                    class="w-full rounded-md border border-slate-300 py-2 pl-7 pr-3 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                            </div>
                            @error('form.contract_amount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Presupuesto de costo estimado</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">$</span>
                                <input type="number" step="0.01" min="0" wire:model="form.estimated_budget" placeholder="Opcional"
                                    class="w-full rounded-md border border-slate-300 py-2 pl-7 pr-3 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                            </div>
                            @error('form.estimated_budget') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Estado inicial</label>
                            <select wire:model="form.status"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                                @foreach ($statusCases as $statusCase)
                                    <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Inicio</label>
                                <input type="date" wire:model="form.started_at"
                                    class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Fin est.</label>
                                <input type="date" wire:model="form.estimated_end_at"
                                    class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                                @error('form.estimated_end_at') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-700">Descripción general</label>
                            <textarea wire:model="form.description" rows="3" placeholder="Alcance del proyecto, acuerdos iniciales…"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 placeholder-slate-300 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"></textarea>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="closeModal"
                        class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="inline-flex min-w-32 items-center justify-center gap-2 rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 transition-colors hover:bg-amber-600 active:scale-95">
                        <span wire:loading.remove wire:target="save">Crear Proyecto</span>
                        <span wire:loading wire:target="save">Creando…</span>
                    </button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- Modal rápido: Nuevo Cliente --}}
    <flux:modal wire:model="showQuickClientModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4">
                <h2 class="text-base font-bold text-white">Nuevo Cliente Rápido</h2>
                <button type="button" wire:click="$set('showQuickClientModal', false)" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-700 hover:text-white">✕</button>
            </div>
            <form wire:submit="saveQuickClient">
                <div class="space-y-3 px-6 py-5">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nombre <span class="text-red-400">*</span></label>
                        <input type="text" wire:model="quickClientForm.name" placeholder="Nombre del cliente" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"/>
                        @error('quickClientForm.name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input type="text" wire:model="quickClientForm.company" placeholder="Opcional" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Correo</label>
                            <input type="email" wire:model="quickClientForm.email" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                            @error('quickClientForm.email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input type="text" wire:model="quickClientForm.phone" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input type="text" wire:model="quickClientForm.address" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"/>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea wire:model="quickClientForm.notes" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-amber-500 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="$set('showQuickClientModal', false)" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-slate-900 hover:bg-amber-600">Guardar y usar</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
