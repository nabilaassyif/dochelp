<?php
// ---------- DocHelp configuration ----------
define('DB_HOST', 'localhost');
define('DB_NAME', 'dochelp');
define('DB_USER', 'root');
define('DB_PASS', '');

define('ADMIN_FEE', 10000);                 // administration fee (Rp)
define('COOKIE_SECRET', 'change-this-secret-key');  // used to sign the "remember me" cookie
define('REMEMBER_DAYS', 7);
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// BASE_URL is detected automatically (e.g. "/dochelp" when placed in htdocs/dochelp)
$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$appRoot = str_replace('\\', '/', __DIR__);
define('BASE_URL', ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '');

date_default_timezone_set('Asia/Jakarta');
