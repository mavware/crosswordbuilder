<?php

use App\Enums\Theme;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('welcome page nav shows the logo followed by the app name', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder([
            '<svg viewBox="0 0 32 32" role="img" aria-label="'.config('app.name').'" data-app-logo',
            config('app.name').'</span>',
        ], false);
});

test('dashboard brand shows the logo followed by the app name', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('crosswords.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'data-flux-sidebar-brand',
            '<svg viewBox="0 0 32 32" role="img" aria-label="'.config('app.name').'" data-app-logo',
            config('app.name'),
        ], false);
});

test('the inline logo is drawn from the theme tokens rather than a fixed colour', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('fill: var(--logo-fill)', false)
        ->assertSee('font-family: var(--logo-font)', false)
        ->assertDontSee('<img src="'.asset('logo.svg').'"', false);
});

test('the logo letters are white in every theme', function () {
    foreach (['classical', 'modern'] as $theme) {
        expect(file_get_contents(resource_path("css/themes/$theme.css")))
            ->toMatch('/--logo-ink:\s*#ffffff;/', "The $theme theme's --logo-ink token is not white");
    }

    foreach (['logo.svg', 'logo-modern.svg'] as $file) {
        expect(file_get_contents(public_path($file)))
            ->toMatch('/<text[^>]*fill="#ffffff"/', "The $file favicon letters are not white");
    }
});

test('admin panel brand uses the shared app logo component', function () {
    Role::findOrCreate('Admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $html = $this->actingAs($admin)
        ->followingRedirects()
        ->get('/admin')
        ->assertOk()
        ->assertSeeInOrder([
            'class="fi-logo"',
            '<svg viewBox="0 0 32 32" role="img" aria-label="'.config('app.name').'" data-app-logo',
            config('app.name'),
        ], false)
        ->assertSee('--logo-fill:', false)
        ->assertSee('--topbar-height: 3.5rem;', false)
        ->assertSee('.fi-topbar { padding-inline: 0.75rem; }', false)
        ->assertSee('.fi-topbar-start .fi-logo { margin-inline-start: 0; }', false)
        ->assertSee('.fi-logo { font-weight: 500;', false)
        ->assertSee('font-weight: 500;', false)
        ->assertSee(asset(Theme::current()->logoFile()), false)
        ->assertSee("--font-family: '".Theme::current()->fontFamily()."';", false)
        ->assertSee(Theme::current()->fontUrl(), false)
        ->getContent();

    preg_match('/<div[^>]*class="fi-logo"[^>]*>.*?<\/div>/s', $html, $logo);

    expect($logo)->not->toBeEmpty()
        ->and($logo[0])->not->toContain('<a ');
});

test('admin panel uses the active theme font', function (string $theme, string $expectedFont) {
    config(['app.theme' => $theme]);

    Role::findOrCreate('Admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->followingRedirects()
        ->get('/admin')
        ->assertOk()
        ->assertSee("--font-family: '{$expectedFont}';", false)
        ->assertSee(Theme::current()->fontUrl(), false);
})->with([
    'classical' => ['classical', 'Lora'],
    'modern' => ['modern', 'Instrument Sans'],
]);
