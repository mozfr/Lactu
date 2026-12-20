<?php

/**
 * Path to the _custom_ directory.
 *
 * @param  string $file Append this filename to the returned path.
 * @return string
 */
function custom_path($file = '')
{
    return __DIR__.'/../custom' . (!empty($file) ? '/'.$file : '');
}

/**
 * Path to the _views_ directory.
 *
 * @param  string $file Append this filename to the returned path.
 * @return string
 */
function views_path($file = '')
{
    return __DIR__.'/views' . (!empty($file) ? '/'.$file : '');
}

/**
 * Path to the _inc_ directory (authentication files).
 *
 * @param  string $file Append this filename to the returned path.
 * @return string
 */
function inc_path($file = '')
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
 * Is Lactu installed?
 *
 * @return bool
 */
function is_installed()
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
function _g($str, $comment='')
{
    return Simplel10n::getString($str, $comment);
}

/**
 * Reset the Lactu instance.
 */
function removeCustomFiles()
{
    $toRemove = [
        custom_path('config.yml'),
        custom_path('people.opml'),
        custom_path('people.opml.bak'),
        custom_path('cache'),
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
 * (same size and same value).
 *
 * @param  string $known_string
 * @param  string $user_string
 * @return bool
 */
function _hash_equals($known_string = '', $user_string = '')
{
    // In our case, it's not problematic if `$known_string`'s 
    // size leaks, we will only compare password hashes and 
    // CSRF tokens—their size is already somehow public.
    if (!is_string($known_string) || !is_string($user_string) 
         || strlen($known_string) !== strlen($user_string)) {
        return false;
    }

    $ret = 0;    

    // Do not stop the comparison when a difference is found,
    // always completely compare them.
    for ($i = 0; $i < strlen($known_string); $i++) {
        $ret |=  (ord($known_string[$i]) ^ ord($user_string[$i]));
    }   

    return !$ret;
}

