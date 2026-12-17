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
     * @param  array<string, array{shapebg?: string, bars?: list<string>}>|null  $styles  Sparse cell styles keyed by "row,col"
     * @param  array<string, mixed>|null  $metadata  Additional format-specific metadata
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
        return new self(
            width: $data['width'],
            height: $data['height'],
            grid: $data['grid'],
            solution: $data['solution'],
            clues_across: $data['clues_across'],
            clues_down: $data['clues_down'],
            title: $data['title'] ?? null,
            author: $data['author'] ?? null,
            copyright: $data['copyright'] ?? null,
            notes: $data['notes'] ?? null,
            kind: $data['kind'] ?? 'https://ipuz.org/crossword#1',
            styles: $data['styles'] ?? null,
            metadata: $data['metadata'] ?? null,
            prefilled: $data['prefilled'] ?? null,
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
