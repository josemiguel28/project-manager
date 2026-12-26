@php
    $summary = $this->summary;
    $statusCases = \App\Modules\Projects\Enums\ProjectStatus::cases();
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <x-ui.page-header
        title="Proyectos"
        subtitle="Control de contratos, gastos, pagos, extras y bitácora por obra."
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
                Nuevo proyecto
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- KPIs --}}
    <section aria-label="Resumen de proyectos" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.kpi-card
            label="Activos"
            :value="$summary['active_count']"
            :hint="$summary['completed_count'].' '.($summary['completed_count'] === 1 ? 'finalizado' : 'finalizados')"
            tone="amber"
        />

        <x-ui.kpi-card
            label="Contratado"
            :value="'$'.number_format($summary['total_contract'], 2)"
            hint="Base + extras aprobados"
            tone="neutral"
        />

        <x-ui.kpi-card
            label="Cobrado"
            :value="'$'.number_format($summary['total_collected'], 2)"
            hint="Pagos recibidos"
            tone="emerald"
        />

        <x-ui.kpi-card
            label="Gastos"
            :value="'$'.number_format($summary['total_expenses'], 2)"
            hint="Acumulado no cancelados"
            tone="rose"
        />
    </section>

    {{-- Búsqueda + filtros segmentados --}}
    <search aria-label="Buscar y filtrar proyectos">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="relative flex-1 lg:max-w-md">
                <label for="projects-search" class="sr-only">Buscar proyectos</label>
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    id="projects-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Buscar proyecto, cliente o ubicación…"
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
                @foreach ($statusCases as $statusCase)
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

    {{-- Grid de proyectos --}}
    @if ($this->projects->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-200 bg-white">
            <x-ui.empty-state
                title="No hay proyectos registrados"
                :description="$search ? 'Prueba con otro término de búsqueda o cambia el filtro de estado.' : 'Crea tu primer proyecto con el botón Nuevo proyecto.'"
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                    </svg>
                </x-slot:icon>
            </x-ui.empty-state>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->projects as $project)
                @php
                    $totalContract = (float) ($project->contract_amount ?? 0) + (float) ($project->approved_extras_sum_amount ?? 0);
                    $paid = (float) ($project->payments_sum_amount ?? 0);
                    $expenses = (float) ($project->expenses_sum_amount ?? 0);
                    $paidPct = $totalContract > 0 ? min(100, round(($paid / $totalContract) * 100, 1)) : 0;
                    $cashInHand = $paid - $expenses;
                @endphp

                <article
                    wire:key="project-{{ $project->id }}"
                    class="flex flex-col rounded-xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_2px_0_rgba(15,23,42,0.03)] transition-colors hover:border-slate-300"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a
                                href="{{ route('projects.show', $project) }}"
                                wire:navigate
                                class="block truncate text-sm font-semibold text-slate-900 hover:text-amber-700"
                            >
                                {{ $project->name }}
                            </a>
                            @if ($project->client)
                                <a
                                    href="{{ route('clients.show', $project->client) }}"
                                    wire:navigate
                                    class="mt-0.5 block truncate text-xs text-slate-500 hover:text-slate-800 hover:underline"
                                >
                                    {{ $project->client->name }}
                                </a>
                            @else
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ $project->client_name }}</p>
                            @endif
                        </div>

                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $project->status->badgeClasses() }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}" aria-hidden="true"></span>
                            {{ $project->status->label() }}
                        </span>
                    </div>

                    @if ($project->location)
                        <p class="mt-2 truncate text-xs text-slate-400">{{ $project->location }}</p>
                    @endif

                    {{-- Progreso de cobro --}}
                    <div class="mt-4">
                        <div class="flex items-center justify-between text-[11px] tabular-nums">
                            <span class="text-slate-500">Cobrado</span>
                            @if ($totalContract > 0)
                                <span class="font-medium text-slate-700">{{ number_format($paidPct, 1) }}%</span>
                            @else
                                <span class="text-slate-400">Sin contrato</span>
                            @endif
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $paidPct }}%"></div>
                        </div>
                    </div>

                    {{-- Resumen numérico sereno --}}
                    <div class="mt-4 grid grid-cols-3 gap-3 border-t border-slate-100 pt-3.5 tabular-nums">
                        <div>
                            <p class="text-[11px] text-slate-400">Contrato</p>
                            <p class="mt-0.5 text-xs font-semibold text-slate-800">${{ number_format($totalContract, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">Gastos</p>
                            <p class="mt-0.5 text-xs font-semibold text-slate-800">${{ number_format($expenses, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">En mano</p>
                            <p class="mt-0.5 text-xs font-semibold {{ $cashInHand < 0 ? 'text-rose-600' : 'text-emerald-700' }}">${{ number_format($cashInHand, 2) }}</p>
                        </div>
                    </div>

                    {{-- Footer acciones --}}
                    <div class="mt-4 flex items-center justify-between gap-2 pt-1">
                        <a
                            href="{{ route('projects.show', $project) }}"
                            wire:navigate
                            class="inline-flex flex-1 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
                        >
                            Abrir proyecto
                        </a>
                        <button
                            type="button"
                            wire:click="deleteProject({{ $project->id }})"
                            wire:confirm="¿Archivar el proyecto {{ $project->name }}? Podrás recuperarlo desde la base de datos si lo necesitas."
                            aria-label="Archivar proyecto {{ $project->name }}"
                            class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-400 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-2 focus-visible:outline-rose-600"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($this->projects->hasPages())
            <div class="pt-1">
                {{ $this->projects->links() }}
            </div>
        @endif
    @endif

    {{-- Modal: Nuevo Proyecto --}}
    <flux:modal wire:model="showModal" class="w-full max-w-2xl overflow-hidden !p-0" @close="closeModal">
        <div class="w-full bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Nuevo proyecto</h2>
                    <p class="text-xs text-slate-400">Registra la información general para iniciar su control.</p>
                </div>
                <button type="button" wire:click="closeModal" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form wire:submit="save">
                <div class="grid grid-cols-1 gap-3.5 px-6 py-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="proj-name" class="mb-1 block text-xs font-medium text-slate-700">Nombre del proyecto <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="proj-name" type="text" wire:model="form.name" required placeholder="Ej. Remodelación cocina casa norte"
                            @error('form.name') aria-invalid="true" aria-describedby="proj-name-err" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.name') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"/>
                        @error('form.name') <p id="proj-name-err" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label for="proj-client" class="block text-xs font-medium text-slate-700">Cliente <span aria-hidden="true" class="text-rose-500">*</span></label>
                            <button type="button" wire:click="openQuickClientModal" class="text-[11px] font-medium text-amber-700 hover:underline">
                                + Nuevo cliente
                            </button>
                        </div>
                        <select id="proj-client" wire:model="form.client_id"
                            @if ($errors->has('form.client_id') || $errors->has('form.client_name')) aria-invalid="true" @endif
                            class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.client_id') || $errors->has('form.client_name') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}">
                            <option value="">Seleccionar cliente…</option>
                            @foreach ($this->clientOptions as $clientOption)
                                <option value="{{ $clientOption->id }}">
                                    {{ $clientOption->name }}{{ $clientOption->company ? ' — '.$clientOption->company : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('form.client_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        @error('form.client_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="proj-location" class="mb-1 block text-xs font-medium text-slate-700">Ubicación / Dirección</label>
                        <input id="proj-location" type="text" wire:model="form.location" placeholder="Ciudad o dirección"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                    </div>

                    <div>
                        <label for="proj-contract" class="mb-1 block text-xs font-medium text-slate-700">Monto contrato base</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">$</span>
                            <input id="proj-contract" type="number" step="0.01" min="0" wire:model="form.contract_amount" placeholder="0.00"
                                class="w-full rounded-lg border border-slate-200 py-2 pl-7 pr-3 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                        </div>
                        @error('form.contract_amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="proj-budget" class="mb-1 block text-xs font-medium text-slate-700">Presupuesto de costo estimado</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">$</span>
                            <input id="proj-budget" type="number" step="0.01" min="0" wire:model="form.estimated_budget" placeholder="Opcional"
                                class="w-full rounded-lg border border-slate-200 py-2 pl-7 pr-3 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                        </div>
                        @error('form.estimated_budget') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="proj-status" class="mb-1 block text-xs font-medium text-slate-700">Estado inicial</label>
                        <select id="proj-status" wire:model="form.status"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5">
                            @foreach ($statusCases as $statusCase)
                                <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="proj-start" class="mb-1 block text-xs font-medium text-slate-700">Inicio</label>
                            <input id="proj-start" type="date" wire:model="form.started_at"
                                class="w-full rounded-lg border border-slate-200 px-2.5 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        </div>
                        <div>
                            <label for="proj-end" class="mb-1 block text-xs font-medium text-slate-700">Fin est.</label>
                            <input id="proj-end" type="date" wire:model="form.estimated_end_at"
                                class="w-full rounded-lg border border-slate-200 px-2.5 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('form.estimated_end_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="proj-desc" class="mb-1 block text-xs font-medium text-slate-700">Descripción general</label>
                        <textarea id="proj-desc" wire:model="form.description" rows="2" placeholder="Alcance del proyecto, acuerdos iniciales…"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="closeModal" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="inline-flex min-w-28 items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">
                        <span wire:loading.remove wire:target="save">Crear proyecto</span>
                        <span wire:loading wire:target="save">Creando…</span>
                    </button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- Modal rápido: Nuevo Cliente --}}
    <flux:modal wire:model="showQuickClientModal" class="w-full max-w-md overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Nuevo cliente rápido</h2>
                    <p class="text-xs text-slate-400">Se seleccionará automáticamente en el proyecto.</p>
                </div>
                <button type="button" wire:click="$set('showQuickClientModal', false)" aria-label="Cerrar modal" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <form wire:submit="saveQuickClient">
                <div class="space-y-3 px-6 py-5">
                    <div>
                        <label for="qc-name" class="mb-1 block text-xs font-medium text-slate-700">Nombre <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input id="qc-name" type="text" wire:model="quickClientForm.name" required placeholder="Nombre del cliente" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                        @error('quickClientForm.name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="qc-company" class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input id="qc-company" type="text" wire:model="quickClientForm.company" placeholder="Opcional" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="qc-email" class="mb-1 block text-xs font-medium text-slate-700">Correo</label>
                            <input id="qc-email" type="email" wire:model="quickClientForm.email" autocomplete="email" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                            @error('quickClientForm.email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qc-phone" class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input id="qc-phone" type="tel" wire:model="quickClientForm.phone" autocomplete="tel" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                        </div>
                    </div>
                    <div>
                        <label for="qc-address" class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input id="qc-address" type="text" wire:model="quickClientForm.address" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"/>
                    </div>
                    <div>
                        <label for="qc-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea id="qc-notes" wire:model="quickClientForm.notes" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showQuickClientModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar y usar</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
