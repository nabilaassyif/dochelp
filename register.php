<?php
require_once __DIR__ . '/includes/functions.php';
require_role('guest');

$errors = [];
$v = ['username' => '', 'email' => '', 'phone' => ''];
if (http_method() === 'POST') {
    csrf_check();
    $v['username'] = trim($_POST['username'] ?? '');
    $v['email'] = trim($_POST['email'] ?? '');
    $v['phone'] = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $pdo = db();

    // Username
    if ($v['username'] === '') $errors[] = 'Username must be filled.';
    elseif (!preg_match('/^[A-Za-z]+$/', $v['username'])) $errors[] = 'Username must only contain letters.';
    elseif (strlen($v['username']) > 50) $errors[] = 'Username is too long (max 50 characters).';
    else {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE name = ?'); $st->execute([$v['username']]);
        if ($st->fetch()) $errors[] = 'Username is already taken.';
    }
    // Email
    if ($v['email'] === '') $errors[] = 'Email must be filled.';
    elseif (!preg_match('/^[^@\s]+@gmail\.com$/i', $v['email'])) $errors[] = 'Email must end with @gmail.com.';
    elseif (strlen($v['email']) > 120) $errors[] = 'Email is too long.';
    else {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ?'); $st->execute([$v['email']]);
        if ($st->fetch()) $errors[] = 'Email is already registered.';
    }
    // Phone
    if ($v['phone'] === '') $errors[] = 'Phone number must be filled.';
    elseif (!preg_match('/^[0-9]{10,13}$/', $v['phone'])) $errors[] = 'Phone number must be numbers only, 10 - 13 characters.';
    // Password
    if ($pass === '') $errors[] = 'Password must be filled.';
    elseif (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($confirm !== $pass) $errors[] = 'Confirm password must match the password.';

    if (!$errors) {
        // password_hash() = bcrypt with a random per-password SALT stored inside the hash
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $st = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'member')");
        $st->execute([$v['username'], $v['email'], $v['phone'], $hash]);
        flash('success', 'Registration successful. Please login.');
        redirect('login.php');
    }
}
$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>
<h1>Register</h1>
<?php show_errors($errors); ?>
<form class="card form" method="post" action="" novalidate id="registerForm">
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= e($v['username']) ?>" autocomplete="username">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($v['email']) ?>" placeholder="name@gmail.com" autocomplete="email">
    <label for="phone">Phone Number</label>
    <input type="text" id="phone" name="phone" value="<?= e($v['phone']) ?>" inputmode="numeric" autocomplete="tel">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" autocomplete="new-password">
    <label for="confirm_password">Confirm Password</label>
    <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password">
    <div><button class="btn btn-primary" type="submit">Register</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
