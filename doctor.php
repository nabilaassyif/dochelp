<?php
$pageTitle = 'Doctor Profile';
require __DIR__ . '/includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT d.*, s.specialty_name FROM doctors d JOIN specialties s ON s.id = d.specialty_id WHERE d.id = ?');
$st->execute([$id]);
$d = $st->fetch();
if (!$d) { flash('error', 'Doctor not found.'); redirect('doctors.php'); }

$st = db()->prepare("SELECT * FROM schedules WHERE doctor_id = ? ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$st->execute([$id]);
$schedules = $st->fetchAll();
?>
<h1>Doctor Profile</h1>
<section class="card">
    <h2><?= e($d['doctor_name']) ?></h2>
    <p><strong>Specialty:</strong> <?= e($d['specialty_name']) ?></p>
    <p><strong>Rating:</strong> <?= number_format((float)$d['rating'], 1) ?>/5</p>
    <p><strong>Fee:</strong> <?= rupiah($d['price_rate']) ?></p>
    <p><strong>Clinic Location:</strong> <?= e($d['clinic_location']) ?></p>
    <p><strong>Experience/Bio:</strong><br><?= e($d['bio']) ?></p>
</section>
<section class="card">
    <h3>Practice Schedule</h3>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Day</th><th>Start Time</th><th>End Time</th></tr></thead>
        <tbody>
        <?php foreach ($schedules as $s): ?>
            <tr><td><?= e($s['day_of_week']) ?></td><td><?= e($s['start_time']) ?></td><td><?= e($s['end_time']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$schedules): ?><tr><td colspan="3" class="muted">No schedule yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<?php if ($role === 'guest'): ?>
    <a class="btn btn-primary" href="<?= url('login.php') ?>">Book Appointment</a>
<?php elseif ($role === 'member'): ?>
    <a class="btn btn-primary" href="<?= url('book.php?doctor_id=' . $d['id']) ?>">Book Appointment</a>
<?php endif; ?>
<a class="btn btn-outline" href="<?= url('doctors.php') ?>">Back to list</a>
<?php require __DIR__ . '/includes/footer.php'; ?>
