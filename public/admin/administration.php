<?php

require_once __DIR__.'/../../app/app.php';
require_once __DIR__.'/../../app/inc/auth.inc.php';


$opml         = OpmlManager::load(__DIR__.'/../../custom/people.opml');
$opml_people  = $opml->getPeople();
$page_id      = 'admin-admin';
$header_extra = <<<"HTML"
    <script nonce="{$cspNonce}">
    window.onload = function(){
        var formManage = document.getElementById('frmPurge');
        formManage.onsubmit = function(){
            return confirm("{$l10n->getString('Are you sure you want to purge the cache?')}");
        }
    }
    </script>

HTML;

// Settings that weaken the security of the instance: say it loudly
$warnings = '';
if ($PlanetConfig->checkcerts === false) {
    $warnings .= '<p class="error">' . h(_g('Warning: certificate checks are disabled (checkcerts: false), feeds are fetched without verifying the identity of the server.')) . '</p>';
}
if ($PlanetConfig->debug) {
    $warnings .= '<p class="error">' . h(_g('Warning: debug mode is on (debug: true), turn it off on a public site.')) . '</p>';
}

$page_content = <<<"FRAGMENT"
{$warnings}

            <div class="widget">
                <h3>{$l10n->getString('Clear cache')}</h3>
                <form action="purgecache.php" method="post" id="frmPurge">
                    <input type="hidden" value="{$csrf->generate('frmPurge')}" name="_csrf">
                    <p><label>{$l10n->getString('Clear cache:')}</label><input type="submit" class="submit delete" name="purge" id="purge" value="{$l10n->getString('Clear')}" /></p>
                    <p class="help">{$l10n->getString('Clearing the cache will make Lactu reload all feeds.')}</p>
                </form>
            </div>

            <div class="widget">
                <h3>{$l10n->getString('Change administrator password')}</h3>
                <form action="changepassword.php" method="post" id="frmPassword">
                    <input type="hidden" value="{$csrf->generate('frmPassword')}" name="_csrf">
                    <p><label for="password">{$l10n->getString('New password:')}</label> <input type="password" class="text" value="" name="password" id="password" size="20" /> <input type="submit" class="submit delete" name="changepwd" id="changepwd" value="{$l10n->getString('Change password')}" /></p>
                </form>
            </div>

FRAGMENT;

$footer_extra = '';
$admin_access = 1;
require_once __DIR__ . '/template.php';
