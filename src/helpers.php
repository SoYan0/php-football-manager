<?php

declare(strict_types=1);

use App\Core\BaseUrl;

/**
 * Escapes a value for safe output inside HTML (XSS protection, NFR-05).
 */
function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }
    if (is_bool($value)) {
        return $value ? '1' : '0';
    }
    if (!is_scalar($value) && !$value instanceof Stringable) {
        return '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formats an amount of euros, e.g. 1500000 -> "€1.50M".
 */
function money(int $euros): string
{
    if (abs($euros) >= 1_000_000) {
        return '€' . number_format($euros / 1_000_000, 2) . 'M';
    }
    if (abs($euros) >= 1_000) {
        return '€' . number_format($euros / 1_000, 0) . 'K';
    }

    return '€' . $euros;
}

/**
 * Address of a page inside the app, e.g. url('/teams/3'). Works in any folder.
 */
function url(string $path): string
{
    return BaseUrl::to($path);
}
