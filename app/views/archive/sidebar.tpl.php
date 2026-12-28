<?php
$all_people = $Planet->getPeople();
usort($all_people, ['PlanetFeed', 'compare']);
?>
<div id="sidebar">
    <div id="sidebar-people">
        <h2><?=_g('People')?> (<?php echo count($all_people); ?>)</h2>
        <ul>
            <?php foreach ($all_people as $person) : ?>
            <li>
                <a href="<?php echo htmlspecialchars($person->getFeed(), ENT_QUOTES, 'UTF-8'); ?>" title="<?=_g('Feed')?>"><img src="postload.php?url=<?php echo urlencode($person->getFeed()); ?>" alt="<?=_g('Feed')?>" height="12" width="12" /></a>
                <a href="<?php echo h(safe_url($person->getWebsite())); ?>" title="<?=_g('Website')?>"><?php echo htmlspecialchars($person->getName(), ENT_QUOTES, 'UTF-8'); ?></a>
            </li>
            <?php endforeach; ?>
        </ul>
        <p>
        <a href="opml.php"><img src="assets/img/opml.png" alt="<?=_g('Feed')?>" height="12" width="12" />&nbsp;<?=_g('All feeds in OPML format')?></a>
        </p>
        <a class="cta sidebar-cta" href="atom.php"><?=_g('Feed (ATOM)')?></a>
        <a class="cta sidebar-cta" href="./"><?=_g('Back to main page')?></a>
    </div>
</div>
