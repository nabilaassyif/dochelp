<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_role('member');

$st = db()->prepare("SELECT a.*, d.doctor_name, p.status AS pay_status
                     FROM appointments a
                     JOIN doctors d ON d.id = a.doctor_id
                     LEFT JOIN payments p ON p.appointment_id = a.id
                     WHERE a.user_id = ? ORDER BY a.appointment_date DESC, a.time_slot DESC");
$st->execute([$user['id']]);
$rows = $st->fetchAll();

$pageTitle = 'Patient Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Patient Dashboard</h1>
<div class="table-wrap">
<table>
    <thead><tr><th>Doctor</th><th>Date</th><th>Time</th><th>Consultation Status</th><th>Payment Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $ps = $r['pay_status'] ?? 'not paid'; ?>
        <tr>
            <td><?= e($r['doctor_name']) ?></td>
            <td><?= e($r['appointment_date']) ?></td>
            <td><?= e(substr($r['time_slot'], 0, 5)) ?></td>
            <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
            <td><span class="badge badge-<?= e(str_replace(' ', '', $ps)) ?>"><?= e(ucfirst($ps)) ?></span></td>
            <td><a class="btn btn-outline btn-sm" href="<?= url('payment.php?appointment_id=' . $r['id']) ?>">
                <?= $ps === 'approved' ? 'View Payment' : 'Pay / Update Proof' ?></a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">You have no appointments yet. <a href="<?= url('book.php') ?>">Book one now</a>.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
