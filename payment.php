<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_role('member');

$apptId = (int)($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);
$st = db()->prepare('SELECT a.*, d.doctor_name, d.price_rate FROM appointments a JOIN doctors d ON d.id = a.doctor_id WHERE a.id = ? AND a.user_id = ?');
$st->execute([$apptId, $user['id']]);
$appt = $st->fetch();
if (!$appt) { flash('error', 'Appointment not found.'); redirect('dashboard.php'); }

$st = db()->prepare('SELECT * FROM payments WHERE appointment_id = ?');
$st->execute([$apptId]);
$payment = $st->fetch() ?: null;

$grand = (float)$appt['price_rate'] + ADMIN_FEE;
$locked = $appt['status'] === 'canceled' || ($payment && $payment['status'] === 'approved');
$errors = [];
$amount = '';

if (http_method() === 'POST' && !$locked) {
    csrf_check();
    $amount = trim($_POST['amount'] ?? '');
    $file = $_FILES['proof'] ?? null;

    if ($amount === '') $errors[] = 'Transfer amount must be filled.';
    elseif (!is_numeric($amount) || (float)$amount <= 0) $errors[] = 'Transfer amount must be a positive number.';

    $ext = '';
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Payment proof must be uploaded.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload failed (error code ' . (int)$file['error'] . '). The file may be too large.';
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'png'], true)) $errors[] = 'Payment proof must be a .jpg or .png file.';
        elseif (@getimagesize($file['tmp_name']) === false) $errors[] = 'Payment proof is not a valid image.';
        elseif ($file['size'] > 2 * 1024 * 1024) $errors[] = 'Payment proof must be 2 MB or smaller.';
    }

    if (!$errors) {
        $name = 'proof_' . $apptId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
        if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
            $errors[] = 'Could not save the uploaded file. Check the uploads folder permission.';
        } else {
            if ($payment) {                                       // update proof -> back to pending
                if ($payment['proof_image'] !== 'sample_proof.png') @unlink(UPLOAD_DIR . $payment['proof_image']);
                $st = db()->prepare("UPDATE payments SET amount = ?, proof_image = ?, status = 'pending' WHERE id = ?");
                $st->execute([(float)$amount, $name, $payment['id']]);
            } else {
                $st = db()->prepare("INSERT INTO payments (appointment_id, amount, proof_image, status) VALUES (?, ?, ?, 'pending')");
                $st->execute([$apptId, (float)$amount, $name]);
            }
            flash('success', 'Payment proof submitted. Please wait for admin verification.');
            redirect('dashboard.php');
        }
    }
}

$pageTitle = 'Payment Page';
require __DIR__ . '/includes/header.php';
?>
<h1>Payment Page</h1>
<?php show_errors($errors); ?>
<section class="card">
    <h3>Fee Review</h3>
    <p><strong>Doctor:</strong> <?= e($appt['doctor_name']) ?></p>
    <p><strong>Schedule:</strong> <?= e($appt['appointment_date']) ?> at <?= e(substr($appt['time_slot'], 0, 5)) ?></p>
    <p><strong>Consultation Fee:</strong> <?= rupiah($appt['price_rate']) ?></p>
    <p><strong>Administration Fee:</strong> <?= rupiah(ADMIN_FEE) ?></p>
    <p><strong>Grand Total:</strong> <?= rupiah($grand) ?></p>
    <?php if ($payment): ?>
        <p><strong>Payment Status:</strong> <span class="badge badge-<?= e($payment['status']) ?>"><?= e(ucfirst($payment['status'])) ?></span></p>
    <?php endif; ?>
</section>

<?php if ($locked): ?>
    <div class="alert alert-info"><?= $appt['status'] === 'canceled' ? 'This appointment was canceled, so payment is closed.' : 'Your payment has been approved. Thank you!' ?></div>
    <a class="btn btn-outline" href="<?= url('dashboard.php') ?>">Back to dashboard</a>
<?php else: ?>
<form class="card form" method="post" action="" enctype="multipart/form-data" novalidate id="paymentForm">
    <?= csrf_field() ?>
    <input type="hidden" name="appointment_id" value="<?= $apptId ?>">
    <label for="amount">Transfer Amount</label>
    <input type="text" id="amount" name="amount" value="<?= e($amount) ?>" inputmode="numeric" placeholder="<?= (int)$grand ?>">
    <label for="proof">Upload Payment Proof (.jpg / .png)</label>
    <input type="file" id="proof" name="proof" accept=".jpg,.png,image/jpeg,image/png">
    <img id="proofPreview" class="preview" alt="" hidden>
    <div><button class="btn btn-primary" type="submit"><?= $payment ? 'Update Payment' : 'Submit Payment' ?></button></div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
