<?php

declare(strict_types=1);

/**
 * Path to the _custom_ directory.
 *
 * @param  string $file Append this filename to the returned path.
 * @return string
 */
function custom_path(string $file = ''): string
{
    return __DIR__.'/../custom' . (!empty($file) ? '/'.$file : '');
}

/**
 * Path to the _views_ directory.
 *
 * @param  string $file Append this filename to the returned path.
 * @return string
 */
function views_path(string $file = ''): string
{
    return __DIR__.'/views' . (!empty($file) ? '/'.$file : '');
}

/**
 * Path to the _inc_ directory (authentication files).
 *
 * @param  string $file Append this filename to the returned path.
 * @return string
 */
function inc_path(string $file = ''): string
{
    return __DIR__.'/inc' . (!empty($file) ? '/'.$file : '');
}

/**
 * Path to the file holding the administrator password hash.
 */
function password_file(): string
{
    return inc_path('pwd.inc.php');
}

/**
 * Save the administrator password, hashed.
 *
 * @param  string $password
 * @return bool
 */
function save_password(string $password): bool
{
    // var_export() because a hash contains "$" characters
    $code = '<?php $password_hash = ' . var_export(password_hash($password, PASSWORD_DEFAULT), true) . ";\n";
    $saved = file_put_contents(password_file(), $code) !== false;

    // Make sure that the new password is used right away
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate(password_file(), true);
    }

    return $saved;
}

/**
 * Is this the administrator password?
 *
 * @param  string $password
 * @return bool
 */
function check_password(string $password): bool
{
    if (!is_file(password_file())) {
        return false;
    }

    require password_file(); // defines $password_hash

    return isset($password_hash) && password_verify($password, $password_hash);
}

/**
 * Is the current visitor logged in the administration?
 *
 * @return bool
 */
function is_admin(): bool
{
    return ($_SESSION['admin'] ?? false) === true;
}

/**
 * Escape a value to print it in a HTML page, in a text or in an attribute.
 *
 * @param  string|null $text
 * @return string
 */
function h(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Only let an absolute web address (http or https) through: the address of a
 * link coming from a feed can be "javascript:..." or "data:...".
 *
 * @param  string|null $url
 * @param  string      $fallback Returned for any other address
 * @return string
 */
function safe_url(?string $url, string $fallback = '#'): string
{
    // Browsers ignore spaces and control characters inside a scheme ("java\tscript:")
    $url = (string) preg_replace('/[\x00-\x20\x7f]+/', '', (string) $url);

    return preg_match('#^https?://[^/?\#]#i', $url) === 1 ? $url : $fallback;
}

/**
 * Only http(s) feeds can be fetched: anything else (a local path, file://,
 * ftp://, gopher://...) could be used to read files or reach internal services.
 *
 * @param  mixed $url
 * @return bool
 */
function is_feed_url(mixed $url): bool
{
    return is_string($url) && safe_url($url, '') !== '' && safe_url($url, '') === $url;
}

/**
 * Send the HTTP headers which protect our pages.
 *
 * The Content-Security-Policy only lets the scripts which have the nonce of
 * the request run, so a script or an event handler in the content of a feed
 * (or a "javascript:" link) does nothing, even if it went through the sanitizer.
 *
 * @param string $nonce Random value, to put in the "nonce" attribute of our inline scripts
 */
function send_security_headers(string $nonce): void
{
    if (headers_sent() || PHP_SAPI === 'cli') {
        return;
    }

    header_remove('X-Powered-By');
    header('Content-Security-Policy: ' . implode('; ', [
        "default-src 'none'",
        "script-src 'nonce-$nonce'",
        "style-src 'self' 'unsafe-inline'",
        // Feeds are full of images from everywhere
        'img-src * data:',
        "font-src 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
        "base-uri 'none'",
    ]));
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/**
 * Is Lactu installed?
 *
 * @return bool
 */
function is_installed(): bool
{
    return file_exists(custom_path('config.yml')) && file_exists(custom_path('people.opml'));
}

/**
 * Shortcut to Simplel10n::getString().
 *
 * @param  string $str
 * @param  string $comment
 * @return string
 */
function _g(string $str, string $comment = ''): string
{
    return Simplel10n::getString($str, $comment);
}

/**
 * Reset the Lactu instance.
 */
function removeCustomFiles(): void
{
    $toRemove = [
        custom_path('config.yml'),
        custom_path('people.opml'),
        custom_path('people.opml.bak'),
        custom_path('cache'),
        __DIR__ . '/../cache/login-attempts.json',
        password_file(),
    ];

    foreach ($toRemove as $path) {
        if (file_exists($path)) {
            unlink($path);
        }
    }
}

/**
 * Compare two strings in a constant-time manner.
 *
 * It returns `true` if both strings are exactly the same
 * (same size and same value), and `false` for anything that is not a string.
 *
 * @param  mixed $known_string
 * @param  mixed $user_string
 * @return bool
 */
function _hash_equals(mixed $known_string = '', mixed $user_string = ''): bool
{
    return is_string($known_string)
        && is_string($user_string)
        && hash_equals($known_string, $user_string);
}
