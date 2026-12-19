<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pdo = db();
$errors = [];
$editId = (int)($_GET['edit'] ?? 0);
$nameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $method = http_method();
    $name = trim($_POST['specialty_name'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($method === 'DELETE') {                                         // DELETE
        $st = $pdo->prepare('SELECT COUNT(*) FROM doctors WHERE specialty_id = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            flash('error', 'Cannot delete: some doctors still use this specialty.');
        } else {
            $pdo->prepare('DELETE FROM specialties WHERE id = ?')->execute([$id]);
            flash('success', 'Specialty deleted.');
        }
        redirect('admin/specialties.php');
    }

    // POST (create) and PUT (update) share validation
    if ($name === '') $errors[] = 'Specialty name must be filled.';
    elseif (strlen($name) > 80) $errors[] = 'Specialty name is too long (max 80 characters).';
    else {
        $st = $pdo->prepare('SELECT id FROM specialties WHERE specialty_name = ? AND id <> ?');
        $st->execute([$name, $method === 'PUT' ? $id : 0]);
        if ($st->fetch()) $errors[] = 'Specialty name already exists.';
    }
    if (!$errors) {
        if ($method === 'PUT') {
            $pdo->prepare('UPDATE specialties SET specialty_name = ? WHERE id = ?')->execute([$name, $id]);
            flash('success', 'Specialty updated.');
        } else {
            $pdo->prepare('INSERT INTO specialties (specialty_name) VALUES (?)')->execute([$name]);
            flash('success', 'Specialty added.');
        }
        redirect('admin/specialties.php');
    }
    $nameVal = $name;
    if ($method === 'PUT') $editId = $id;
}

if ($editId && $nameVal === '') {
    $st = $pdo->prepare('SELECT specialty_name FROM specialties WHERE id = ?');
    $st->execute([$editId]);
    $nameVal = $st->fetchColumn() ?: '';
    if ($nameVal === '') $editId = 0;
}
$rows = $pdo->query('SELECT * FROM specialties ORDER BY id')->fetchAll();

$pageTitle = 'Manage Specialties';
require __DIR__ . '/../includes/header.php';
?>
<h1>Admin - Manage Specialties</h1>
<?php show_errors($errors); ?>
<form class="card form" method="post" action="<?= url('admin/specialties.php') ?>">
    <?= csrf_field() ?>
    <?php if ($editId): ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>
    <label for="specialty_name">Specialty Name</label>
    <input type="text" id="specialty_name" name="specialty_name" value="<?= e($nameVal) ?>">
    <div>
        <button class="btn btn-primary" type="submit"><?= $editId ? 'Save Specialty' : 'Add Specialty' ?></button>
        <?php if ($editId): ?><a class="btn btn-outline" href="<?= url('admin/specialties.php') ?>">Cancel</a><?php endif; ?>
    </div>
</form>

<div class="table-wrap">
<table>
    <thead><tr><th>ID</th><th>Specialty Name</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= $r['id'] ?></td>
            <td><?= e($r['specialty_name']) ?></td>
            <td class="actions">
                <a class="btn btn-outline btn-sm" href="<?= url('admin/specialties.php?edit=' . $r['id']) ?>">Edit</a>
                <form method="post" action="<?= url('admin/specialties.php') ?>" class="inline" data-confirm="Delete specialty '<?= e($r['specialty_name']) ?>'?">
                    <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="3" class="muted">No specialties yet.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
