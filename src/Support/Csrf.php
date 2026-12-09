<?php
declare(strict_types=1);
namespace App\Support;

final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . e(self::token()) . '">';
    }

    public static function verify($submitted): bool
    {
        $expected = $_SESSION['csrf'] ?? '';
        return $expected !== '' && is_string($submitted) && hash_equals($expected, $submitted);
    }
}
