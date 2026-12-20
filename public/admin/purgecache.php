<?php

require_once __DIR__.'/../../app/app.php';
require_once __DIR__.'/../../app/inc/auth.inc.php';

if (isset($_POST['purge']) && $csrf->verify($_POST['_csrf'] ?? null, 'frmPurge')) {
    $dir = __DIR__.'/../../cache/';

    $dh = opendir($dir);
    if ($dh === false) {
        die('Cache folder not readable');
    }

    while ($filename = readdir($dh)) {
        // Keep the login throttle: purging the cache must not reset it
        if ($filename == '.' OR $filename == '..' OR $filename === 'login-attempts.json') {
            continue;
        }

        if (filemtime($dir . DIRECTORY_SEPARATOR . $filename) < time()) {
            @unlink($dir . DIRECTORY_SEPARATOR . $filename);
        }
    }
}

header('Location: administration.php');
die();
