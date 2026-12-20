<?php
require_once __DIR__ . '/../app/app.php';

// The OPML file lives outside of the web root, serve it from here
if (!is_installed()) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/x-opml; charset=UTF-8');
readfile(custom_path('people.opml'));
