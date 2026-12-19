<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_role('member');

$doctors = db()->query('SELECT id, doctor_name FROM doctors ORDER BY doctor_name')->fetchAll();
$errors = [];

if (http_method() === 'POST') {                                  // ---- Book Now (POST)
    csrf_check();
    $doctorId = (int)($_POST['doctor_id'] ?? 0);
    $date = trim($_POST['date'] ?? '');
    $slot = trim($_POST['time_slot'] ?? '');

    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$doctorId) $errors[] = 'Please select a doctor.';
    if (!$d || $d->format('Y-m-d') !== $date) $errors[] = 'Date appointment must be filled with a valid date.';
    elseif ($date < date('Y-m-d')) $errors[] = 'Date appointment must be today or a future date.';
    if ($slot === '') $errors[] = 'Please choose an available time slot (click "Show Slots" first).';

    if (!$errors) {
        $inShift = in_array($slot, available_slots($doctorId, $date, true), true);
        if (!$inShift) {
            $errors[] = 'The selected time is not within the doctor\'s shift (per hour) on that day.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND time_slot = ? AND status <> 'canceled' FOR UPDATE");
            $st->execute([$doctorId, $date, $slot . ':00']);
            if ($st->fetchColumn() > 0) {
                $pdo->rollBack();
                $errors[] = 'That hour is already booked for this doctor. Please pick another slot.';
            } else {
                $st = $pdo->prepare("INSERT INTO appointments (user_id, doctor_id, appointment_date, time_slot, status) VALUES (?, ?, ?, ?, 'waiting')");
                $st->execute([$user['id'], $doctorId, $date, $slot . ':00']);
                $newId = (int)$pdo->lastInsertId();
                $pdo->commit();
                flash('success', 'Appointment booked. Please complete your payment.');
                redirect('payment.php?appointment_id=' . $newId);
            }
        }
    }
    $selDoctor = $doctorId; $selDate = $date;
} else {                                                          // ---- Show Slots (GET)
    $selDoctor = (int)($_GET['doctor_id'] ?? 0);
    $selDate = trim($_GET['date'] ?? '');
}

$slots = null;
if ($selDoctor && $selDate !== '') {
    $d = DateTime::createFromFormat('Y-m-d', $selDate);
    if (!$d || $d->format('Y-m-d') !== $selDate) {
        if (http_method() === 'GET') $errors[] = 'Date appointment must be a valid date.';
    } elseif ($selDate < date('Y-m-d')) {
        if (http_method() === 'GET') $errors[] = 'Date appointment must be today or a future date.';
    } else {
        $slots = available_slots($selDoctor, $selDate);
        if (!$slots && http_method() === 'GET') $errors[] = 'No available time slots for this doctor on ' . $selDate . ' (' . $d->format('l') . '). Try another date.';
    }
}

$pageTitle = 'Appointment Booking';
require __DIR__ . '/includes/header.php';
?>
<h1>Appointment Booking</h1>
<?php show_errors($errors); ?>
<form class="card form" method="get" action="" id="slotForm">
    <label for="doctor_id">Select Doctor</label>
    <select id="doctor_id" name="doctor_id">
        <option value="">-- Select Doctor --</option>
        <?php foreach ($doctors as $dr): ?>
            <option value="<?= $dr['id'] ?>" <?= $selDoctor === (int)$dr['id'] ? 'selected' : '' ?>><?= e($dr['doctor_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="date">Date Appointment</label>
    <input type="date" id="date" name="date" value="<?= e($selDate) ?>" min="<?= date('Y-m-d') ?>">
    <div><button class="btn btn-primary" type="submit">Show Slots</button></div>
</form>

<?php if ($slots): ?>
<form class="card form" method="post" action="<?= url('book.php') ?>" id="bookForm">
    <?= csrf_field() ?>
    <input type="hidden" name="doctor_id" value="<?= (int)$selDoctor ?>">
    <input type="hidden" name="date" value="<?= e($selDate) ?>">
    <label for="time_slot">Available Time Slots</label>
    <select id="time_slot" name="time_slot">
        <?php foreach ($slots as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
    </select>
    <div><button class="btn btn-primary" type="submit">Book Now</button></div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
