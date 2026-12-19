<?php
$pageTitle = 'Doctor Listing';
require __DIR__ . '/includes/header.php';

// GET request: filter by name and specialty
$name = trim($_GET['name'] ?? '');
$spec = (int)($_GET['specialty'] ?? 0);

$sql = 'SELECT d.*, s.specialty_name FROM doctors d JOIN specialties s ON s.id = d.specialty_id WHERE 1=1';
$params = [];
if ($name !== '') { $sql .= ' AND d.doctor_name LIKE ?'; $params[] = '%' . $name . '%'; }
if ($spec > 0)    { $sql .= ' AND d.specialty_id = ?';   $params[] = $spec; }
$sql .= ' ORDER BY d.doctor_name';
$st = db()->prepare($sql);
$st->execute($params);
$doctors = $st->fetchAll();
$specialties = db()->query('SELECT * FROM specialties ORDER BY specialty_name')->fetchAll();
?>
<h1>Doctor Listing</h1>
<form class="card form" method="get" action="">
    <label for="name">Find Doctor Name</label>
    <input type="text" id="name" name="name" value="<?= e($name) ?>" placeholder="e.g. Alex">
    <label for="specialty">Filter Specialty</label>
    <select id="specialty" name="specialty">
        <option value="0">All Specialty</option>
        <?php foreach ($specialties as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $spec === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['specialty_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <div><button class="btn btn-primary" type="submit">Filter</button> <a class="btn btn-outline" href="<?= url('doctors.php') ?>">Reset</a></div>
</form>

<?php foreach ($doctors as $d) doctor_card($d, true); ?>
<?php if (!$doctors): ?><div class="card"><p class="muted">No doctors match your search.</p></div><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
