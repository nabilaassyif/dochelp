# DocHelp - Project Documentation

Online doctor appointment platform built with **HTML, CSS, JavaScript and PHP (PDO + MySQL/MariaDB)**.

## 1. How to run (XAMPP / Laragon / any LAMP)
1. Copy the `dochelp` folder into `htdocs` (XAMPP) or `www` (Laragon).
2. Start **Apache** and **MySQL**.
3. Import `sql/dochelp.sql` (phpMyAdmin > Import, or `mysql -u root < sql/dochelp.sql`). It creates the database `dochelp`, all tables and sample data.
4. Check DB credentials in `config.php` (default: `root`, empty password).
5. Open `http://localhost/dochelp/`.
6. Make sure the `uploads/` folder is writable (payment proofs are saved there).

## 2. Demo accounts
| Role   | Email             | Password     |
|--------|-------------------|--------------|
| Admin  | admin@gmail.com   | admin12345   |
| Member | devon@gmail.com   | password123  |
| Member | sarah@gmail.com   | password123  |

## 3. Pages
| Role   | Pages |
|--------|-------|
| Guest  | `index.php` (Home), `doctors.php` (Doctor Listing), `login.php`, `register.php`, `doctor.php?id=` (Doctor Profile) |
| Member | Home, Doctor Listing, `book.php` (Appointment Booking), `payment.php?appointment_id=`, `dashboard.php` (Patient Dashboard) |
| Admin  | Home, Doctor Listing, `admin/specialties.php`, `admin/doctors.php`, `admin/appointments.php`, `admin/payments.php` |

Guests are redirected to Login for member/admin pages; members opening admin pages are redirected Home. The navbar shows links per role and "Hi, <name>" for logged-in users.

## 4. HTTP requests used
- **GET**: listing/filter, doctor profile, "Show Slots", opening an edit form (`?edit=ID`).
- **POST**: login, register, create doctor / specialty, book appointment, upload payment.
- **PUT**: update doctor, specialty, appointment status, payment status.
- **DELETE**: delete doctor, specialty, appointment.
HTML forms can only send GET/POST, so PUT and DELETE are sent as POST with a hidden `_method` field and handled by `http_method()` in `includes/functions.php` (method-override pattern).

## 5. Validation (server side + JavaScript on the client)
Every rule in the case is implemented and shown as an error list or inline message: login (filled, matches DB), register (letters-only unique username, unique @gmail.com email, phone 10-13 digits, password >= 8, confirmation), booking (present/future date, hour within the doctor's shift, no double booking), payment (numeric amount, .jpg/.png proof), doctor (unique name, numeric fee), plus extra checks (rating 0-5, schedule end after start, etc.).

## 6. Differences from the ERD (needed by the case text)
- `users.phone` added - the Register page requires a phone number.
- `appointments.appointment_date` added - the ERD only has `time_slot`, but bookings are per date.
- `users.name` is used as the username.

## 7. Hidden creativity / extras
- **Password hashing with SALT**: `password_hash(..., PASSWORD_BCRYPT)` creates a random salt per password and stores it inside the hash; `password_verify()` checks it.
- **Remember me cookie** lasts 1 week and is **signed with HMAC**, so users can't forge another user's ID.
- **CSRF token** on every POST form, **prepared statements** everywhere (SQL injection safe), output escaped with `htmlspecialchars` (XSS safe).
- **Smart slots**: only free hours inside the shift are listed; past hours today are hidden; double-booking is prevented inside a DB transaction (`SELECT ... FOR UPDATE`).
- Payment proof is verified with `getimagesize()` (real image, not just extension), max 2 MB, random file name, re-upload replaces the old proof and resets status to *pending*; approved payments are locked. `uploads/.htaccess` blocks script execution.
- Members can only open **their own** appointments/payments.
- Responsive layout with mobile hamburger menu, active menu highlighting, colored status badges, image preview before upload, delete confirmations, auto-hiding success messages.
- Deleting a specialty that still has doctors is blocked with a clear message; deleting a doctor cascades to schedules/appointments/payments.
- Administration fee is a constant (`ADMIN_FEE` in `config.php`, Rp 10.000).

## 8. Files
```
dochelp/
|- index.php doctors.php doctor.php login.php register.php logout.php
|- book.php payment.php dashboard.php
|- admin/ specialties.php doctors.php appointments.php payments.php
|- includes/ functions.php header.php footer.php
|- assets/css/style.css  assets/js/app.js
|- uploads/ (payment proofs, sample_proof.png)
|- sql/dochelp.sql   config.php   DOCUMENTATION.md
```

## 9. External assets
No external images, fonts, libraries or CDN links are used. `uploads/sample_proof.png` was generated for the demo data.
