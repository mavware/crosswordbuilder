@props([
    'fullWidth' => false,
])

@if (auth()->user()?->hasRole('Admin'))
    <nav
        data-test="panel-switcher"
        aria-label="{{ __('Switch between admin and user views') }}"
        {{ $attributes->class([
            'shrink-0 items-center rounded-full bg-zinc-500/15 p-[3px] text-xs leading-none font-semibold',
            'grid w-full grid-cols-2' => $fullWidth,
            'inline-flex' => ! $fullWidth,
        ]) }}
    >
        <a
            href="{{ route('filament.admin.home') }}"
            @class([
                'text-ink-muted hover:text-ink inline-flex items-center justify-center rounded-full px-3 py-1.5 transition-colors focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400',
                'w-full' => $fullWidth,
            ])
        >
            {{ __('Admin') }}
        </a>
        <a
            href="{{ route('crosswords.index') }}"
            aria-current="page"
            wire:navigate
            @class([
                'inline-flex items-center justify-center rounded-full bg-amber-500 px-3 py-1.5 text-zinc-950 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400 dark:bg-amber-400',
                'w-full' => $fullWidth,
            ])
        >
            {{ __('User') }}
        </a>
    </nav>
@endif
