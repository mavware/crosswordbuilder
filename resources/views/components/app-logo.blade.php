@props([
    'sidebar' => false,
    'linked' => true,
    'name' => config('app.name'),
])

@if (! $linked)
    <span {{ $attributes->merge(['style' => 'display: inline-flex; align-items: center; gap: 0.5rem; height: 1.75rem;']) }}>
        <x-app-logo-icon style="height: 1.75rem; width: auto; flex-shrink: 0;" />
        <span style="font-family: var(--logo-brand-font, inherit); font-size: 0.875rem; font-weight: 500; line-height: 1.25rem; letter-spacing: var(--logo-brand-tracking, normal); white-space: nowrap;">{{ $name }}</span>
    </span>
@elseif($sidebar)
    <flux:sidebar.brand name="{{ $name }}" {{ $attributes->merge(['class' => 'flex-1']) }}>
        <x-slot name="logo" class="flex h-8 items-center">
            <x-app-logo-icon class="h-7 w-auto" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="{{ $name }}" {{ $attributes }}>
        <x-slot name="logo" class="flex h-8 items-center">
            <x-app-logo-icon class="h-7 w-auto" />
        </x-slot>
    </flux:brand>
@endif
