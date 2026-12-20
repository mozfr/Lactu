<?php

declare(strict_types=1);

class Simplel10n
{
    /** @var array<string, string> Translations of the current locale */
    private static array $strings = [];

    public string $l10nFolder;

    public function __construct(public string $locale = 'en')
    {
        self::$strings    = [];
        $this->l10nFolder = __DIR__ . '/../l10n/';
        self::load($this->l10nFolder . $this->locale);
    }

    public function setL1OnFolder(string $path): void
    {
        $this->l10nFolder = $path;
    }

    public static function getString(string $str, string $comment = ''): string
    {
        if (array_key_exists($str, self::$strings)) {
            return trim(str_replace('{ok}', '', self::$strings[$str]));
        }

        return $str;
    }

    /*
     * This is the same as getString except that we don't remove the {ok} string
     * This is needed only for the extraction script
     */
    public static function extractString(string $str, string $comment = ''): string
    {
        return self::$strings[$str] ?? $str;
    }

    public static function load(string $pathToFile): void
    {
        if (!file_exists($pathToFile . '.lang')) {
            return;
        }

        $file = file($pathToFile . '.lang') ?: [];

        foreach ($file as $k => $v) {
            if (str_starts_with($v, ';') && !empty($file[$k + 1])) {
                self::$strings[trim(substr($v, 1))] = trim($file[$k + 1]);
            }
        }
    }

    /**
     * Forget the translations that were loaded.
     */
    public static function reset(): void
    {
        self::$strings = [];
    }
}
