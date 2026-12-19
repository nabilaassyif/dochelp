<?php
require_once __DIR__ . '/functions.php';
$user = current_user();
$role = role();
$self = ltrim(substr(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']), strlen(BASE_URL)), '/');
$pageTitle = $pageTitle ?? 'DocHelp';

$links = ['guest' => [['index.php', 'Home'], ['doctors.php', 'Doctors']],
          'member' => [['index.php', 'Home'], ['doctors.php', 'Doctors'], ['book.php', 'Book'], ['dashboard.php', 'Dashboard']],
          'admin' => [['index.php', 'Home'], ['doctors.php', 'Doctors'], ['admin/specialties.php', 'Specialty'],
                      ['admin/doctors.php', 'Manage Doctors'], ['admin/appointments.php', 'Manage Appointments'], ['admin/payments.php', 'Manage Payments']]];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - DocHelp</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<header class="navbar">
    <div class="container nav-inner">
        <a class="logo" href="<?= url('index.php') ?>">DocHelp</a>
        <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false">&#9776;</button>
        <nav class="nav-links" id="navLinks">
            <?php foreach ($links[$role] as [$href, $label]): ?>
                <a href="<?= url($href) ?>" class="<?= $self === $href ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="nav-user">
            <?php if ($user): ?>
                <span>Hi, <?= e($user['name']) ?></span>
                <a class="btn btn-outline" href="<?= url('logout.php') ?>">Logout</a>
            <?php else: ?>
                <a class="btn btn-outline" href="<?= url('login.php') ?>">Login</a>
                <a class="btn btn-primary" href="<?= url('register.php') ?>">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="container page">
<?php show_flash(); ?>
