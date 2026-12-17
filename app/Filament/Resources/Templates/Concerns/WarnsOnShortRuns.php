<?php

declare(strict_types=1);

namespace App\Filament\Resources\Templates\Concerns;

use Closure;
use Filament\Actions\Action;
use Illuminate\Support\HtmlString;

/**
 * Wraps the Save/Create button on Template edit/create pages with a confirmation
 * modal that fires only when the grid contains runs of open cells shorter
 * than the configured `min_word_length`. The user can either go back and
 * fix the grid, or save anyway.
 *
 * Bars in `styles` are intentionally ignored here — short runs are detected
 * by black-square boundaries only, matching the legacy `validateMinWordLength`
 * behavior. If bar-aware checking is wanted later, switch to GridNumberer.
 */
trait WarnsOnShortRuns
{
    protected function withShortRunsWarning(Action $action, Closure $submit): Action
    {
        return $action
            ->submit(null)
            ->action($submit)
            ->requiresConfirmation()
            ->modalHidden(fn (): bool => count($this->shortRuns()) === 0)
            ->modalIcon('heroicon-o-exclamation-triangle')
            ->modalIconColor('warning')
            ->modalHeading('Short words detected')
            ->modalDescription(fn () => $this->shortRunsDescription())
            ->modalSubmitActionLabel('Save anyway')
            ->modalCancelActionLabel('Go back and fix');
    }

    /**
     * @return list<array{direction: 'across'|'down', row: int, col: int, length: int}>
     */
    private function shortRuns(): array
    {
        $data = $this->data ?? [];
        $grid = $data['grid'] ?? null;
        $width = is_numeric($data['width'] ?? null) ? (int) $data['width'] : 0;
        $height = is_numeric($data['height'] ?? null) ? (int) $data['height'] : 0;
        $minLength = is_numeric($data['min_word_length'] ?? null) ? (int) $data['min_word_length'] : 3;

        if ($minLength < 2 || ! is_array($grid) || $width < 1 || $height < 1) {
            return [];
        }

        /** @var list<array{direction: 'across'|'down', row: int, col: int, length: int}> $runs */
        $runs = [];

        for ($r = 0; $r < $height; $r++) {
            $row = is_array($grid[$r] ?? null) ? $grid[$r] : [];
            $start = null;
            for ($c = 0; $c <= $width; $c++) {
                $isOpen = $c < $width && (($row[$c] ?? '#') !== '#');
                if ($isOpen && $start === null) {
                    $start = $c;
                } elseif (! $isOpen && $start !== null) {
                    $length = $c - $start;
                    if ($length < $minLength) {
                        $runs[] = ['direction' => 'across', 'row' => $r, 'col' => $start, 'length' => $length];
                    }
                    $start = null;
                }
            }
        }

        for ($c = 0; $c < $width; $c++) {
            $start = null;
            for ($r = 0; $r <= $height; $r++) {
                $row = $r < $height && is_array($grid[$r] ?? null) ? $grid[$r] : null;
                $isOpen = $row !== null && (($row[$c] ?? '#') !== '#');
                if ($isOpen && $start === null) {
                    $start = $r;
                } elseif (! $isOpen && $start !== null) {
                    $length = $r - $start;
                    if ($length < $minLength) {
                        $runs[] = ['direction' => 'down', 'row' => $start, 'col' => $c, 'length' => $length];
                    }
                    $start = null;
                }
            }
        }

        return $runs;
    }

    private function shortRunsDescription(): HtmlString
    {
        $runs = $this->shortRuns();
        $rawMinLength = $this->data['min_word_length'] ?? 3;
        $minLength = is_numeric($rawMinLength) ? (int) $rawMinLength : 3;

        $items = array_map(
            fn (array $run) => sprintf(
                '<li><span class="font-mono">%s</span> at row %d, col %d &mdash; length %d</li>',
                $run['direction'],
                $run['row'] + 1,
                $run['col'] + 1,
                $run['length'],
            ),
            array_slice($runs, 0, 10),
        );

        $more = count($runs) > 10 ? sprintf('<li>&hellip; and %d more</li>', count($runs) - 10) : '';

        return new HtmlString(sprintf(
            '<p class="mb-2">This grid contains %d run(s) shorter than the minimum word length of %d:</p>'
            .'<ul class="list-disc pl-5 space-y-0.5 text-sm">%s%s</ul>',
            count($runs),
            $minLength,
            implode('', $items),
            $more,
        ));
    }
}
