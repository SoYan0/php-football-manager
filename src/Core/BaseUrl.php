<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Finds the folder the app is opened from, so no URL is hard-coded.
 *
 *   http://localhost:8000/standings                      → base ''
 *   http://localhost/football-manager/standings          → base '/football-manager'
 *   http://localhost/football-manager/public/standings   → base '/football-manager/public'
 *
 * Every link, form action and redirect is built with url() (src/helpers.php).
 */
final class BaseUrl
{
    private static string $base = '';

    /**
     * @param string $path       decoded path of the request (REQUEST_URI)
     * @param string $scriptName decoded SCRIPT_NAME, e.g. /football-manager/public/index.php
     */
    public static function detect(string $path, string $scriptName): string
    {
        $scriptName = str_replace('\\', '/', $scriptName);
        if (basename($scriptName) !== 'index.php') {
            return '';
        }
        $dir = rtrim(dirname($scriptName), '/');
        if ($dir === '' || self::isInside($path, $dir)) {
            return $dir;
        }
        // The root .htaccess forwards to public/ without showing it in the address bar.
        $parent = rtrim(dirname($dir), '/');
        if (basename($dir) === 'public' && self::isInside($path, $parent)) {
            return $parent;
        }

        return '';
    }

    /** Removes the base folder (and an explicit index.php) from the request path. */
    public static function strip(string $path, string $base): string
    {
        $path = '/' . ltrim(substr($path, strlen($base)), '/');
        if ($path === '/index.php' || str_starts_with($path, '/index.php/')) {
            $path = substr($path, strlen('/index.php'));
        }
        $path = rtrim($path, '/');

        return $path === '' ? '/' : $path;
    }

    public static function set(string $base): void
    {
        self::$base = $base;
    }

    /** Address of an app path; folder names are encoded (spaces, Turkish letters). */
    public static function to(string $path): string
    {
        return implode('/', array_map(rawurlencode(...), explode('/', self::$base))) . $path;
    }

    private static function isInside(string $path, string $dir): bool
    {
        return $path === $dir || str_starts_with($path, $dir . '/');
    }
}
