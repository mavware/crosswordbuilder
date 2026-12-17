<div class="flex items-start max-md:flex-col">
    <nav
        class="max-md:border-hairline max-md:-mx-6 max-md:min-w-0 max-md:self-stretch max-md:border-b max-md:px-6 md:me-10 md:w-[220px] md:pb-4"
        aria-label="{{ __('Settings') }}"
        data-test="settings-nav"
    >
        <ul class="max-md:-mb-px max-md:flex max-md:gap-x-5 max-md:overflow-x-auto md:space-y-0.5">
            @foreach ([
                ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => __('Profile')],
                ['route' => 'billing.index', 'match' => 'billing.*', 'label' => __('Billing')],
                ['route' => 'notifications.edit', 'match' => 'notifications.*', 'label' => __('Notifications')],
                ['route' => 'security.edit', 'match' => 'security.*', 'label' => __('Security')],
                ['route' => 'webhooks.index', 'match' => 'webhooks.*', 'label' => __('Webhooks')],
                ['route' => 'appearance.edit', 'match' => 'appearance.*', 'label' => __('Appearance')],
            ] as $item)
                @php($current = request()->routeIs($item['match']))
                <li class="max-md:shrink-0">
                    <a
                        href="{{ route($item['route']) }}"
                        wire:navigate
                        @if($current) aria-current="page" @endif
                        @class([
                            'font-classical flex items-center font-medium whitespace-nowrap transition-colors focus:outline-none focus-visible:outline-2 focus-visible:outline-amber-400 max-md:focus-visible:-outline-offset-2 md:focus-visible:outline-offset-2',
                            'max-md:border-b-2 max-md:py-3 max-md:text-[15px]',
                            'md:h-9 md:rounded-sm md:border-l-2 md:px-3 md:text-[16px]',
                            'border-amber-ink text-amber-ink md:rounded-l-none md:bg-amber-400/10' => $current,
                            'text-ink-muted hover:text-ink border-transparent' => ! $current,
                        ])
                    >{{ $item['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="flex-1 self-stretch max-md:pt-6">
        <x-page-header :title="$heading ?? ''" :subtitle="$subheading ?? ''" :level="2" size="md" :bleed="false" class="px-0! lg:px-0!" />

        <div class="mt-5 w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
</div>
