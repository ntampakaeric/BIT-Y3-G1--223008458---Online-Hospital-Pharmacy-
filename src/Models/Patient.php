<?php
declare(strict_types=1);
namespace App\Models;

final class Patient extends BaseModel
{
    public function list(string $search = ''): array
    {
        $sql = 'SELECT patient_id, full_name, dob, phone FROM patients';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE full_name LIKE :name OR phone LIKE :phone';
            $params[':name'] = $this->like($search);
            $params[':phone'] = $this->like($search);
        }
        $st = $this->db->prepare($sql . ' ORDER BY full_name');
        $st->execute($params);
        return $st->fetchAll();
    }

    public function options(): array
    {
        return $this->db->query('SELECT patient_id, full_name FROM patients ORDER BY full_name')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT patient_id, full_name, dob, phone FROM patients WHERE patient_id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO patients (full_name, dob, phone) VALUES (:name, :dob, :phone)');
        $st->execute([':name' => $d['full_name'], ':dob' => $d['dob'], ':phone' => $d['phone']]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE patients SET full_name = :name, dob = :dob, phone = :phone WHERE patient_id = :id'
        );
        $st->execute([':name' => $d['full_name'], ':dob' => $d['dob'], ':phone' => $d['phone'], ':id' => $id]);
    }

    /** Returns number of deleted rows; throws PDOException if referenced (FK RESTRICT). */
    public function delete(int $id): int
    {
        $st = $this->db->prepare('DELETE FROM patients WHERE patient_id = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount();
    }
}
