        <header id="header">
            <h1 id="top"><a href="<?php echo h(safe_url($PlanetConfig->getUrl())); ?>"><?php echo $PlanetConfig->getName(); ?></a></h1>
            <nav id="nav-main">
                <ul>
                    <li><a href="./"><?=_g('Back to main page')?></a></li>
                </ul>
            </nav>
            <a class="cta" href="atom.php"><?=_g('Feed (ATOM)')?></a>
        </header>
