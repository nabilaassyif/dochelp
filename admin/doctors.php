<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pdo = db();
$errors = [];
$specialties = $pdo->query('SELECT * FROM specialties ORDER BY specialty_name')->fetchAll();

$blank = ['id' => 0, 'doctor_name' => '', 'specialty_id' => '', 'bio' => '', 'price_rate' => '', 'rating' => '4.5', 'clinic_location' => ''];
$form = $blank;
$sched = [];   // day => [start, end]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $method = http_method();
    $id = (int)($_POST['id'] ?? 0);

    if ($method === 'DELETE') {                                         // DELETE doctor (schedules/appointments cascade)
        $pdo->prepare('DELETE FROM doctors WHERE id = ?')->execute([$id]);
        flash('success', 'Doctor deleted.');
        redirect('admin/doctors.php');
    }

    $form = [
        'id' => $method === 'PUT' ? $id : 0,
        'doctor_name' => trim($_POST['doctor_name'] ?? ''),
        'specialty_id' => (int)($_POST['specialty_id'] ?? 0),
        'bio' => trim($_POST['bio'] ?? ''),
        'price_rate' => trim($_POST['price_rate'] ?? ''),
        'rating' => trim($_POST['rating'] ?? ''),
        'clinic_location' => trim($_POST['clinic_location'] ?? ''),
    ];
    foreach (DAYS as $day) {
        if (!empty($_POST['day'][$day])) {
            $sched[$day] = [trim($_POST['start'][$day] ?? ''), trim($_POST['end'][$day] ?? '')];
        }
    }

    if ($form['doctor_name'] === '') $errors[] = 'Doctor name must be filled.';
    elseif (strlen($form['doctor_name']) > 100) $errors[] = 'Doctor name is too long (max 100 characters).';
    else {
        $st = $pdo->prepare('SELECT id FROM doctors WHERE doctor_name = ? AND id <> ?');
        $st->execute([$form['doctor_name'], $form['id']]);
        if ($st->fetch()) $errors[] = 'Doctor name must be unique - that name already exists.';
    }
    if (!$form['specialty_id']) $errors[] = 'Please select a specialty.';
    if ($form['price_rate'] === '') $errors[] = 'Service fee must be filled.';
    elseif (!is_numeric($form['price_rate']) || (float)$form['price_rate'] < 0) $errors[] = 'Service fee must be numeric.';
    if ($form['rating'] === '' || !is_numeric($form['rating']) || $form['rating'] < 0 || $form['rating'] > 5) $errors[] = 'Rating must be a number between 0 and 5.';
    if (strlen($form['bio']) > 200) $errors[] = 'Bio is too long (max 200 characters).';
    if (strlen($form['clinic_location']) > 150) $errors[] = 'Clinic location is too long (max 150 characters).';
    foreach ($sched as $day => [$s, $en]) {
        if ($s === '' || $en === '') $errors[] = "$day: start and end time must be filled.";
        elseif ($s >= $en) $errors[] = "$day: end time must be after start time.";
    }

    if (!$errors) {
        $pdo->beginTransaction();
        if ($method === 'PUT') {                                        // PUT = update
            $pdo->prepare('UPDATE doctors SET doctor_name=?, specialty_id=?, bio=?, price_rate=?, rating=?, clinic_location=? WHERE id=?')
                ->execute([$form['doctor_name'], $form['specialty_id'], $form['bio'], $form['price_rate'], $form['rating'], $form['clinic_location'], $id]);
            $pdo->prepare('DELETE FROM schedules WHERE doctor_id = ?')->execute([$id]);
            $doctorId = $id;
            $msg = 'Doctor updated successfully.';
        } else {                                                        // POST = create
            $pdo->prepare('INSERT INTO doctors (doctor_name, specialty_id, bio, price_rate, rating, clinic_location) VALUES (?,?,?,?,?,?)')
                ->execute([$form['doctor_name'], $form['specialty_id'], $form['bio'], $form['price_rate'], $form['rating'], $form['clinic_location']]);
            $doctorId = (int)$pdo->lastInsertId();
            $msg = 'Doctor added successfully.';
        }
        $ins = $pdo->prepare('INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time) VALUES (?,?,?,?)');
        foreach ($sched as $day => [$s, $en]) $ins->execute([$doctorId, $day, $s, $en]);
        $pdo->commit();
        flash('success', $msg);
        redirect('admin/doctors.php');
    }
} elseif (!empty($_GET['edit'])) {                                      // GET ?edit=ID -> fill the form
    $st = $pdo->prepare('SELECT * FROM doctors WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    if ($row = $st->fetch()) {
        $form = $row;
        $st = $pdo->prepare('SELECT * FROM schedules WHERE doctor_id = ?');
        $st->execute([$row['id']]);
        foreach ($st->fetchAll() as $s) $sched[$s['day_of_week']] = [substr($s['start_time'], 0, 5), substr($s['end_time'], 0, 5)];
    }
}

$doctors = $pdo->query('SELECT d.*, s.specialty_name FROM doctors d JOIN specialties s ON s.id = d.specialty_id ORDER BY d.id')->fetchAll();
$editing = (int)$form['id'] > 0;

$pageTitle = 'Manage Doctors';
require __DIR__ . '/../includes/header.php';
?>
<h1>Admin - Manage Doctors</h1>
<?php show_errors($errors); ?>
<form class="card form" method="post" action="<?= url('admin/doctors.php') ?>" id="doctorForm" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>"><?php endif; ?>
    <label for="doctor_name">Doctor Name</label>
    <input type="text" id="doctor_name" name="doctor_name" value="<?= e($form['doctor_name']) ?>">
    <label for="specialty_id">Specialty</label>
    <select id="specialty_id" name="specialty_id">
        <option value="0">-- Select Specialty --</option>
        <?php foreach ($specialties as $s): ?>
            <option value="<?= $s['id'] ?>" <?= (int)$form['specialty_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['specialty_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="bio">Bio</label>
    <textarea id="bio" name="bio" rows="3" maxlength="200"><?= e($form['bio']) ?></textarea>
    <label for="price_rate">Service Fee</label>
    <input type="text" id="price_rate" name="price_rate" value="<?= e($form['price_rate']) ?>" inputmode="numeric">
    <label for="rating">Rating (0-5)</label>
    <input type="text" id="rating" name="rating" value="<?= e($form['rating']) ?>">
    <label for="clinic_location">Clinic Location</label>
    <input type="text" id="clinic_location" name="clinic_location" value="<?= e($form['clinic_location']) ?>">

    <h3>Practice Schedule</h3>
    <p class="muted">Enable each working day and set start-end time.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Day</th><th>Start Time</th><th>End Time</th></tr></thead>
        <tbody>
        <?php foreach (DAYS as $day): $on = isset($sched[$day]); ?>
            <tr>
                <td><label class="check"><input type="checkbox" class="day-toggle" name="day[<?= $day ?>]" value="1" <?= $on ? 'checked' : '' ?>> <?= $day ?></label></td>
                <td><input type="time" name="start[<?= $day ?>]" value="<?= e($sched[$day][0] ?? '') ?>" <?= $on ? '' : 'disabled' ?>></td>
                <td><input type="time" name="end[<?= $day ?>]" value="<?= e($sched[$day][1] ?? '') ?>" <?= $on ? '' : 'disabled' ?>></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div>
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Save Doctor' : 'Add Doctor' ?></button>
        <?php if ($editing): ?><a class="btn btn-outline" href="<?= url('admin/doctors.php') ?>">Cancel</a><?php endif; ?>
    </div>
</form>

<div class="table-wrap">
<table>
    <thead><tr><th>ID</th><th>Doctor Name</th><th>Specialty</th><th>Fee</th><th>Rating</th><th>Location</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($doctors as $d): ?>
        <tr>
            <td><?= $d['id'] ?></td>
            <td><?= e($d['doctor_name']) ?></td>
            <td><?= e($d['specialty_name']) ?></td>
            <td><?= rupiah($d['price_rate']) ?></td>
            <td><?= number_format((float)$d['rating'], 1) ?></td>
            <td><?= e($d['clinic_location']) ?></td>
            <td class="actions">
                <a class="btn btn-outline btn-sm" href="<?= url('admin/doctors.php?edit=' . $d['id']) ?>">Edit</a>
                <form method="post" action="<?= url('admin/doctors.php') ?>" class="inline" data-confirm="Delete doctor '<?= e($d['doctor_name']) ?>'? Their appointments will be deleted too.">
                    <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
