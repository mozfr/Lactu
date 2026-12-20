<?php
include_once(__DIR__.'/../app/app.php');

// Refreshing every feed is expensive: only the command line (a real cron job:
// `php public/cron.php`) and a logged-in administrator may do it.
if (PHP_SAPI !== 'cli' && !is_admin()) {
    http_response_code(403);
    die('Forbidden');
}

//Load OPML
if (0 < $Planet->loadOpml(__DIR__.'/../custom/people.opml')) {
    $Planet->download(1.0);
}

if ($conf['debug'] === true) {
    foreach ($Planet->errors as $error) {
        echo $error->toString() . "\n";
    }
}
