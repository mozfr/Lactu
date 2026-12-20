<?php

require_once __DIR__.'/../app/app.php';

// This is an helper function returning an html table row to avoid code duplication
function installStatus($str, $msg, $result) {
    $class = ($result) ? 'ok' : 'fail';
    return '<tr><td>' . $str . '</td><td class="' . $class . '">' . $msg . '</td></tr>';
}

// If the config file exists and the auth variables are set, lactu is already installed
if (is_installed()) {
    $status = 'installed';
} elseif (isset($_POST['url']) && is_string($_POST['password'] ?? null) && $_POST['password'] !== '') {

    // Do not try to use the file of an invalid locale
    // (not named $locale: Simplel10n keeps its translations in the global $locale)
    $selectedLocale = (string) ($_POST['locale'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $selectedLocale)
    || !is_file(__DIR__ . "/../app/l10n/$selectedLocale.lang")) {
        $selectedLocale = 'en';
    }

    $save = [];
    //Save config file
    $config = array_merge(PlanetConfig::$defaultConfig, [
        'url'    => safe_url(is_string($_POST['url']) ? $_POST['url'] : '', PlanetConfig::$defaultConfig['url']),
        'name'   => filter_var((string) ($_POST['title'] ?? ''), FILTER_SANITIZE_SPECIAL_CHARS),
        'locale' => $selectedLocale,
    ]);

    $CreatePlanetConfig = new PlanetConfig($config);
    // 'x': fail if the file exists, so that two simultaneous installs cannot overwrite each other
    $configHandle = @fopen(custom_path('config.yml'), 'x');
    if ($configHandle === false) {
        $save['config'] = false;
    } else {
        $save['config'] = fwrite($configHandle, $CreatePlanetConfig->toYaml());
        fclose($configHandle);
    }

    OpmlManager::save(new Opml(), custom_path('people.opml'));

    //Save password
    $save['password'] = save_password((string) ($_POST['password'] ?? ''));

    if ($save['config'] !== false && $save['password']) {
        $status = 'installed';
    }
} else {

    // We start by malking sure we have PHP5 as a base requirement
    if(version_compare(PHP_VERSION, '5.6.0') >= 0) {
        $strInstall = installStatus('Server is running at least PHP 5.6', 'OK',true);
        $strRecommendation = '';
    } else {
        $strInstall = installStatus('Server is running at least PHP 5.6', 'FAIL',false);
        $strRecommendation = '<li>Check your server documentation to activate at least PHP 5.6</li>';
    }

    // Writable file requirements
    $tests = [
        '/custom',
        '/custom/people.opml',
        '/app/inc/pwd.inc.php',
        '/cache',
    ];

    // We now test that all required files and directories are writable.
    foreach ($tests as $v) {
        if(touch(dirname(__DIR__) . $v)) {
            $strInstall .= installStatus("<code>$v</code> is writable", 'OK', true);
            unlink(dirname(__DIR__) . $v);
        } else {
            $strInstall .= installStatus("<code>$v</code> is writable", 'FAIL',false);
            $strRecommendation .= "<li>Make <code>$v</code> writable with CHMOD</li>";
        }
    }

    // We can now decide if we install lactu or not
    $status = ($strRecommendation != '') ? 'error' : 'install';

}

require_once views_path('install.tpl.php');