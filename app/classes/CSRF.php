<?php

declare(strict_types=1);

class CSRF
{
    const string HMAC_ALGORITHM = 'sha1';

    const string SESSION_KEY_NAME = '_csrf_key';

    /**
     * Ensure that a CSRF token is valid for a given action.
     *
     * @param  mixed       $token  Normally a string, it comes from a form
     * @param  string|null $action
     * @return bool
     */
    public static function verify(mixed $token = '', ?string $action = null): bool
    {
        if (!is_string($token) || !is_string($action)) {
            return false;
        }

        $known = self::generate($action);
        return hash_equals($known, $token);
    }

    /**
     * Generate a CSRF token for a given action.
     *
     * @param  string $action
     * @throws InvalidArgumentException
     * @return string
     */
    public static function generate(?string $action = null): string
    {
        if (!is_string($action)) {
            throw new InvalidArgumentException('A valid action must be defined.');
        }
        return hash_hmac(self::HMAC_ALGORITHM, $action, self::getKey());
    }

    /**
     * Get HMAC key.
     *
     * @return string
     */
    public static function getKey(): string
    {
        if (empty($_SESSION[self::SESSION_KEY_NAME])) {
            $_SESSION[self::SESSION_KEY_NAME] = random_bytes(16);
        }
        return $_SESSION[self::SESSION_KEY_NAME];
    }
}
