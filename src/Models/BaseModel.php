<?php
declare(strict_types=1);
namespace App\Models;

use App\Support\Database;
use PDO;

abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /** Escape LIKE wildcards so user text is matched literally. */
    protected function like(string $text): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text) . '%';
    }
}
