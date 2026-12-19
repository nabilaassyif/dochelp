<?php
require_once __DIR__ . '/includes/functions.php';
$_SESSION = [];
session_destroy();
clear_remember_cookie();
session_start();
flash('success', 'You have been logged out.');
redirect('index.php');
