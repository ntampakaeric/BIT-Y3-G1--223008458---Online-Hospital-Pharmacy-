<?php
declare(strict_types=1);
namespace App\Models;

final class Prescription extends BaseModel
{
    public const STATUSES = ['pending', 'verified', 'dispensed', 'rejected'];

    public function search(string $q, string $status, ?int $doctorId, ?int $patientId = null): array
    {
        $sql = 'SELECT p.prescription_id, p.issued_date, p.status,
                       pt.full_name AS patient_name, u.username AS doctor_name,
                       (SELECT COUNT(*) FROM prescription_items i WHERE i.prescription_id = p.prescription_id) AS item_count
                FROM prescriptions p
                JOIN patients pt ON pt.patient_id = p.patient_id
                JOIN users u ON u.user_id = p.doctor_id
                WHERE 1 = 1';
        $params = [];
        if ($doctorId !== null) {
            $sql .= ' AND p.doctor_id = :doctor';
            $params[':doctor'] = $doctorId;
        }
        if ($patientId !== null) {
            $sql .= ' AND p.patient_id = :patient';
            $params[':patient'] = $patientId;
        }
        if ($status !== '') {
            $sql .= ' AND p.status = :status';
            $params[':status'] = $status;
        }
        if ($q !== '') {
            $sql .= ' AND (pt.full_name LIKE :q1 OR EXISTS (
                        SELECT 1 FROM prescription_items i2
                        WHERE i2.prescription_id = p.prescription_id AND i2.medicine_name LIKE :q2))';
            $params[':q1'] = $this->like($q);
            $params[':q2'] = $this->like($q);
        }
        $st = $this->db->prepare($sql . ' ORDER BY p.issued_date DESC, p.prescription_id DESC');
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT p.*, pt.full_name AS patient_name, pt.dob AS patient_dob, pt.phone AS patient_phone,
                    u.username AS doctor_name
             FROM prescriptions p
             JOIN patients pt ON pt.patient_id = p.patient_id
             JOIN users u ON u.user_id = p.doctor_id
             WHERE p.prescription_id = :id'
        );
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function items(int $id): array
    {
        $st = $this->db->prepare(
            'SELECT item_id, medicine_name, dosage, quantity, quantity_dispensed
             FROM prescription_items WHERE prescription_id = :id ORDER BY item_id'
        );
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }

    public function create(array $d, array $items): int
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                "INSERT INTO prescriptions (patient_id, doctor_id, issued_date, status)
                 VALUES (:patient, :doctor, :date, 'pending')"
            );
            $st->execute([':patient' => $d['patient_id'], ':doctor' => $d['doctor_id'], ':date' => $d['issued_date']]);
            $id = (int)$this->db->lastInsertId();
            $this->insertItems($id, $items);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $d, array $items): void
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                "UPDATE prescriptions SET patient_id = :patient, issued_date = :date
                 WHERE prescription_id = :id AND status = 'pending'"
            );
            $st->execute([':patient' => $d['patient_id'], ':date' => $d['issued_date'], ':id' => $id]);
            $del = $this->db->prepare('DELETE FROM prescription_items WHERE prescription_id = :id');
            $del->execute([':id' => $id]);
            $this->insertItems($id, $items);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): int
    {
        $st = $this->db->prepare("DELETE FROM prescriptions WHERE prescription_id = :id AND status = 'pending'");
        $st->execute([':id' => $id]);
        return $st->rowCount();
    }

    public function setStatus(int $id, string $from, string $to): bool
    {
        $st = $this->db->prepare('UPDATE prescriptions SET status = :to WHERE prescription_id = :id AND status = :from');
        $st->execute([':to' => $to, ':id' => $id, ':from' => $from]);
        return $st->rowCount() === 1;
    }

    /** verified -> dispensed and mark every item as fully dispensed, atomically. */
    public function dispense(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                "UPDATE prescriptions SET status = 'dispensed' WHERE prescription_id = :id AND status = 'verified'"
            );
            $st->execute([':id' => $id]);
            if ($st->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $it = $this->db->prepare(
                'UPDATE prescription_items SET quantity_dispensed = quantity WHERE prescription_id = :id'
            );
            $it->execute([':id' => $id]);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function insertItems(int $prescriptionId, array $items): void
    {
        $st = $this->db->prepare(
            'INSERT INTO prescription_items (prescription_id, medicine_name, dosage, quantity)
             VALUES (:pid, :name, :dosage, :qty)'
        );
        foreach ($items as $it) {
            $st->execute([
                ':pid'    => $prescriptionId,
                ':name'   => $it['medicine_name'],
                ':dosage' => $it['dosage'],
                ':qty'    => $it['quantity'],
            ]);
        }
    }
}
