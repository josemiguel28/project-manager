<div>
    <flux:modal wire:model="showModal" class="w-full max-w-md overflow-hidden !p-0" @close="closeModal">
        <div class="w-full overflow-hidden bg-white">

            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 id="worker-modal-title" class="text-base font-semibold text-slate-900">
                    {{ $editingId ? 'Editar trabajador' : 'Nuevo trabajador' }}
                </h2>
                <button
                    type="button"
                    wire:click="closeModal"
                    aria-label="Cerrar modal"
                    class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-slate-900"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form wire:submit="save" aria-labelledby="worker-modal-title">
                <div class="space-y-3.5 px-6 py-5">

                    <div>
                        <label for="worker-name" class="mb-1 block text-xs font-medium text-slate-700">
                            Nombre <span aria-hidden="true" class="text-rose-500">*</span>
                        </label>
                        <input
                            id="worker-name"
                            type="text"
                            wire:model="name"
                            required
                            autocomplete="name"
                            placeholder="Nombre completo"
                            aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                            @error('name') aria-describedby="worker-name-error" @enderror
                            class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('name') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                        />
                        @error('name')
                            <p id="worker-name-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="worker-base-pay" class="mb-1 block text-xs font-medium text-slate-700">Sueldo base semanal</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400" aria-hidden="true">$</span>
                            <input
                                id="worker-base-pay"
                                type="number"
                                step="0.01"
                                min="0"
                                wire:model="base_weekly_pay"
                                aria-describedby="worker-base-pay-help @error('base_weekly_pay') worker-base-pay-error @enderror"
                                aria-invalid="{{ $errors->has('base_weekly_pay') ? 'true' : 'false' }}"
                                placeholder="Opcional"
                                class="w-full rounded-lg border py-2 pl-7 pr-3 text-sm tabular-nums text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('base_weekly_pay') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                        </div>
                        @error('base_weekly_pay')
                            <p id="worker-base-pay-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        <p id="worker-base-pay-help" class="mt-1 text-xs text-slate-400">Dejar vacío si no tiene sueldo fijo.</p>
                    </div>

                    <div class="flex items-center gap-2 pt-0.5">
                        <input
                            type="checkbox"
                            id="is_active"
                            wire:model="is_active"
                            class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500"
                        />
                        <label for="is_active" class="text-sm text-slate-700">Trabajador activo</label>
                    </div>

                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-w-24 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800"
                    >
                        <span wire:loading.remove wire:target="save">Guardar</span>
                        <span wire:loading wire:target="save" class="inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Guardando…
                        </span>
                    </button>
                </div>
            </form>

        </div>
    </flux:modal>
</div>
