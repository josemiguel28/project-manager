@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Master Pro LLC" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-lg bg-slate-900 text-white shadow-[0_1px_2px_0_rgba(15,23,42,0.12)]">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Master Pro LLC" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-lg bg-slate-900 text-white shadow-[0_1px_2px_0_rgba(15,23,42,0.12)]">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:brand>
@endif
