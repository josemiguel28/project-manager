@php
    $client = $this->client;
    $overview = $this->overview;
@endphp

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start gap-3.5">
        <a
            href="{{ route('clients.index') }}"
            wire:navigate
            aria-label="Volver a clientes"
            class="mt-0.5 rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 shadow-[0_1px_2px_0_rgba(15,23,42,0.02)] transition-colors hover:border-slate-300 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-slate-900"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ $client->name }}</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $client->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $client->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}" aria-hidden="true"></span>
                    {{ $client->is_active ? 'Activo' : 'Inactivo' }}
                </span>
            </div>

            @if ($client->company || $client->email || $client->phone || $client->address)
                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                    @if ($client->company)
                        <span class="font-medium text-slate-700">{{ $client->company }}</span>
                    @endif
                    @if ($client->email)
                        @if ($client->company) <span class="text-slate-300" aria-hidden="true">·</span> @endif
                        <span>{{ $client->email }}</span>
                    @endif
                    @if ($client->phone)
                        @if ($client->company || $client->email) <span class="text-slate-300" aria-hidden="true">·</span> @endif
                        <span class="tabular-nums">{{ $client->phone }}</span>
                    @endif
                    @if ($client->address)
                        @if ($client->company || $client->email || $client->phone) <span class="text-slate-300" aria-hidden="true">·</span> @endif
                        <span>{{ $client->address }}</span>
                    @endif
                </div>
            @endif

            @if ($client->notes)
                <p class="mt-2 max-w-3xl text-sm text-slate-600">{{ $client->notes }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="openEditModal"
                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
            >Editar</button>
            <button
                type="button"
                wire:click="toggleActive"
                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
            >
                {{ $client->is_active ? 'Desactivar' : 'Activar' }}
            </button>
            <button
                type="button"
                wire:click="deleteClient"
                wire:confirm="¿Archivar este cliente?"
                aria-label="Archivar cliente"
                class="rounded-lg border border-rose-200/80 bg-white p-2 text-rose-500 transition-colors hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-rose-600"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- KPIs --}}
    <section aria-label="Resumen financiero del cliente" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.kpi-card
            label="Proyectos"
            :value="$overview['project_count']"
            hint="Obras vinculadas"
            tone="neutral"
        />

        <x-ui.kpi-card
            label="Total contratado"
            :value="'$'.number_format($overview['total_contract'], 2)"
            hint="Base + extras aprobados"
            tone="amber"
        />

        <x-ui.kpi-card
            label="Total cobrado"
            :value="'$'.number_format($overview['total_paid'], 2)"
            hint="Pagos recibidos"
            tone="emerald"
        />

        <x-ui.kpi-card
            label="Por cobrar"
            :value="'$'.number_format($overview['pending_to_collect'], 2)"
            hint="Saldo de contratos"
            :tone="$overview['pending_to_collect'] > 0 ? 'rose' : 'neutral'"
        />
    </section>

    {{-- Proyectos del cliente --}}
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.03)]">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-semibold text-slate-900">Proyectos vinculados</h2>
            <a href="{{ route('projects.index') }}" wire:navigate class="text-xs font-medium text-slate-600 transition-colors hover:text-slate-900">
                Ir a Proyectos →
            </a>
        </div>

        @if ($overview['projects']->isEmpty())
            <x-ui.empty-state
                title="Sin proyectos vinculados"
                description="Cuando crees o edites un proyecto podrás asignarlo a este cliente."
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                    </svg>
                </x-slot:icon>
            </x-ui.empty-state>
        @else
            <div tabindex="0" role="region" aria-labelledby="client-projects-caption" class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <caption id="client-projects-caption" class="sr-only">Proyectos vinculados a {{ $client->name }}</caption>
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80">
                            <th scope="col" class="py-3 pl-5 pr-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Proyecto</th>
                            <th scope="col" class="px-3 py-3 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">Estado</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Contrato</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Cobrado</th>
                            <th scope="col" class="px-3 py-3 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Gastos</th>
                            <th scope="col" class="py-3 pl-3 pr-5 text-right text-[11px] font-medium uppercase tracking-wider text-slate-500">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($overview['projects'] as $project)
                            @php
                                $totalContract = (float) ($project->contract_amount ?? 0) + (float) ($project->approved_extras_sum_amount ?? 0);
                                $paid = (float) ($project->payments_sum_amount ?? 0);
                                $expenses = (float) ($project->expenses_sum_amount ?? 0);
                            @endphp
                            <tr wire:key="client-project-{{ $project->id }}" class="transition-colors hover:bg-slate-50/70">
                                <td class="py-3.5 pl-5 pr-3">
                                    <a href="{{ route('projects.show', $project) }}" wire:navigate class="font-medium text-slate-900 hover:text-amber-700">
                                        {{ $project->name }}
                                    </a>
                                    @if ($project->location)
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $project->location }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $project->status->badgeClasses() }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}" aria-hidden="true"></span>
                                        {{ $project->status->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right font-medium tabular-nums text-slate-800">${{ number_format($totalContract, 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right font-medium tabular-nums text-emerald-700">${{ number_format($paid, 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums text-slate-600">${{ number_format($expenses, 2) }}</td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                    <a href="{{ route('projects.show', $project) }}" wire:navigate class="text-xs font-medium text-slate-600 hover:text-amber-700 hover:underline">
                                        Abrir <span class="sr-only">{{ $project->name }}</span> →
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal Editar Cliente --}}
    <flux:modal wire:model="showEditModal" class="w-full max-w-lg overflow-hidden !p-0">
        <div class="bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 id="edit-client-modal-title" class="text-base font-semibold text-slate-900">Editar cliente</h2>
                <button
                    type="button"
                    wire:click="$set('showEditModal', false)"
                    aria-label="Cerrar modal"
                    class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                >✕</button>
            </div>
            <form wire:submit="save" aria-labelledby="edit-client-modal-title">
                <div class="space-y-3.5 px-6 py-5">
                    <div>
                        <label for="ec-name" class="mb-1 block text-xs font-medium text-slate-700">Nombre <span aria-hidden="true" class="text-rose-500">*</span></label>
                        <input
                            id="ec-name"
                            type="text"
                            wire:model="form.name"
                            required
                            autocomplete="name"
                            aria-invalid="{{ $errors->has('form.name') ? 'true' : 'false' }}"
                            @error('form.name') aria-describedby="ec-name-error" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.name') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                        />
                        @error('form.name') <p id="ec-name-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ec-company" class="mb-1 block text-xs font-medium text-slate-700">Empresa</label>
                        <input
                            id="ec-company"
                            type="text"
                            wire:model="form.company"
                            autocomplete="organization"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="ec-email" class="mb-1 block text-xs font-medium text-slate-700">Correo electrónico</label>
                            <input
                                id="ec-email"
                                type="email"
                                wire:model="form.email"
                                autocomplete="email"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-invalid="{{ $errors->has('form.email') ? 'true' : 'false' }}"
                                @error('form.email') aria-describedby="ec-email-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.email') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('form.email') <p id="ec-email-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="ec-phone" class="mb-1 block text-xs font-medium text-slate-700">Teléfono</label>
                            <input
                                id="ec-phone"
                                type="tel"
                                wire:model="form.phone"
                                autocomplete="tel"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                            />
                        </div>
                    </div>
                    <div>
                        <label for="ec-address" class="mb-1 block text-xs font-medium text-slate-700">Dirección</label>
                        <input
                            id="ec-address"
                            type="text"
                            wire:model="form.address"
                            autocomplete="street-address"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        />
                    </div>
                    <div>
                        <label for="ec-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas</label>
                        <textarea
                            id="ec-notes"
                            wire:model="form.notes"
                            rows="2"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        ></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button type="button" wire:click="$set('showEditModal', false)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">Guardar cambios</button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
