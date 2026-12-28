        <header id="header">
            <h1 id="top"><a class="mozfrtext" href="<?php echo h(safe_url($PlanetConfig->getUrl())); ?>">moz<span>fr</span></a></h1>
            <nav id="nav-main" role="navigation">
                <ul>
                    <li><a href="https://www.mozfr.org">Accueil</a></li>
                    <li><a href="https://blog.mozfr.org">Nouvelles</a></li>
                    <li><a href="https://forums.mozfr.org">Forums</a></li>
                    <li><a class="active" href="https://planete.mozfr.org">Planète</a></li>
                    <li><a href="https://www.mozfr.org/participer/">Participer</a></li>
                    <li><a href="https://www.mozfr.org/manifesto/">À propos</a></li>
                    <li><a href="?type=archive"><?=_g('See all headlines')?></a></li>
                </ul>
            </nav>
            <a class="cta" href="atom.php"><?=_g('Feed (ATOM)')?></a>
        </header>
