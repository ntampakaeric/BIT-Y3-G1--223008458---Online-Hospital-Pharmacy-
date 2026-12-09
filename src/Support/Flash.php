<?php
declare(strict_types=1);
namespace App\Support;

final class Flash
{
    public static function add(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
    }

    /** Read and remove all messages (shown exactly once). */
    public static function pull(): array
    {
        $all = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $all;
    }
}
