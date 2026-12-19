<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pdo = db();
$statuses = ['waiting', 'completed', 'canceled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (http_method() === 'DELETE') {
        $pdo->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
        flash('success', 'Appointment deleted.');
    } elseif (http_method() === 'PUT') {
        $status = $_POST['status'] ?? '';
        if (!in_array($status, $statuses, true)) flash('error', 'Invalid appointment status.');
        else {
            $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?')->execute([$status, $id]);
            flash('success', 'Appointment #' . $id . ' status updated to ' . $status . '.');
        }
    }
    redirect('admin/appointments.php');
}

$rows = $pdo->query('SELECT a.*, u.name AS patient, d.doctor_name FROM appointments a
                     JOIN users u ON u.id = a.user_id JOIN doctors d ON d.id = a.doctor_id
                     ORDER BY a.appointment_date DESC, a.time_slot DESC')->fetchAll();

$pageTitle = 'Manage Appointments';
require __DIR__ . '/../includes/header.php';
?>
<h1>Admin - Appointment List</h1>
<div class="table-wrap">
<table>
    <thead><tr><th>ID</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= $r['id'] ?></td>
            <td><?= e($r['patient']) ?></td>
            <td><?= e($r['doctor_name']) ?></td>
            <td><?= e($r['appointment_date']) ?></td>
            <td><?= e(substr($r['time_slot'], 0, 5)) ?></td>
            <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
            <td class="actions">
                <form method="post" action="<?= url('admin/appointments.php') ?>" class="inline">
                    <?= csrf_field() ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <select name="status" aria-label="Status">
                        <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary btn-sm" type="submit">Update</button>
                </form>
                <form method="post" action="<?= url('admin/appointments.php') ?>" class="inline" data-confirm="Delete appointment #<?= $r['id'] ?>?">
                    <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">No appointments yet.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
