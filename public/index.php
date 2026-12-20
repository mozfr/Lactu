<?php
include_once(__DIR__.'/../app/app.php');

//Installed ?
if (!isset($Planet)) {
    echo '<p>' . _g('You might want to <a href="install.php">install Lactu</a>.') . '</p>';
    exit;
}

//Load from cache
$items = Array();
if (0 < $Planet->loadOpml(__DIR__.'/../custom/people.opml')) {
    $Planet->loadFeeds();
    $items = $Planet->getItems();
}

//Prepare output cache
Cache::$enabled = false;
$cache_key      = (count($items)) ? $items[0]->get_id()   : '';
$last_modified  = (count($items)) ? $items[0]->get_date() : '';
$cache_duration = $PlanetConfig->getOutputTimeout()*60;

Cache::setStore(__DIR__ . '/../' . $conf['cachedir'] . '/');

//Go display
$type = $_GET['type'] ?? '';
if (!is_string($type)
    || !preg_match('/^[A-Za-z0-9_-]+$/', $type)
    || !is_file(__DIR__.'/../app/views/'.$type.'/index.tpl.php')) {
    $type = 'default';
}

if (!OutputCache::Start($type, $cache_key, $cache_duration)) {
    include_once(__DIR__.'/../app/views/'.$type.'/index.tpl.php');
    OutputCache::End();
}

if ($conf['debug'] === true) {
    echo "<!-- \$Planet->errors:\n";
    var_dump($Planet->errors);
    echo "-->";
}
