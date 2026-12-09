# Test Plan: Online Hospital Pharmacy Prescription

Environment: PHP 8.1+, MySQL, Chrome. Data: `database/seed.sql` (password for demo users: `Password123!`).
Fill the **Result** column (Pass/Fail) and put the screenshot/query reference in **Evidence**.

| ID | Type | Area | Precondition | Steps / input | Expected result | Result | Evidence |
|----|------|------|--------------|---------------|-----------------|--------|----------|
| T01 | Happy | Registration | Logged out | Register `dr_test`, `test@hospital.rw`, role doctor, password `Secret123!` | Redirect to login with success message; one new `users` row; `password_hash` starts with `$2y$` (not plain text) | | |
| T02 | Failure | Registration validation | Logged out | Submit empty username, invalid email, password `123`, mismatched confirm | No row created; error beside each field; entered username/email preserved | | |
| T03 | Failure | Registration duplicate | Seed loaded | Register with `mugabo@hospital.rw` | Friendly "already registered" error; no second row | | |
| T04 | Happy | Login | Seed loaded | Login `mugabo@hospital.rw` / `Password123!` | Redirect to prescriptions; username and role shown in header | | |
| T05 | Failure | Login | Seed loaded | Login with a wrong password | Generic "Invalid email or password."; no session | | |
| T06 | Failure | Access control | Logged out | Open `index.php?route=patients` directly | Redirected to login with "Please log in" message | | |
| T07 | Happy | Patient CRUD | Logged in as doctor | Create patient; edit the phone; refresh the page after each save | One row created, then updated once; no duplicate on refresh (PRG); flash shown once | | |
| T08 | Failure | Patient validation | Doctor | Future date of birth, phone `abc` | Not saved; errors displayed; typed values preserved | | |
| T09 | Failure | Delete referenced patient | Doctor, patient with prescriptions | Delete "Alice Mukamana" | Friendly error; patient row remains; no crash | | |
| T10 | Happy | Prescription create | Doctor | New prescription, 2 medicines | 1 `prescriptions` row (status `pending`) + 2 `prescription_items` rows; redirect to detail | | |
| T11 | Failure | Prescription validation | Doctor | No patient, quantity `0`, empty medicine | No row; per-field errors; medicine rows preserved | | |
| T12 | Happy | Pharmacist workflow | Pending prescription, logged in as pharmacist | Verify, then Dispense | Status `pending -> verified -> dispensed`; `quantity_dispensed = quantity` for all items | | |
| T13 | Failure | Business rule | Dispensed prescription, doctor | Open edit URL for it; also POST a status change as doctor | Edit refused with message; status change gives 403 | | |
| T14 | Failure | Authorisation | Logged in as pharmacist | Open `?route=prescription-form` | 403 "not allowed" page | | |
| T15 | Happy | Live search (JSON) | Doctor | Type `amox` slowly and quickly; watch the Network tab | One debounced request returning JSON `{data, meta}`; table updates without reload; "N found" text | | |
| T16 | Failure | Live search edge cases | Doctor | Search `zzzz`; open the API URL while logged out; search `' OR 1=1 --` | Empty-state message; API returns 401 JSON; injection text returns 0 extra rows | | |
| T17 | Security | CSRF | Logged in | Submit a delete form after removing the hidden `csrf` field (DevTools) | 403; record still exists | | |
| T18 | Security | XSS | Doctor | Create patient named `<script>alert(1)</script>` | Text displayed literally on all pages; no alert | | |
| T19 | Security | Ownership | Two doctors | As `uwase`, open the URL of a prescription issued by `mugabo` | 403 page | | |
| T20 | Failure | JS disabled | Browser with JS off | Use the prescriptions search form | Server-rendered results still work | | |
