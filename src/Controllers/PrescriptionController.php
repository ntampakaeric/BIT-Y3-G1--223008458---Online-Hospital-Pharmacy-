<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\{Patient, Prescription};
use App\Services\Validator;
use App\Support\{Auth, Flash, View};

final class PrescriptionController
{
    private Prescription $rx;
    private Patient $patients;

    public function __construct()
    {
        Auth::requireLogin();
        $this->rx = new Prescription();
        $this->patients = new Patient();
    }

    private function doctorScope(): ?int
    {
        return Auth::role() === 'doctor' ? Auth::id() : null;
    }

    /** Load a prescription the current user may see (doctor: own only; pharmacist: all). */
    private function accessible(int $id): array
    {
        $rx = $this->rx->find($id) ?? abort404();
        if (Auth::role() === 'doctor' && (int)$rx['doctor_id'] !== Auth::id()) {
            abort(403, 'You can only access your own prescriptions.');
        }
        return $rx;
    }

    /** Load a prescription the current doctor may modify (own + pending). */
    private function ownedPending(int $id): array
    {
        $rx = $this->accessible($id);
        if ($rx['status'] !== 'pending') {
            Flash::add('error', 'Only pending prescriptions can be changed or deleted.');
            redirect('prescription', ['id' => $id]);
        }
        return $rx;
    }

    public function index(): void
    {
        $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
        $status = (string)($_GET['status'] ?? '');
        if (!in_array($status, Prescription::STATUSES, true)) {
            $status = '';
        }
        $rows = $this->rx->search($q, $status, $this->doctorScope());
        View::render('prescriptions/index', ['title' => 'Prescriptions', 'q' => $q, 'status' => $status, 'rows' => $rows]);
    }

    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $rx = $this->accessible($id);
        View::render('prescriptions/show', ['title' => 'Prescription #' . $id, 'rx' => $rx, 'items' => $this->rx->items($id)]);
    }

    public function form(): void
    {
        Auth::requireRole('doctor');
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $rx = $this->ownedPending($id);
            $old = ['patient_id' => $rx['patient_id'], 'issued_date' => $rx['issued_date'], 'items' => $this->rx->items($id)];
        } else {
            $pid = (int)($_GET['patient_id'] ?? 0);
            $old = ['patient_id' => $pid ?: '', 'issued_date' => date('Y-m-d'), 'items' => [[]]];
        }
        $this->renderForm($id, $old, []);
    }

    public function save(): void
    {
        Auth::requireRole('doctor');
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $this->ownedPending($id);
        }
        $input = [
            'patient_id'  => $_POST['patient_id'] ?? '',
            'issued_date' => is_string($_POST['issued_date'] ?? null) ? trim($_POST['issued_date']) : '',
            'items'       => is_array($_POST['items'] ?? null) ? array_values($_POST['items']) : [],
        ];
        $validIds = array_map('intval', array_column($this->patients->options(), 'patient_id'));
        $errors = Validator::prescription($input, $validIds);
        if ($errors) {
            if (!$input['items']) {
                $input['items'] = [[]];
            }
            $this->renderForm($id, $input, $errors, 422);
            return;
        }
        $data = [
            'patient_id'  => (int)$input['patient_id'],
            'issued_date' => $input['issued_date'],
            'doctor_id'   => Auth::id(),
        ];
        $items = Validator::cleanItems($input['items']);
        if ($id) {
            $this->rx->update($id, $data, $items);
            Flash::add('success', 'Prescription updated.');
        } else {
            $id = $this->rx->create($data, $items);
            Flash::add('success', 'Prescription issued.');
        }
        redirect('prescription', ['id' => $id]);
    }

    public function delete(): void
    {
        Auth::requireRole('doctor');
        $id = (int)($_POST['id'] ?? 0);
        $this->ownedPending($id);
        $n = $this->rx->delete($id);
        Flash::add($n ? 'success' : 'error', $n ? 'Prescription deleted.' : 'Prescription could not be deleted.');
        redirect('prescriptions');
    }

    /** Pharmacist workflow: pending -> verified|rejected, verified -> dispensed. */
    public function status(): void
    {
        Auth::requireRole('pharmacist');
        $id = (int)($_POST['id'] ?? 0);
        $to = (string)($_POST['to'] ?? '');
        $rx = $this->accessible($id);
        $allowed = ['pending' => ['verified', 'rejected'], 'verified' => ['dispensed']];
        if (!in_array($to, $allowed[$rx['status']] ?? [], true)) {
            Flash::add('error', 'That status change is not allowed.');
            redirect('prescription', ['id' => $id]);
        }
        $ok = $to === 'dispensed' ? $this->rx->dispense($id) : $this->rx->setStatus($id, $rx['status'], $to);
        Flash::add($ok ? 'success' : 'error', $ok ? 'Prescription marked as ' . $to . '.' : 'The prescription was changed by someone else. Please review it.');
        redirect('prescription', ['id' => $id]);
    }

    private function renderForm(int $id, array $old, array $errors, int $status = 200): void
    {
        View::render('prescriptions/form', [
            'title'    => $id ? 'Edit prescription' : 'New prescription',
            'id'       => $id,
            'old'      => $old,
            'errors'   => $errors,
            'patients' => $this->patients->options(),
        ], $status);
    }
}
