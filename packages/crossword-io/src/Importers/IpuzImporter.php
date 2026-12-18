<?php

declare(strict_types=1);

namespace CrosswordBuilder\CrosswordIO\Importers;

use CrosswordBuilder\CrosswordIO\Exceptions\IpuzImportException;
use CrosswordBuilder\CrosswordIO\GridNumberer;

readonly class IpuzImporter
{
    public function __construct(private GridNumberer $numberer) {}

    /**
     * Parse an .ipuz file's contents into a plain array.
     *
     * @return array<string, mixed>
     *
     * @throws IpuzImportException
     */
    public function import(string $contents): array
    {
        $contents = $this->stripCallback($contents);

        $data = json_decode($contents, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            throw new IpuzImportException('Invalid JSON: '.json_last_error_msg());
        }

        /** @var array<string, mixed> $data */
        $this->validate($data);

        /** @var array{width: int, height: int} $dimensions */
        $dimensions = $data['dimensions'];
        $width = $dimensions['width'];
        $height = $dimensions['height'];

        /** @var array<int, array<int, mixed>> $puzzle */
        $puzzle = $data['puzzle'];
        /** @var array<int, array<int, mixed>>|null $rawSolution */
        $rawSolution = is_array($data['solution'] ?? null) ? $data['solution'] : null;
        /** @var array<string, mixed> $rawClues */
        $rawClues = is_array($data['clues'] ?? null) ? $data['clues'] : [];
        /** @var array<int, mixed> $kindList */
        $kindList = is_array($data['kind'] ?? null) ? $data['kind'] : [];

        $grid = $this->parseGrid($puzzle, $width, $height);
        $styles = $this->extractStyles($puzzle, $width, $height);
        $solution = $this->parseSolution($rawSolution, $grid, $width, $height);
        [$cluesAcross, $cluesDown] = $this->parseClues($rawClues);

        $originalGrid = $grid;
        $result = $this->renumber($grid, $width, $height, $cluesAcross, $cluesDown, $styles);

        // Preserve arbitrary numbering from iPuz as custom numbers in styles
        $styles = $this->preserveCustomNumbers($originalGrid, $result['grid'], $width, $height, $styles);

        $metadata = $this->extractMetadata($data);

        return [
            'title' => is_string($data['title'] ?? null) ? $data['title'] : null,
            'author' => is_string($data['author'] ?? null) ? $data['author'] : null,
            'copyright' => is_string($data['copyright'] ?? null) ? $data['copyright'] : null,
            'notes' => is_string($data['notes'] ?? null) ? $data['notes'] : null,
            'width' => $width,
            'height' => $height,
            'kind' => is_string($kindList[0] ?? null) ? $kindList[0] : 'http://ipuz.org/crossword#1',
            'grid' => $result['grid'],
            'solution' => $solution,
            'clues_across' => $result['cluesAcross'],
            'clues_down' => $result['cluesDown'],
            'styles' => $styles ?: null,
            'metadata' => $metadata ?: null,
        ];
    }

    private function stripCallback(string $contents): string
    {
        $contents = trim($contents);

        if (str_starts_with($contents, 'ipuz(') && str_ends_with($contents, ')')) {
            $contents = substr($contents, 5, -1);
        }

        return $contents;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws IpuzImportException
     */
    private function validate(array $data): void
    {
        if (! isset($data['version'])) {
            throw new IpuzImportException('Missing required field: version');
        }

        if (! isset($data['kind']) || ! is_array($data['kind'])) {
            throw new IpuzImportException('Missing required field: kind');
        }

        if (! is_array($data['dimensions'] ?? null) || ! is_int($data['dimensions']['width'] ?? null) || ! is_int($data['dimensions']['height'] ?? null)) {
            throw new IpuzImportException('Missing required field: dimensions (width and height)');
        }

        if (! isset($data['puzzle']) || ! is_array($data['puzzle'])) {
            throw new IpuzImportException('Missing required field: puzzle');
        }

        $width = $data['dimensions']['width'];
        $height = $data['dimensions']['height'];

        if (count($data['puzzle']) !== $height) {
            throw new IpuzImportException('Puzzle grid has '.count($data['puzzle'])." rows, expected $height");
        }

        foreach ($data['puzzle'] as $i => $row) {
            if (! is_array($row) || count($row) !== $width) {
                $rowCount = is_array($row) ? count($row) : 0;

                throw new IpuzImportException("Puzzle row $i has $rowCount columns, expected $width");
            }
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $puzzle
     * @return array<int, array<int, mixed>>
     */
    private function parseGrid(array $puzzle, int $width, int $height): array
    {
        $grid = [];

        for ($row = 0; $row < $height; $row++) {
            $gridRow = [];

            for ($col = 0; $col < $width; $col++) {
                $cell = $puzzle[$row][$col];
                $gridRow[] = $this->normalizeCellValue($cell);
            }

            $grid[] = $gridRow;
        }

        return $grid;
    }

    private function normalizeCellValue(mixed $cell): mixed
    {
        if ($cell === null || $cell === '#') {
            return $cell;
        }

        if (is_array($cell)) {
            $cellValue = $cell['cell'] ?? 0;

            return $cellValue === '#' ? '#' : $cellValue;
        }

        return $cell;
    }

    /**
     * @param  array<int, array<int, mixed>>  $puzzle
     * @return array<string, array<string, mixed>>
     */
    private function extractStyles(array $puzzle, int $width, int $height): array
    {
        $styles = [];

        for ($row = 0; $row < $height; $row++) {
            for ($col = 0; $col < $width; $col++) {
                $cell = $puzzle[$row][$col];

                if (is_array($cell) && is_array($cell['style'] ?? null)) {
                    /** @var array<string, mixed> $cellStyle */
                    $cellStyle = $cell['style'];
                    $styles["$row,$col"] = $cellStyle;
                }
            }
        }

        return $styles;
    }

    /**
     * @param  array<int, array<int, mixed>>|null  $solution
     * @param  array<int, array<int, mixed>>  $grid
     * @return array<int, array<int, string|null>>
     */
    private function parseSolution(?array $solution, array $grid, int $width, int $height): array
    {
        $result = [];

        for ($row = 0; $row < $height; $row++) {
            $resultRow = [];

            for ($col = 0; $col < $width; $col++) {
                if ($grid[$row][$col] === '#') {
                    $resultRow[] = '#';
                } elseif ($grid[$row][$col] === null) {
                    $resultRow[] = null;
                } elseif ($solution !== null && isset($solution[$row][$col])) {
                    $val = $solution[$row][$col];
                    if (is_array($val)) {
                        $nested = $val['value'] ?? '';
                        $resultRow[] = is_scalar($nested) ? (string) $nested : '';
                    } else {
                        $resultRow[] = $val === '#' ? '#' : (is_scalar($val) ? (string) $val : '');
                    }
                } else {
                    $resultRow[] = '';
                }
            }

            $result[] = $resultRow;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $clues
     * @return array{
     *     0: list<array{number?: int, clue: string, cells?: list<array{int, int}>}>,
     *     1: list<array{number?: int, clue: string, cells?: list<array{int, int}>}>
     * }
     */
    private function parseClues(array $clues): array
    {
        $across = $this->parseClueList(is_array($clues['Across'] ?? null) ? $clues['Across'] : []);
        $down = $this->parseClueList(is_array($clues['Down'] ?? null) ? $clues['Down'] : []);

        return [$across, $down];
    }

    /**
     * @param  array<mixed, mixed>  $clueList
     * @return list<array{number?: int, clue: string, cells?: list<array{int, int}>}>
     */
    private function parseClueList(array $clueList): array
    {
        $result = [];

        foreach ($clueList as $entry) {
            if (is_array($entry) && array_is_list($entry) && count($entry) >= 2) {
                $num = $entry[0];
                $text = $entry[1];
                $result[] = [
                    'number' => is_numeric($num) ? (int) $num : 0,
                    'clue' => is_scalar($text) ? (string) $text : '',
                ];
            } elseif (is_array($entry) && isset($entry['number'])) {
                $num = $entry['number'];
                $text = $entry['clue'] ?? '';
                $result[] = [
                    'number' => is_numeric($num) ? (int) $num : 0,
                    'clue' => is_scalar($text) ? (string) $text : '',
                ];
            } elseif (is_array($entry) && isset($entry['label'], $entry['clue'])) {
                $text = $entry['clue'];
                $parsed = [
                    'clue' => is_scalar($text) ? (string) $text : '',
                ];
                if (isset($entry['cells']) && is_array($entry['cells']) && count($entry['cells']) > 0) {
                    $cells = [];
                    foreach ($entry['cells'] as $cellCoord) {
                        if (is_array($cellCoord) && isset($cellCoord[0], $cellCoord[1]) && is_numeric($cellCoord[0]) && is_numeric($cellCoord[1])) {
                            $cells[] = [(int) $cellCoord[0], (int) $cellCoord[1]];
                        }
                    }
                    if ($cells !== []) {
                        $parsed['cells'] = $cells;
                    }
                }
                $result[] = $parsed;
            }
        }

        return $result;
    }

    /**
     * @param  array<int, array<int, mixed>>  $grid
     * @param  list<array{number?: int, clue: string, cells?: list<array{int, int}>}>  $cluesAcross
     * @param  list<array{number?: int, clue: string, cells?: list<array{int, int}>}>  $cluesDown
     * @param  array<string, array<string, mixed>>  $styles
     * @return array{
     *     grid: array<int, array<int, mixed>>,
     *     cluesAcross: array<int, array{number: int, clue: string}>,
     *     cluesDown: array<int, array{number: int, clue: string}>
     * }
     */
    private function renumber(array $grid, int $width, int $height, array $cluesAcross, array $cluesDown, array $styles = []): array
    {
        $result = $this->numberer->number($grid, $width, $height, $styles);

        $finalAcross = $this->matchCluesToSlots($cluesAcross, $result['across']);
        $finalDown = $this->matchCluesToSlots($cluesDown, $result['down']);

        return [
            'grid' => $result['grid'],
            'cluesAcross' => $finalAcross,
            'cluesDown' => $finalDown,
        ];
    }

    /**
     * @param  list<array{number?: int, clue: string, cells?: list<array{int, int}>}>  $clues
     * @param  array<int, array{number: int, row: int, col: int, length: int}>  $slots
     * @return array<int, array{number: int, clue: string}>
     */
    private function matchCluesToSlots(array $clues, array $slots): array
    {
        $cellMap = [];
        $numberMap = [];

        foreach ($clues as $clue) {
            if (isset($clue['number'])) {
                $numberMap[$clue['number']] = $clue['clue'];
            } elseif (isset($clue['cells']) && count($clue['cells']) > 0) {
                $firstCell = $clue['cells'][0];
                $key = $firstCell[1].','.$firstCell[0];
                $cellMap[$key] = $clue['clue'];
            }
        }

        $final = [];
        foreach ($slots as $slot) {
            $clueText = '';

            if (isset($numberMap[$slot['number']])) {
                $clueText = $numberMap[$slot['number']];
            }

            $posKey = $slot['row'].','.$slot['col'];
            if ($clueText === '' && isset($cellMap[$posKey])) {
                $clueText = $cellMap[$posKey];
            }

            $final[] = [
                'number' => $slot['number'],
                'clue' => $clueText,
            ];
        }

        return $final;
    }

    /**
     * Detect cells where the original iPuz number differs from the auto-computed number
     * and store the original as a custom number in styles.
     *
     * @param  array<int, array<int, mixed>>  $originalGrid
     * @param  array<int, array<int, mixed>>  $numberedGrid
     * @param  array<string, array<string, mixed>>  $styles
     * @return array<string, array<string, mixed>>
     */
    private function preserveCustomNumbers(array $originalGrid, array $numberedGrid, int $width, int $height, array $styles): array
    {
        for ($row = 0; $row < $height; $row++) {
            for ($col = 0; $col < $width; $col++) {
                $original = $originalGrid[$row][$col];
                $computed = $numberedGrid[$row][$col];

                if ($original === '#' || $original === null || $original === $computed) {
                    continue;
                }

                if (is_int($original) && $original > 0) {
                    $key = "$row,$col";
                    $styles[$key] = array_merge($styles[$key] ?? [], ['number' => $original]);
                }
            }
        }

        return $styles;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function extractMetadata(array $data): array
    {
        $topLevel = ['version', 'kind', 'dimensions', 'puzzle', 'solution', 'clues',
            'title', 'author', 'copyright', 'notes'];

        return array_filter($data, function ($key) use ($topLevel) {
            return ! in_array($key, $topLevel);
        }, ARRAY_FILTER_USE_KEY);
    }
}
