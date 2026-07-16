<?php
require_once __DIR__ . '/db.php';

if (auth_check()) {
    audit_log('User Logout', 'User logged out via PHP Native.');
}

auth_logout();
header('Location: index.php');
exit;
