<?php

require_once __DIR__.'/../../app/app.php';
require_once __DIR__.'/../../app/inc/auth.inc.php';

if (!$csrf->verify($_POST['_csrf'] ?? null, 'feedmanage')) {
    die('Invalid CSRF token!');
}

if (isset($_POST['opml']) || isset($_POST['add'])) {

    // Load old OPML
    $oldOpml = OpmlManager::load(__DIR__.'/../../custom/people.opml');
    if ($PlanetConfig->getName() === '') {
        $PlanetConfig->setName($oldOpml->getTitle());
    }
    $newOpml = new Opml();
    $newOpml->title = $PlanetConfig->getName();

    // Delete/Save feeds
    if (isset($_POST['delete']) || isset($_POST['save'])){
        foreach ((array) ($_POST['opml'] ?? []) as $person){
            if (!is_array($person)) {
                continue;
            }
            if (isset($_POST['delete'])) {
                //delete mode, check if to be deleted
                if (!isset($person['delete'])){
                    $newOpml->entries[] = Opml::cleanEntry($person);
                }
            } else {
                $newOpml->entries[] = Opml::cleanEntry($person);
            }
        }
    }

    // Add feed
    if (isset($_POST['add'])){
        if (is_feed_url($_POST['url'] ?? null) && 'http://' != $_POST['url']) {
            //autodiscover feed
            $feed = new SimplePie();
            $feed->enable_cache(false);
            $feed->set_timeout(PlanetFeed::TIMEOUT);
            $feed->set_feed_url($_POST['url']);
            if ($conf['checkcerts'] === false) {
                $feed->set_curl_options([
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_SSL_VERIFYPEER => false
                ]);
            }
            $feed->init();
            $feed->handle_content_type();
            $person['name'] = html_entity_decode($feed->get_title());
            $person['website'] = safe_url($feed->get_permalink(), '');
            $person['feed'] = is_feed_url($feed->feed_url) ? $feed->feed_url : '';
            $person['isDown'] = '0';

            if ($person['feed'] !== '') {
                $oldOpml->entries[] = $person;
            }
        }
        $newOpml->entries = $oldOpml->entries;
    }

    // Backup old OPML
    OpmlManager::backup(__DIR__.'/../../custom/people.opml');

    // Save new OPML
    OpmlManager::save($newOpml, __DIR__.'/../../custom/people.opml');
}
header("Location: index.php");
die();
