<?php

declare(strict_types=1);

namespace CrosswordBuilder\CrosswordIO;

readonly class Crossword
{
    /**
     * @param  array<int, array<int, mixed>>  $grid  Numbered grid cells (int|'#'|null|0)
     * @param  array<int, array<int, string|null>>  $solution  Solution letters (string|'#'|null|'')
     * @param  array<int, array{number: int, clue: string}>  $clues_across
     * @param  array<int, array{number: int, clue: string}>  $clues_down
     * @param  array<string, array{shapebg?: string, bars?: list<string>, number?: int}>|null  $styles  Sparse cell styles keyed by "row,col"
     * @param  array<string, mixed>|null  $metadata  Additional format-specific metadata
     * @param  array<int, array<int, mixed>>|null  $prefilled
     */
    public function __construct(
        public int $width,
        public int $height,
        public array $grid,
        public array $solution,
        public array $clues_across,
        public array $clues_down,
        public ?string $title = null,
        public ?string $author = null,
        public ?string $copyright = null,
        public ?string $notes = null,
        public string $kind = 'https://ipuz.org/crossword#1',
        public ?array $styles = null,
        public ?array $metadata = null,
        public ?array $prefilled = null,
    ) {}

    /**
     * Create a Crossword from an importer result array.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, array<int, mixed>> $grid */
        $grid = is_array($data['grid'] ?? null) ? $data['grid'] : [];
        /** @var array<int, array<int, string|null>> $solution */
        $solution = is_array($data['solution'] ?? null) ? $data['solution'] : [];
        /** @var array<int, array{number: int, clue: string}> $cluesAcross */
        $cluesAcross = is_array($data['clues_across'] ?? null) ? $data['clues_across'] : [];
        /** @var array<int, array{number: int, clue: string}> $cluesDown */
        $cluesDown = is_array($data['clues_down'] ?? null) ? $data['clues_down'] : [];
        /** @var array<string, array{shapebg?: string, bars?: list<string>, number?: int}>|null $styles */
        $styles = is_array($data['styles'] ?? null) ? $data['styles'] : null;
        /** @var array<string, mixed>|null $metadata */
        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : null;
        /** @var array<int, array<int, mixed>>|null $prefilled */
        $prefilled = is_array($data['prefilled'] ?? null) ? $data['prefilled'] : null;

        return new self(
            width: is_int($data['width'] ?? null) ? $data['width'] : 0,
            height: is_int($data['height'] ?? null) ? $data['height'] : 0,
            grid: $grid,
            solution: $solution,
            clues_across: $cluesAcross,
            clues_down: $cluesDown,
            title: is_string($data['title'] ?? null) ? $data['title'] : null,
            author: is_string($data['author'] ?? null) ? $data['author'] : null,
            copyright: is_string($data['copyright'] ?? null) ? $data['copyright'] : null,
            notes: is_string($data['notes'] ?? null) ? $data['notes'] : null,
            kind: is_string($data['kind'] ?? null) ? $data['kind'] : 'https://ipuz.org/crossword#1',
            styles: $styles,
            metadata: $metadata,
            prefilled: $prefilled,
        );
    }

    public function hasVoidCells(): bool
    {
        return array_any($this->solution, fn ($row) => array_any($row, fn ($cell) => $cell === null));
    }

    public function hasBars(): bool
    {
        return array_any($this->styles ?? [], fn ($style) => ! empty($style['bars']));
    }

    public function hasNonLatin1Content(): bool
    {
        $pattern = '/[^\x00-\xFF]/u';

        if (array_any(
            $this->solution,
            fn ($row) => array_any($row, fn ($cell) => is_string($cell) && preg_match($pattern, $cell))
        )) {
            return true;
        }

        if (array_any(
            array_merge($this->clues_across, $this->clues_down),
            fn ($clue): bool => (bool) preg_match($pattern, $clue['clue'])
        )) {
            return true;
        }

        return array_any([$this->title, $this->author, $this->copyright, $this->notes],
            fn ($field) => is_string($field) && preg_match($pattern, $field));
    }

    /**
     * Convert to a plain array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'author' => $this->author,
            'copyright' => $this->copyright,
            'notes' => $this->notes,
            'width' => $this->width,
            'height' => $this->height,
            'kind' => $this->kind,
            'grid' => $this->grid,
            'solution' => $this->solution,
            'clues_across' => $this->clues_across,
            'clues_down' => $this->clues_down,
            'styles' => $this->styles,
            'metadata' => $this->metadata,
            'prefilled' => $this->prefilled,
        ];
    }
}
