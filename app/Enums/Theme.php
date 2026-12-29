<?php

declare(strict_types=1);

namespace App\Enums;

enum Theme: string
{
    case Classical = 'classical';
    case Modern = 'modern';

    /**
     * The theme the application is configured to render, falling back to
     * Modern when APP_THEME is unset or names a theme that does not exist.
     */
    public static function current(): self
    {
        $configured = config('app.theme');

        return is_string($configured) ? (self::tryFrom($configured) ?? self::Modern) : self::Modern;
    }

    public function label(): string
    {
        return match ($this) {
            self::Classical => 'Classical',
            self::Modern => 'Modern',
        };
    }

    /**
     * The static SVG mark used where CSS cannot reach: the favicon. The in-page
     * logo is inline SVG driven by the --logo-* tokens instead.
     */
    public function logoFile(): string
    {
        return match ($this) {
            self::Classical => 'logo.svg',
            self::Modern => 'logo-modern.svg',
        };
    }

    /**
     * Inline CSS custom properties for the SVG logo mark and brand text when
     * rendered outside the main app stylesheet (such as the Filament admin panel).
     */
    public function logoCssVariables(): string
    {
        return match ($this) {
            self::Classical => "--logo-fill: #b68235; --logo-ink: #ffffff; --logo-radius: 4px; --logo-font: 'Cormorant Garamond', Georgia, serif; --logo-weight: 600; --logo-brand-font: 'Lora', Georgia, 'Times New Roman', serif; --logo-brand-tracking: 0.012em;",
            self::Modern => "--logo-fill: oklch(76.9% 0.188 70.08); --logo-ink: #ffffff; --logo-radius: 6px; --logo-font: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; --logo-weight: 700; --logo-brand-font: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; --logo-brand-tracking: normal;",
        };
    }

    /**
     * Primary UI font family name for the theme.
     */
    public function fontFamily(): string
    {
        return match ($this) {
            self::Classical => 'Lora',
            self::Modern => 'Instrument Sans',
        };
    }

    /**
     * Bunny Fonts stylesheet URL for the theme's primary UI font.
     */
    public function fontUrl(): string
    {
        return match ($this) {
            self::Classical => 'https://fonts.bunny.net/css?family=lora:400,400i,500,500i,600,600i,700',
            self::Modern => 'https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700',
        };
    }
}
