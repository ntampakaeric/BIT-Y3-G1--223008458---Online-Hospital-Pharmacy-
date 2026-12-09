<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\{Patient, Prescription};
use App\Services\Validator;
use App\Support\{Auth, Flash, View};

final class PatientController
{
    private Patient $patients;

    public function __construct()
    {
        Auth::requireLogin();
        $this->patients = new Patient();
    }

    public function index(): void
    {
        $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
        View::render('patients/index', ['title' => 'Patients', 'q' => $q, 'rows' => $this->patients->list($q)]);
    }

    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $patient = $this->patients->find($id) ?? abort404();
        $doctorScope = Auth::role() === 'doctor' ? Auth::id() : null;
        $rx = (new Prescription())->search('', '', $doctorScope, $id);
        View::render('patients/show', ['title' => $patient['full_name'], 'patient' => $patient, 'rx' => $rx]);
    }

    public function form(): void
    {
        Auth::requireRole('doctor');
        $id = (int)($_GET['id'] ?? 0);
        $old = [];
        if ($id) {
            $old = $this->patients->find($id) ?? abort404();
        }
        View::render('patients/form', ['title' => $id ? 'Edit patient' : 'New patient', 'id' => $id, 'old' => $old, 'errors' => []]);
    }

    public function save(): void
    {
        Auth::requireRole('doctor');
        $id = (int)($_POST['id'] ?? 0);
        if ($id && !$this->patients->find($id)) {
            abort404();
        }
        $errors = Validator::patient($_POST);
        $data = [
            'full_name' => is_string($_POST['full_name'] ?? null) ? trim($_POST['full_name']) : '',
            'dob'       => is_string($_POST['dob'] ?? null) ? trim($_POST['dob']) : '',
            'phone'     => is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '',
        ];
        if ($errors) {
            View::render('patients/form', ['title' => $id ? 'Edit patient' : 'New patient', 'id' => $id, 'old' => $data, 'errors' => $errors], 422);
            return;
        }
        if ($id) {
            $this->patients->update($id, $data);
            Flash::add('success', 'Patient updated.');
        } else {
            $this->patients->create($data);
            Flash::add('success', 'Patient created.');
        }
        redirect('patients');
    }

    public function delete(): void
    {
        Auth::requireRole('doctor');
        $id = (int)($_POST['id'] ?? 0);
        try {
            $n = $this->patients->delete($id);
            Flash::add($n ? 'success' : 'error', $n ? 'Patient deleted.' : 'Patient not found.');
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            Flash::add('error', 'This patient cannot be deleted because they have prescriptions.');
        }
        redirect('patients');
    }
}
