<?php
declare(strict_types=1);
namespace App\Services;

use App\Models\User;

/** Reusable server-side rules. No HTML, no redirects. */
final class Validator
{
    public static function validDate(string $s): bool
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $s);
        return $d !== false && $d->format('Y-m-d') === $s;
    }

    private static function str($v): string
    {
        return is_string($v) ? trim($v) : '';
    }

    public static function register(array $in, User $users): array
    {
        $e = [];
        $username = self::str($in['username'] ?? '');
        $email = strtolower(self::str($in['email'] ?? ''));
        $password = is_string($in['password'] ?? null) ? $in['password'] : '';
        $confirm = is_string($in['password_confirm'] ?? null) ? $in['password_confirm'] : '';
        $role = self::str($in['role'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
            $e['username'] = 'Username must be 3-30 characters: letters, numbers, dot or underscore.';
        } elseif ($users->usernameExists($username)) {
            $e['username'] = 'This username is already taken.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $e['email'] = 'Enter a valid email address.';
        } elseif ($users->emailExists($email)) {
            $e['email'] = 'This email is already registered.';
        }
        if (!in_array($role, ['doctor', 'pharmacist'], true)) {
            $e['role'] = 'Choose a valid role.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $e['password'] = 'Password must be 8-72 characters.';
        } elseif ($password !== $confirm) {
            $e['password_confirm'] = 'Passwords do not match.';
        }
        return $e;
    }

    public static function patient(array $in): array
    {
        $e = [];
        $name = self::str($in['full_name'] ?? '');
        $dob = self::str($in['dob'] ?? '');
        $phone = self::str($in['phone'] ?? '');
        $len = mb_strlen($name);
        if ($len < 2 || $len > 100) {
            $e['full_name'] = 'Full name must be 2-100 characters.';
        }
        if (!self::validDate($dob)) {
            $e['dob'] = 'Enter a valid date of birth.';
        } elseif ($dob > date('Y-m-d') || $dob < '1900-01-01') {
            $e['dob'] = 'Date of birth must be between 1900 and today.';
        }
        if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {
            $e['phone'] = 'Phone must be 9-15 digits (optional leading +).';
        }
        return $e;
    }

    /** @param int[] $validPatientIds */
    public static function prescription(array $in, array $validPatientIds): array
    {
        $e = [];
        $pid = $in['patient_id'] ?? '';
        if (!is_scalar($pid) || !ctype_digit((string)$pid) || !in_array((int)$pid, $validPatientIds, true)) {
            $e['patient_id'] = 'Select an existing patient.';
        }
        $date = self::str($in['issued_date'] ?? '');
        if (!self::validDate($date) || $date > date('Y-m-d')) {
            $e['issued_date'] = 'Enter a valid issue date (not in the future).';
        }
        $items = is_array($in['items'] ?? null) ? array_values($in['items']) : [];
        if (count($items) < 1) {
            $e['items'] = 'Add at least one medicine.';
        } elseif (count($items) > 20) {
            $e['items'] = 'A prescription can have at most 20 medicines.';
        }
        foreach ($items as $i => $it) {
            $it = is_array($it) ? $it : [];
            $name = self::str($it['medicine_name'] ?? '');
            $dosage = self::str($it['dosage'] ?? '');
            $qty = $it['quantity'] ?? '';
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                $e["items.$i.medicine_name"] = 'Medicine name must be 2-100 characters.';
            }
            if (mb_strlen($dosage) < 1 || mb_strlen($dosage) > 100) {
                $e["items.$i.dosage"] = 'Dosage is required (max 100 characters).';
            }
            if (!is_scalar($qty) || !ctype_digit((string)$qty) || (int)$qty < 1 || (int)$qty > 1000) {
                $e["items.$i.quantity"] = 'Quantity must be a whole number from 1 to 1000.';
            }
        }
        return $e;
    }

    /** Call only after prescription() returned no errors. */
    public static function cleanItems(array $items): array
    {
        $out = [];
        foreach (array_values($items) as $it) {
            $out[] = [
                'medicine_name' => self::str($it['medicine_name'] ?? ''),
                'dosage'        => self::str($it['dosage'] ?? ''),
                'quantity'      => (int)$it['quantity'],
            ];
        }
        return $out;
    }
}
