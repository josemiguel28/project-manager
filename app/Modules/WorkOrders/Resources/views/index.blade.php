<div class="mx-auto max-w-7xl space-y-6">

    <x-ui.page-header
        title="Parker's Job Store"
        subtitle="Registro de órdenes de servicio, facturación y estado por tienda."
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
                Nueva orden
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <livewire:work-orders.stats />
    <livewire:work-orders.table />
    <livewire:work-orders.form />

</div>
