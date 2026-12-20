<?php

require_once __DIR__.'/../../app/app.php';

$throttle = new LoginThrottle(__DIR__ . '/../../' . $conf['cachedir'] . '/login-attempts.json');
$client   = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$error    = '';

if (isset($_POST['password']) && ($wait = $throttle->retryAfter($client)) > 0) {
    http_response_code(429);
    header('Retry-After: ' . $wait);
    $error = '<p class="error">' . h(_g('Too many failed attempts, try again later.')) . '</p>';
} elseif (isset($_POST['password']) && is_string($_POST['password']) && check_password($_POST['password'])) {
    $throttle->reset($client);
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    header('Location: index.php');
    die();
} elseif (isset($_POST['password'])) {
    $throttle->recordFailure($client);
}

$page_content = <<<FRAGMENT
{$error}
            <form action="" method="post" class="login">
                <fieldset>
                    <p class="field">
                        <label for="password">{$l10n->getString('Password:')}</label>
                        <input type="password" name="password" id="password"/>
                        <input type="submit" class="submit" value="{$l10n->getString('OK')}"/>
                    </p>
                </fieldset>
            </form>
FRAGMENT;

$footer_extra = <<<FRAGMENT
    <script type="text/javascript" nonce="{$cspNonce}">
    <!--
    window.onload = function() {
        document.getElementById('password').focus();
    }
    -->
    </script>

FRAGMENT;

$page_id      = 'admin-login';
$admin_access = 0;

require_once __DIR__ . '/template.php';
