<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pdo = db();
$statuses = ['pending', 'approved', 'rejected'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && http_method() === 'PUT') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (!in_array($status, $statuses, true)) flash('error', 'Invalid payment status.');
    else {
        $pdo->prepare('UPDATE payments SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash('success', 'Payment #' . $id . ' marked as ' . $status . '.');
    }
    redirect('admin/payments.php');
}

$rows = $pdo->query('SELECT p.*, u.name AS patient, d.doctor_name FROM payments p
                     JOIN appointments a ON a.id = p.appointment_id
                     JOIN users u ON u.id = a.user_id JOIN doctors d ON d.id = a.doctor_id
                     ORDER BY p.id DESC')->fetchAll();

$pageTitle = 'Manage Payments';
require __DIR__ . '/../includes/header.php';
?>
<h1>Admin - Payment Verification</h1>
<div class="table-wrap">
<table>
    <thead><tr><th>ID Payment</th><th>Appointment</th><th>Patient</th><th>Doctor</th><th>Amount</th><th>Payment Proof</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= $r['id'] ?></td>
            <td>#<?= $r['appointment_id'] ?></td>
            <td><?= e($r['patient']) ?></td>
            <td><?= e($r['doctor_name']) ?></td>
            <td><?= rupiah($r['amount']) ?></td>
            <td><a href="<?= e(uploaded_proof_url($r['proof_image'])) ?>" target="_blank" rel="noopener">
                <img class="proof" src="<?= e(uploaded_proof_url($r['proof_image'])) ?>" alt="Payment proof #<?= $r['id'] ?>"></a></td>
            <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
            <td class="actions">
                <form method="post" action="<?= url('admin/payments.php') ?>" class="inline">
                    <?= csrf_field() ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <select name="status" aria-label="Payment status">
                        <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary btn-sm" type="submit">Save</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="muted">No payments submitted yet.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
