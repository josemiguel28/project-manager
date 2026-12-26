<div>
    <flux:modal wire:model="showModal" class="w-full max-w-2xl overflow-hidden !p-0" @close="closeModal">
        <div class="w-full bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ $editingId ? 'Editar orden' : 'Nueva orden' }}
                    </h2>
                    <p class="text-xs text-slate-400">Parker's Job Store</p>
                </div>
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

            <form wire:submit="save">
                <div class="space-y-5 px-6 py-5">

                    <fieldset class="space-y-3">
                        <legend class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Información del trabajo</legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="wo-store-number" class="mb-1 block text-xs font-medium text-slate-700">Store Number <span aria-hidden="true" class="text-rose-500">*</span></label>
                                <input id="wo-store-number" type="text" wire:model="form.store_number" required placeholder="033"
                                    @error('form.store_number') aria-invalid="true" aria-describedby="wo-store-number-err" @enderror
                                    class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.store_number') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"/>
                                @error('form.store_number') <p id="wo-store-number-err" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="wo-site" class="mb-1 block text-xs font-medium text-slate-700">Sitio <span aria-hidden="true" class="text-rose-500">*</span></label>
                                <input id="wo-site" type="text" wire:model="form.site" required placeholder="BLUFFTON"
                                    @error('form.site') aria-invalid="true" aria-describedby="wo-site-err" @enderror
                                    class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.site') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"/>
                                @error('form.site') <p id="wo-site-err" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="wo-service" class="mb-1 block text-xs font-medium text-slate-700">Descripción del servicio <span aria-hidden="true" class="text-rose-500">*</span></label>
                                <textarea id="wo-service" wire:model="form.service_description" required rows="2" placeholder="Descripción breve del trabajo…"
                                    @error('form.service_description') aria-invalid="true" aria-describedby="wo-service-err" @enderror
                                    class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.service_description') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"></textarea>
                                @error('form.service_description') <p id="wo-service-err" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="wo-id" class="mb-1 block text-xs font-medium text-slate-700">Work Order ID <span aria-hidden="true" class="text-rose-500">*</span></label>
                                <input id="wo-id" type="text" wire:model="form.work_order_id" required autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="WOT0141360"
                                    @error('form.work_order_id') aria-invalid="true" aria-describedby="wo-id-err" @enderror
                                    class="w-full rounded-lg border px-3 py-2 font-mono text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.work_order_id') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"/>
                                @error('form.work_order_id') <p id="wo-id-err" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="wo-gmail" class="mb-1 block text-xs font-medium text-slate-700">Link Gmail</label>
                                <input id="wo-gmail" type="url" wire:model="form.gmail_link" autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="https://mail.google.com/…"
                                    @error('form.gmail_link') aria-invalid="true" aria-describedby="wo-gmail-err" @enderror
                                    class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.gmail_link') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"/>
                                @error('form.gmail_link') <p id="wo-gmail-err" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>

                    <hr class="border-slate-100">

                    <fieldset class="space-y-3">
                        <legend class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Asignación y fechas</legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="wo-assigned" class="mb-1 block text-xs font-medium text-slate-700">Asignado a</label>
                                <input id="wo-assigned" type="text" wire:model="form.assigned_name" placeholder="Nombre del técnico"
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                            </div>
                            <div>
                                <label for="wo-status" class="mb-1 block text-xs font-medium text-slate-700">Estado <span aria-hidden="true" class="text-rose-500">*</span></label>
                                <select id="wo-status" wire:model="form.status"
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5">
                                    @foreach (\App\Modules\WorkOrders\Enums\WorkOrderStatus::cases() as $statusCase)
                                        <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="wo-start" class="mb-1 block text-xs font-medium text-slate-700">Fecha de inicio</label>
                                <input id="wo-start" type="date" wire:model="form.date_started"
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                                @error('form.date_started') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="wo-done" class="mb-1 block text-xs font-medium text-slate-700">Fecha de finalización</label>
                                <input id="wo-done" type="date" wire:model="form.day_done"
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                                @error('form.day_done') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>

                    <hr class="border-slate-100">

                    <fieldset class="space-y-3">
                        <legend class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Facturación</legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="wo-amount" class="mb-1 block text-xs font-medium text-slate-700">Monto</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">$</span>
                                    <input id="wo-amount" type="number" step="0.01" min="0" wire:model="form.amount" placeholder="0.00"
                                        class="w-full rounded-lg border border-slate-200 py-2 pl-7 pr-3 text-sm tabular-nums text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                                </div>
                                @error('form.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="wo-invoice" class="mb-1 block text-xs font-medium text-slate-700">Número de Invoice</label>
                                <input id="wo-invoice" type="text" wire:model="form.invoice_number" placeholder="INV-1042"
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"/>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="wo-invoice-link" class="mb-1 block text-xs font-medium text-slate-700">Link Invoice QuickBooks</label>
                                <input id="wo-invoice-link" type="url" wire:model="form.invoice_link" autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="https://app.qbo.intuit.com/…"
                                    @error('form.invoice_link') aria-invalid="true" aria-describedby="wo-invoice-link-err" @enderror
                                    class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5 {{ $errors->has('form.invoice_link') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200' }}"/>
                                @error('form.invoice_link') <p id="wo-invoice-link-err" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>

                    <hr class="border-slate-100">

                    <div>
                        <label for="wo-notes" class="mb-1 block text-xs font-medium text-slate-700">Notas del cliente</label>
                        <textarea id="wo-notes" wire:model="form.notes" rows="2" placeholder="Comentarios u observaciones adicionales…"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/5"></textarea>
                    </div>

                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-900"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-w-28 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white transition-colors hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
                    >
                        <span wire:loading.remove wire:target="save">Guardar orden</span>
                        <span wire:loading wire:target="save">Guardando…</span>
                    </button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
