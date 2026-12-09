<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\Prescription;
use App\Support\Auth;

/** JSON API: GET index.php?route=api-prescriptions&search=...&status=... */
final class ApiController
{
    private function json(int $status, array $body): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
    }

    public function prescriptions(): void
    {
        if (!Auth::check()) {
            $this->json(401, ['message' => 'Authentication required.']);
            return;
        }
        $search = trim((string)($_GET['search'] ?? ''));
        $status = (string)($_GET['status'] ?? '');
        if (mb_strlen($search) > 100) {
            $this->json(400, ['message' => 'Search text is too long (max 100 characters).']);
            return;
        }
        if ($status !== '' && !in_array($status, Prescription::STATUSES, true)) {
            $this->json(400, ['message' => 'Invalid status filter.']);
            return;
        }
        $doctorScope = Auth::role() === 'doctor' ? Auth::id() : null;
        $rows = (new Prescription())->search($search, $status, $doctorScope);
        $this->json(200, ['data' => $rows, 'meta' => ['count' => count($rows)]]);
    }
}
