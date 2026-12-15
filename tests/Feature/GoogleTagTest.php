<?php

use App\Models\User;

$gtagScript = '<script async src="https://www.googletagmanager.com/gtag/js?id=AW-18331227740"></script>';

test('the google tag appears exactly once on every layout', function (string $route, bool $authenticated) use ($gtagScript) {
    if ($authenticated) {
        $this->actingAs(User::factory()->create());
    }

    $html = $this->get(route($route))->assertOk()->getContent();

    expect(substr_count($html, $gtagScript))->toBe(1)
        ->and(substr_count($html, "gtag('config', 'AW-18331227740')"))->toBe(1);
})->with([
    'welcome page' => ['home', false],
    'public layout (converter)' => ['tools.convert', false],
    'public layout (pdf)' => ['tools.pdf', false],
    'public layout (validate)' => ['tools.validate', false],
    'public layout (maker)' => ['tools.maker', false],
    'auth layout' => ['login', false],
    'app layout' => ['crosswords.index', true],
]);

test('the google tag is not injected into embedded puzzles or error pages', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertDontSee('googletagmanager.com/gtag', false);
});

test('the crossword build page conversion snippet renders once after gtag initialization', function () {
    $this->actingAs(User::factory()->create());

    $html = $this->get(route('crosswords.index'))->assertOk()->getContent();
    $conversionCall = "gtag('event', 'conversion', {'send_to': 'AW-18331227740/gZk4CPG4lM0dENysgaVE'});";

    expect(substr_count($html, $conversionCall))->toBe(1)
        ->and(strpos($html, $conversionCall))->toBeGreaterThan(strpos($html, "gtag('config', 'AW-18331227740')"));
});

test('the crossword build page conversion snippet is not rendered on other pages', function (string $route, bool $authenticated) {
    if ($authenticated) {
        $this->actingAs(User::factory()->create());
    }

    $this->get(route($route))
        ->assertOk()
        ->assertDontSee('AW-18331227740/gZk4CPG4lM0dENysgaVE', false);
})->with([
    'welcome page' => ['home', false],
    'solve page' => ['crosswords.solving', true],
    'public maker page' => ['tools.maker', false],
]);
