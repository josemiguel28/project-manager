<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f8fafc] antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-2">
                <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-2.5 font-medium" wire:navigate>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-slate-900 text-white shadow-[0_1px_2px_0_rgba(15,23,42,0.12)]">
                        <x-app-logo-icon class="size-6" />
                    </span>
                    <span class="text-base font-semibold tracking-tight text-slate-900">{{ config('app.name', 'Master Pro LLC') }}</span>
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
