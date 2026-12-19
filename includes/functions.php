<?php
require_once __DIR__ . '/../config.php';
session_start();

/* ---------- Database (PDO) ---------- */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die('Database connection failed. Import sql/dochelp.sql and check config.php.');
        }
    }
    return $pdo;
}

/* ---------- Helpers ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

/* HTTP method with override: HTML forms only send GET/POST, so a hidden _method=DELETE/PUT is honoured */
function http_method(): string {
    $m = $_SERVER['REQUEST_METHOD'];
    if ($m === 'POST' && isset($_POST['_method']) && in_array(strtoupper($_POST['_method']), ['PUT', 'DELETE'], true)) {
        return strtoupper($_POST['_method']);
    }
    return $m;
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function show_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '" role="alert">' . e($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
}
function show_errors(array $errors): void {
    if (!$errors) return;
    echo '<div class="alert alert-error" role="alert"><strong>Please fix the following:</strong><ul>';
    foreach ($errors as $er) echo '<li>' . e($er) . '</li>';
    echo '</ul></div>';
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Invalid or expired form token. Go back and try again.');
    }
}

/* ---------- Auth: session + "remember me" cookie ---------- */
function cookie_sign(int $id): string { return $id . '.' . hash_hmac('sha256', (string)$id, COOKIE_SECRET); }

function set_remember_cookie(int $id): void {
    setcookie('dochelp_uid', cookie_sign($id), time() + 86400 * REMEMBER_DAYS, '/', '', false, true);
}
function clear_remember_cookie(): void { setcookie('dochelp_uid', '', time() - 3600, '/'); }

function current_user(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id && !empty($_COOKIE['dochelp_uid'])) {              // restore login from cookie
        [$cid, $sig] = array_pad(explode('.', $_COOKIE['dochelp_uid'], 2), 2, '');
        if (ctype_digit($cid) && hash_equals(hash_hmac('sha256', $cid, COOKIE_SECRET), $sig)) {
            $id = (int)$cid;
            $_SESSION['user_id'] = $id;
        }
    }
    $user = null;
    if ($id) {
        $st = db()->prepare('SELECT id, name, email, phone, role FROM users WHERE id = ?');
        $st->execute([$id]);
        $user = $st->fetch() ?: null;
        if (!$user) unset($_SESSION['user_id']);
    }
    return $user;
}
function role(): string { return current_user()['role'] ?? 'guest'; }

/* Gate a page by role. Wrong role -> redirect to the right place */
function require_role(string $needed): array {
    $u = current_user();
    if ($needed === 'guest') {
        if ($u) redirect('index.php');
        return [];
    }
    if (!$u) { flash('error', 'Please login first.'); redirect('login.php'); }
    if ($u['role'] !== $needed) { flash('error', 'You do not have access to that page.'); redirect('index.php'); }
    return $u;
}

/* ---------- Domain helpers ---------- */
const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/* Free hourly slots for a doctor on a date (slot must fit inside the shift, skip booked hours and past hours today) */
function available_slots(int $doctorId, string $date, bool $includeBooked = false): array {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) return [];
    $st = db()->prepare('SELECT start_time, end_time FROM schedules WHERE doctor_id = ? AND day_of_week = ?');
    $st->execute([$doctorId, $d->format('l')]);
    $shift = $st->fetch();
    if (!$shift) return [];

    $st = db()->prepare("SELECT TIME_FORMAT(time_slot,'%H:%i') t FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status <> 'canceled'");
    $st->execute([$doctorId, $date]);
    $taken = array_column($st->fetchAll(), 't');

    $slots = [];
    $start = strtotime($date . ' ' . $shift['start_time']);
    $end = strtotime($date . ' ' . $shift['end_time']);
    for ($t = $start; $t + 3600 <= $end; $t += 3600) {
        $label = date('H:i', $t);
        if (!$includeBooked && in_array($label, $taken, true)) continue;
        if (!$includeBooked && $date === date('Y-m-d') && $t <= time()) continue;
        $slots[] = $label;
    }
    return $slots;
}

function uploaded_proof_url(string $file): string { return url('uploads/' . rawurlencode($file)); }

function doctor_card(array $d, bool $withBio = false): void { ?>
    <article class="card doctor-card">
        <h3><?= e($d['doctor_name']) ?></h3>
        <p><strong>Specialty:</strong> <?= e($d['specialty_name']) ?></p>
        <p><strong>Rating:</strong> <?= number_format((float)$d['rating'], 1) ?>/5</p>
        <p><strong><?= $withBio ? 'Consultation Fee' : 'Fee' ?>:</strong> <?= rupiah($d['price_rate']) ?></p>
        <p><strong>Location:</strong> <?= e($d['clinic_location']) ?></p>
        <?php if ($withBio): ?><p class="muted"><?= e($d['bio']) ?></p><?php endif; ?>
        <a class="btn btn-primary" href="<?= url('doctor.php?id=' . (int)$d['id']) ?>"><?= $withBio ? 'Doctor Details' : 'View Profile' ?></a>
    </article>
<?php }
