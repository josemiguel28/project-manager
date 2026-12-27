<div>
    <flux:modal wire:model="showModal" class="w-full max-w-md overflow-hidden !p-0" @close="closeModal">
        <div class="w-full overflow-hidden bg-white">

            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 id="week-modal-title" class="text-base font-semibold text-slate-900">Nueva semana</h2>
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

            <form wire:submit="save" aria-labelledby="week-modal-title">
                <div class="space-y-3.5 px-6 py-5">

                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label for="week-start-date" class="mb-1 block text-xs font-medium text-slate-700">
                                Fecha de inicio <span aria-hidden="true" class="text-rose-500">*</span>
                            </label>
                            <input
                                id="week-start-date"
                                type="date"
                                wire:model="start_date"
                                required
                                aria-invalid="{{ $errors->has('start_date') ? 'true' : 'false' }}"
                                @error('start_date') aria-describedby="week-start-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('start_date') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('start_date')
                                <p id="week-start-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="week-end-date" class="mb-1 block text-xs font-medium text-slate-700">
                                Fecha de fin <span aria-hidden="true" class="text-rose-500">*</span>
                            </label>
                            <input
                                id="week-end-date"
                                type="date"
                                wire:model="end_date"
                                required
                                aria-invalid="{{ $errors->has('end_date') ? 'true' : 'false' }}"
                                @error('end_date') aria-describedby="week-end-error" @enderror
                                class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('end_date') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"
                            />
                            @error('end_date')
                                <p id="week-end-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="week-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas (opcional)</label>
                        <textarea
                            id="week-notes"
                            wire:model="notes"
                            rows="2"
                            placeholder="Observaciones sobre esta semana…"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"
                        ></textarea>
                    </div>

                    <p class="text-xs text-slate-400">
                        Al guardar, se creará automáticamente una entrada por cada trabajador activo.
                    </p>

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
                        class="inline-flex min-w-28 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800"
                    >
                        <span wire:loading.remove wire:target="save">Crear semana</span>
                        <span wire:loading wire:target="save" class="inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Creando…
                        </span>
                    </button>
                </div>
            </form>

        </div>
    </flux:modal>
</div>
