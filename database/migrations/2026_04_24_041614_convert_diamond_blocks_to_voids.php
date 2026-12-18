<?php

declare(strict_types=1);

use App\Enums\PuzzleType;
use CrosswordBuilder\CrosswordIO\GridNumberer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $diamondCells = function (int $width, int $height): array {
            $centerR = intdiv($height, 2);
            $set = [];
            for ($r = 0; $r < $height; $r++) {
                for ($c = 0; $c < $width; $c++) {
                    $distance = abs($r - $centerR) + abs($c - intdiv($width, 2));
                    if ($distance > $centerR) {
                        $set[$r.','.$c] = true;
                    }
                }
            }

            return $set;
        };

        $numberer = app(GridNumberer::class);

        DB::table('crosswords')
            ->where('puzzle_type', PuzzleType::Diamond->value)
            ->orderBy('id')
            ->each(function (object $row) use ($diamondCells, $numberer): void {
                $grid = is_string($row->grid ?? null) ? json_decode($row->grid, true) : null;
                $solution = is_string($row->solution ?? null) ? json_decode($row->solution, true) : null;
                if (! is_array($grid) || ! is_array($solution)) {
                    return;
                }

                /** @var array<int, mixed> $grid */
                /** @var array<int, array<int, mixed>> $solution */
                $width = is_numeric($row->width ?? null) ? (int) $row->width : 0;
                $height = is_numeric($row->height ?? null) ? (int) $row->height : 0;
                $diamondMask = $diamondCells($width, $height);
                $changed = false;

                foreach ($grid as $r => $rowCells) {
                    if (! is_array($rowCells)) {
                        continue;
                    }

                    foreach ($rowCells as $c => $cell) {
                        if (isset($diamondMask[$r.','.$c]) && $cell === '#') {
                            $rowCells[$c] = null;
                            $grid[$r] = $rowCells;
                            $solution[$r][$c] = null;
                            $changed = true;
                        }
                    }
                }

                if (! $changed) {
                    return;
                }

                /** @var array<int, array<int, mixed>> $typedGrid */
                $typedGrid = $grid;
                $rawStyles = is_string($row->styles ?? null) ? json_decode($row->styles, true) : null;
                /** @var array<string, array<string, mixed>> $styles */
                $styles = is_array($rawStyles) ? $rawStyles : [];
                $result = $numberer->number($typedGrid, $width, $height, $styles);

                DB::table('crosswords')
                    ->where('id', $row->id ?? null)
                    ->update([
                        'grid' => json_encode($result['grid']),
                        'solution' => json_encode($solution),
                    ]);
            });
    }

    public function down(): void
    {
        // Not reversible — replacing voids with blocks would change puzzle semantics.
    }
};
