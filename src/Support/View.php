<?php
declare(strict_types=1);
namespace App\Support;

final class View
{
    public static function render(string $template, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../Views/' . $template . '.php';
        $content = ob_get_clean();
        require __DIR__ . '/../Views/layout.php';
    }
}
