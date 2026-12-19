<?php
require_once __DIR__ . '/includes/functions.php';
require_role('guest');

$errors = [];
$email = '';
if (http_method() === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') $errors[] = 'Email must be filled.';
    if ($password === '') $errors[] = 'Password must be filled.';

    if (!$errors) {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($password, $u['password'])) {
            $errors[] = 'Wrong email or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            if (!empty($_POST['remember'])) set_remember_cookie((int)$u['id']);   // lasts 1 week
            redirect('index.php');
        }
    }
}
$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<h1>Login</h1>
<?php show_errors($errors); ?>
<form class="card form" method="post" action="" novalidate>
    <?= csrf_field() ?>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" autocomplete="current-password">
    <label class="check"><input type="checkbox" name="remember" value="1"> Remember me (cookie, 1 week)</label>
    <div><button class="btn btn-primary" type="submit">Login</button></div>
    <p class="muted">No account yet? <a href="<?= url('register.php') ?>">Register here</a>.</p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
