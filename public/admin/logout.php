<?php

require_once __DIR__.'/../../app/app.php';

// POST + CSRF token: a link or an image on another site cannot log the admin out
if ($csrf->verify($_POST['_csrf'] ?? null, 'logout')) {
    $_SESSION = [];
    session_destroy();
}

header('Location: login.php');
die();
