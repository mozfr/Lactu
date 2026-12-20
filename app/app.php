<?php

error_reporting(0);

require_once __DIR__.'/../vendor/autoload.php';

$savedConfig  = __DIR__.'/../custom/config.yml';
$lactu_version = file_get_contents(__DIR__.'/../VERSION');

// Random value of the request: only the inline scripts which have it are allowed to run
$cspNonce = base64_encode(random_bytes(16));
send_security_headers($cspNonce);

// Refuse session ids chosen by the client (session fixation)
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

if (is_installed()) {
    $conf = Spyc::YAMLLoad($savedConfig);

    // this is a check to upgrade older config file without l10n
    if(!isset($conf['locale'])) {
        $resetPlanetConfig = new PlanetConfig($conf);
        file_put_contents($savedConfig, $resetPlanetConfig->toYaml());
        $conf = Spyc::YAMLLoad($savedConfig);
    }

    $PlanetConfig = new PlanetConfig($conf);
    $Planet = new Planet($PlanetConfig);

    if ($conf['debug']) {
        error_reporting(E_ALL);
        // Errors reveal paths and internals: only show them to the person running
        // the instance (command line, local access, logged-in admin), log them for the others.
        $debugVisible = PHP_SAPI === 'cli'
            || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            || is_admin();
        ini_set('display_errors', $debugVisible ? '1' : '0');
        ini_set('log_errors', '1');
    }

}

$l10n = new Simplel10n($conf['locale'] ?? 'en');
$csrf = new CSRF();
