<?php

if (! function_exists('copyright')) {
    function copyright(?string $name): string
    {
        return filled($name) ? sprintf('© %s %s', now()->format('Y'), $name) : '';
    }
}

if (! function_exists('app_version')) {
    function app_version(): string
    {
        $version = config('app.version', '1.0.0');

        return is_string($version) ? $version : '1.0.0';
    }
}
