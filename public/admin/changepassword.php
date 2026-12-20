<?php

require_once __DIR__.'/../../app/app.php';
require_once __DIR__.'/../../app/inc/auth.inc.php';

if ($csrf->verify($_POST['_csrf'] ?? null, 'frmPassword') && is_string($_POST['password'] ?? null) && '' !== $_POST['password']) {
    save_password($_POST['password']);
    die("Password changed. <a href='administration.php'>Login</a>");
} else {
    die('Can not change password');
}
