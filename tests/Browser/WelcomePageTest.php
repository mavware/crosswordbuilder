<?php

it('switches hero copy on mobile when toggling between Build and Solve', function () {
    $page = visit('/')->on()->mobile()->assertNoJavaScriptErrors();

    $page->assertSeeIn('h1.font-display', 'Build a crossword')
        ->assertDontSee('in ten minutes.')
        ->assertDontSee('Browse tons of puzzles')
        ->assertScript("document.querySelector('h1.font-display').innerText.trim()", 'Build a crossword')
        ->click('Solve')
        ->assertSeeIn('h1.font-display', 'Browse tons of puzzles')
        ->assertScript("document.querySelector('h1.font-display').innerText.trim()", 'Browse tons of puzzles')
        ->click('Build')
        ->assertSeeIn('h1.font-display', 'Build a crossword')
        ->assertDontSee('Browse tons of puzzles')
        ->assertScript("document.querySelector('h1.font-display').innerText.trim()", 'Build a crossword');
});

it('keeps the build hero headline on desktop when toggling to Solve', function () {
    $page = visit('/')->resize(1280, 900)->assertNoJavaScriptErrors();

    $page->assertSee('Build a crossword')
        ->click('Solve')
        ->assertSee('Build a crossword')
        ->assertSee('Browse tons of puzzles.')
        ->assertDontSee('Solve a crossword');
});
