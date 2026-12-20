<?php

require_once __DIR__.'/../app/app.php';

if (!is_installed()) {
    die();
}

$url = $_GET['url'] ?? null;
if (!is_string($url) || !is_feed_url($url)) {
    http_response_code(400);
    die('Updating this URL is not allowed.');
}

$xml = new SimpleXMLElement(file_get_contents(custom_path('people.opml')));

foreach ($xml->xpath('/opml/body/outline[@xmlUrl]') as $element)
{
    if ((string) $element->attributes()->xmlUrl === $url)
    {
        $person = new PlanetFeed(
            '',
            $url,
            '',
            false
        );
        $Planet->addPerson($person);

        $Planet->download(1);
        header('Content-type: image/png');
        readfile(__DIR__.'/assets/img/feed.png');
        die();
    }
}

echo 'Updating this URL is not allowed.';