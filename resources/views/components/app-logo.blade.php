@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Alog-Pinas" {{ $attributes }}>
        <x-slot name="logo" class="flex size-9 items-center justify-center rounded-lg bg-teal-300 text-sm font-black text-zinc-950">AP</x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Alog-Pinas" {{ $attributes }}>
        <x-slot name="logo" class="flex size-9 items-center justify-center rounded-lg bg-teal-300 text-sm font-black text-zinc-950">AP</x-slot>
    </flux:brand>
@endif
