<?php

use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

test('non-admin users cannot access admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

test('guest users are redirected to login', function () {
    $this->get('/admin')
        ->assertRedirect('/admin/login');
});

test('admin users can access admin panel', function () {
    Role::findOrCreate('Admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->get('/admin');

    expect($response->getStatusCode())->not->toBe(403)
        ->and($response->getStatusCode())->not->toBe(401);
});

test('admin panel shows the admin/user switcher linking to both homepages', function () {
    Role::findOrCreate('Admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $html = $this->actingAs($admin)
        ->followingRedirects()
        ->get('/admin')
        ->assertOk()
        ->assertSee('data-test="panel-switcher"', false)
        ->assertSee('fi-panel-switcher-mobile', false)
        ->assertSee('href="'.filament()->getUrl().'"', false)
        ->assertSee('href="'.route('crosswords.index').'"', false)
        ->getContent();

    $topbarEnd = Str::before(Str::after($html, 'class="fi-topbar-end"'), '</nav>');

    expect($topbarEnd)
        ->toContain('fi-panel-switcher-mobile')
        ->toContain('href="'.filament()->getUrl().'"')
        ->toContain('href="'.route('crosswords.index').'"')
        ->toMatch('/<a[^>]*href="'.preg_quote(filament()->getUrl(), '/').'"[^>]*aria-current="page"[^>]*>/s')
        ->not->toMatch('/<a[^>]*href="'.preg_quote(route('crosswords.index'), '/').'"[^>]*aria-current="page"[^>]*>/s');
});

test('admin panel does not render the global search bar', function () {
    Role::findOrCreate('Admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->followingRedirects()
        ->get('/admin')
        ->assertOk()
        ->assertDontSee('fi-global-search', false);
});

test('admin panel user menu matches the user dashboard menu items', function () {
    Role::findOrCreate('Admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $html = $this->actingAs($admin)
        ->followingRedirects()
        ->get('/admin')
        ->assertOk()
        ->getContent();

    $userMenu = Str::before(Str::after($html, 'fi-dropdown fi-user-menu'), '</nav>');

    expect($userMenu)
        ->toContain($admin->initials())
        ->toContain($admin->name)
        ->toContain($admin->email)
        ->toContain('fi-theme-switcher')
        ->toContain('href="'.route('favorites.index').'"')
        ->toContain('href="'.route('constructors.index').'"')
        ->toContain('href="'.route('help.index').'"')
        ->toContain('href="'.route('support.index').'"')
        ->toContain('href="'.route('profile.edit').'"')
        ->toContain(__('Log out'))
        ->not->toContain('href="'.url('/dashboard').'"');

    expect($html)
        ->toContain(':root:not(.dark) .fi-dropdown-list-item-label { color: var(--gray-950); }')
        ->toContain(':root:not(.dark) .fi-dropdown-list-item > .fi-icon { color: var(--gray-600); }');
});
