# Online Hospital Pharmacy Prescription

**Student:** 86. NTAMPAKA ERIC (223008458) · **Course:** Web Programming, University of Rwanda, CBE, BIT
**Stack:** vanilla PHP 8.1+ (MVC, PDO), MySQL/MariaDB, HTML5/CSS3, JavaScript (DOM, Fetch). No frameworks.

Doctors issue prescriptions; pharmacists verify and dispense them.

## 1. Setup

1. Install XAMPP/WAMP (PHP 8.1+ with `pdo_mysql` and `mbstring`) or any PHP + MySQL stack.
2. Create the database and load data (phpMyAdmin *Import*, or the command line):
   ```
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
3. Database credentials are read from environment variables, defaulting to:

   | Variable | Default |
   |----------|---------|
   | `DB_HOST` | `127.0.0.1` |
   | `DB_NAME` | `pharmacy_db` |
   | `DB_USER` | `root` |
   | `DB_PASS` | *(empty)* |
   | `APP_DEBUG` | `0` (set `1` only on your own machine) |

   Change them without editing code, e.g. `DB_PASS=secret php -S localhost:8000 -t public`
   (or edit the defaults in `src/config.php` for XAMPP).
4. Start the app from the project root:
   ```
   php -S localhost:8000 -t public
   ```
   Open <http://localhost:8000>. (Under Apache, point the document root to the `public/` folder.)

### Demo accounts (password for all: `Password123!`)

| Role | Email |
|------|-------|
| Doctor | `mugabo@hospital.rw` |
| Doctor | `uwase@hospital.rw` |
| Pharmacist | `keza@hospital.rw` |

You can also register new users at `?route=register` (passwords are stored with `password_hash()`).

## 2. Architecture (3-tier / MVC)

```
public/                 web root: index.php (front controller), assets/css, assets/js
src/Controllers/        coordinate request -> validation -> model -> response
src/Models/             PDO prepared statements only (data tier)
src/Services/Validator  reusable server-side rules
src/Support/            Database, Auth (sessions/roles), Csrf, Flash, View, helpers
src/Views/              templates; escape everything with e() = htmlspecialchars
database/               schema.sql, seed.sql
docs/TEST_PLAN.md       test cases and evidence table
storage/logs/           private error log (app.log)
```

## 3. Database (3NF)

`users(user_id PK, username UQ, email UQ, password_hash, role, created_at)`
`patients(patient_id PK, full_name, dob, phone)`
`prescriptions(prescription_id PK, patient_id FK, doctor_id FK->users, issued_date, status)`
`prescription_items(item_id PK, prescription_id FK ON DELETE CASCADE, medicine_name, dosage, quantity, quantity_dispensed)`

Integrity in the database: UNIQUE username/email, FK `RESTRICT` (a patient or doctor with prescriptions cannot be deleted), CHECK `quantity > 0` and `quantity_dispensed <= quantity`.
Status flow: `pending -> verified -> dispensed`, or `pending -> rejected`.

## 4. Roles and CRUD

| Entity | Doctor | Pharmacist |
|--------|--------|------------|
| patients | **Full CRUD** | read |
| prescriptions (+ items) | **Full CRUD** on own, while `pending` | read all; verify / reject / dispense |
| users | register / login | register / login |

## 5. Routes (`index.php?route=...`)

| Route | Method | Purpose | Access |
|-------|--------|---------|--------|
| `login` | GET/POST | login form / authenticate | public |
| `register` | GET/POST | registration | public |
| `logout` | POST | end session | logged in |
| `patients` | GET | list + search (`q`) | logged in |
| `patient` | GET | detail + prescriptions | logged in |
| `patient-form` | GET/POST | create / edit (`id`) | doctor |
| `patient-delete` | POST | delete (FK-safe) | doctor |
| `prescriptions` | GET | list + filters (`q`, `status`) | logged in |
| `prescription` | GET | detail | owner doctor / pharmacist |
| `prescription-form` | GET/POST | create / edit (`id`) | doctor (own, pending) |
| `prescription-delete` | POST | delete | doctor (own, pending) |
| `prescription-status` | POST | `to=verified\|rejected\|dispensed` | pharmacist |
| `api-prescriptions` | GET | JSON live search | logged in |

### JSON API

`GET index.php?route=api-prescriptions&search=amox&status=pending`

```json
{ "data": [ { "prescription_id": 4, "issued_date": "2026-11-19", "status": "pending",
              "patient_name": "Alice Mukamana", "doctor_name": "dr_uwase", "item_count": 1 } ],
  "meta": { "count": 1 } }
```
Status codes: `200` ok, `400` invalid input, `401` not logged in, `500` server error (generic message + reference id).

## 6. Security controls

| Risk | Control | Where |
|------|---------|-------|
| SQL injection | PDO prepared statements (`ATTR_EMULATE_PREPARES=false`), LIKE wildcards escaped | `src/Models/*` |
| XSS | `htmlspecialchars()` via `e()` in every view; `textContent` in JS; CSP header | views, `app.js`, `index.php` |
| CSRF | per-session token, `hash_equals`, checked centrally for every POST | `Csrf.php`, `index.php` |
| Passwords | `password_hash()` / `password_verify()`, session id regenerated on login | `AuthController`, `Auth` |
| Authorisation | role + ownership checks on every action; delete only via POST | controllers |
| Validation | client (HTML5 + JS) for speed, server (authoritative), database constraints | `Validator`, schema |
| Session | HttpOnly, SameSite=Lax, Secure on HTTPS, 30-minute idle timeout | `Auth::start` |
| Info leaks | exceptions logged privately to `storage/logs/app.log`; users see a generic message | `index.php` |

## 7. Testing

See `docs/TEST_PLAN.md` (20 test cases: happy path + failure path). Run each case, fill the *Result* and *Evidence* columns, and attach screenshots to your submission.

## 8. Deployment and rollback (short)

1. Create DB + least-privilege user (`SELECT, INSERT, UPDATE, DELETE` only); import `schema.sql`; do **not** import the demo seed in production.
2. Copy files, set `DB_*` variables, keep `APP_DEBUG=0`, make `storage/logs` writable but not web-accessible.
3. Serve over HTTPS with the web root set to `public/`.
4. Backup the DB (`mysqldump pharmacy_db > backup.sql`) before every change; roll back by restoring the dump and the previous code copy.

## 9. Known limitations

No login throttling, no password reset, no audit log, single-pharmacy workflow, partial dispensing is not implemented (dispensing fills the full quantity).

## 10. Demo script (3 minutes)

1. Problem and roles (15 s). 2. Architecture folders (20 s). 3. Register a doctor, log in (20 s).
4. Create a patient, show a validation failure with preserved input (25 s). 5. Issue a prescription with 2 medicines (25 s).
6. Live search; show the JSON response in the Network tab (25 s). 7. Log in as pharmacist: verify, then dispense (25 s).
8. Show the database rows in phpMyAdmin and one security control (CSRF or `htmlspecialchars`) (20 s). 9. Limitations and next steps (15 s).
