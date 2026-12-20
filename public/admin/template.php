<?php if(!isset($admin_access)) return; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>

<?php
    echo _g('Administration') . ' — ';
    printf(_g('Lactu %s', '%s is the version number for Lactu, this string appears as the tab title in the admin panel'), $lactu_version);
?>
    </title>
    <link rel="stylesheet" media="screen" type="text/css" href="default.css">

    <?=@$header_extra ?: ''; ?>

</head>

<body id="<?=@$page_id ?: ''; ?>">
    <div id="page">
        <header>
            <h1>Lactu</h1>
            <p><a href="../"><?=_g('Back to main page')?></a></p>
        </header>

        <?php if($admin_access == 1) : ?>

        <form class="logout" action="logout.php" method="post">
            <input type="hidden" name="_csrf" value="<?=h($csrf->generate('logout'))?>">
            <button type="submit" class="link"><?=_g('Logout')?></button>
        </form>
        <nav>
            <ul>
                <li id="nav-feed"><a href="index.php"><?=_g('Feeds')?></a></li>
                <li id="nav-admin"><a href="administration.php"><?=_g('Administration')?></a></li>
            </ul>
        </nav>

        <?php endif; ?>



        <div id="content">

        <?=@$page_content ?: ''; ?>

        </div>
    </div>

<?=@$footer_extra ?: ''; ?>

</body>
</html>
