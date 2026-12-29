@props([
    'active' => 'user',
    'fullWidth' => false,
])

@php
    $isAdmin = $active === 'admin';
    $activeStyle = 'background: var(--primary-500, var(--color-amber-500, #f59e0b)); color: var(--gray-950, #09090b); text-decoration: none;';
    $inactiveStyle = 'color: var(--gray-500, var(--color-ink-muted, #737373)); text-decoration: none;';
@endphp

@if (auth()->user()?->hasRole('Admin'))
    <nav
        data-test="panel-switcher"
        aria-label="{{ __('Switch between admin and user views') }}"
        {{ $attributes->merge([
            'style' => 'display: '.($fullWidth ? 'grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%' : 'inline-flex').'; align-items: center; flex-shrink: 0; padding: 3px; border-radius: 9999px; background: color-mix(in srgb, var(--gray-500, #737373) 18%, transparent); font-size: 0.75rem; font-weight: 600; line-height: 1;',
        ]) }}
    >
        <a
            href="{{ route('filament.admin.home') }}"
            @if ($isAdmin) aria-current="page" @endif
            style="display: inline-flex; align-items: center; justify-content: center;{{ $fullWidth ? ' width: 100%;' : '' }} padding: 0.375rem 0.75rem; border-radius: 9999px; {{ $isAdmin ? $activeStyle : $inactiveStyle }}"
        >
            {{ __('Admin') }}
        </a>
        <a
            href="{{ route('crosswords.index') }}"
            @if (! $isAdmin) aria-current="page" wire:navigate @endif
            style="display: inline-flex; align-items: center; justify-content: center;{{ $fullWidth ? ' width: 100%;' : '' }} padding: 0.375rem 0.75rem; border-radius: 9999px; {{ ! $isAdmin ? $activeStyle : $inactiveStyle }}"
        >
            {{ __('User') }}
        </a>
    </nav>
@endif
