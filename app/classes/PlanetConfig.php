<?php

declare(strict_types=1);

/**
 * Planet configuration class
 */
class PlanetConfig
{

    /** @var array<string, mixed> */
    protected array $conf = [];

    /** @var array<string, mixed> */
    public static array $defaultConfig = [
        'url'           => 'http://www.example.com/',
        'name'          => '',
        'locale'        => 'en',
        'items'         => 10,
        'shuffle'       => 0,
        'refresh'       => 240,
        'cache'         => 10,
        'nohtml'        => 0,
        'postmaxlength' => 0,
        'categories'    => '',
        'cachedir'      => './cache',
        'debug'         => false,
        'checkcerts'    => true,
    ];

    /**
     * PlanetConfig constructor.
     * @param array<string, mixed> $userConfig
     * @param bool  $useDefaultConfig
     */
    public function __construct(array $userConfig = [], bool $useDefaultConfig = true)
    {
        $default = $useDefaultConfig ? self::$defaultConfig : [];
        $this->conf = $this->merge($default, $userConfig);
    }

    /**
     * Merge the configuration of the user in the default one.
     *
     * @param array<string, mixed> $default
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    protected function merge(array $default = [], array $user = []): array
    {
        return array_merge($default, $this->normalizeArrayKeys($user));
    }

    // The values come from a YAML file: cast them to the type we promise.

    public function getUrl(): string
    {
        return (string) ($this->conf['url'] ?? self::$defaultConfig['url']);
    }

    public function getName(): string
    {
        return (string) ($this->conf['name'] ?? self::$defaultConfig['name']);
    }

    public function setName(string $name): void
    {
        $this->conf['name'] = $name;
    }

    public function getCacheTimeout(): int
    {
        return (int) ($this->conf['refresh'] ?? self::$defaultConfig['refresh']);
    }

    public function getOutputTimeout(): int
    {
        return (int) ($this->conf['cache'] ?? self::$defaultConfig['cache']);
    }

    /**
     * @deprecated
     */
    public function getShuffle(): int
    {
        return (int) ($this->conf['shuffle'] ?? self::$defaultConfig['shuffle']);
    }

    public function getMaxDisplay(): int
    {
        return (int) ($this->conf['items'] ?? self::$defaultConfig['items']);
    }

    /**
     * @deprecated
     */
    public function getNoHTML(): int
    {
        return (int) ($this->conf['nohtml'] ?? self::$defaultConfig['nohtml']);
    }

    /**
     * @deprecated
     */
    public function getPostMaxLength(): int
    {
        return (int) ($this->conf['postmaxlength'] ?? self::$defaultConfig['postmaxlength']);
    }

    public function getCategories(): string
    {
        return (string) ($this->conf['categories'] ?? self::$defaultConfig['categories']);
    }

    public function toYaml(): string
    {
        return Spyc::YAMLDump($this->conf, 4);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->conf;
    }

    public function getDebug(): bool
    {
        return (bool) ($this->conf['debug'] ?? self::$defaultConfig['debug']);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefaultConfig(): array
    {
        return self::$defaultConfig;
    }

    /**
     * Normalize the name of a configuration key.
     *
     * @param  string|int $key
     * @return string
     */
    protected function normalizeKeyName(string|int $key): string
    {
        return strtolower((string) $key);
    }

    /**
     * Normalize all the keys of the array.
     *
     * @param  array<string|int, mixed> $array
     * @return array<string|int, mixed>
     */
    protected function normalizeArrayKeys(array $array = []): array
    {
        foreach ($array as $key => $value) {
            $normalized = $this->normalizeKeyName($key);
            if ($normalized !== $key) {
                $array[$this->normalizeKeyName($key)] = $value;
                unset($array[$key]);
            }
        }

        return $array;
    }

    /**
     * Generic configuration getter.
     *
     * @return mixed|null
     */
    public function __get(string $key): mixed
    {
        $key = $this->normalizeKeyName($key);

        return array_key_exists($key, $this->conf) ?
            $this->conf[$key] :
            null;
    }

    /**
     * Generic configuration setter.
     *
     * @param string $key
     * @param mixed  $value
     */
    public function __set(string $key, mixed $value): void
    {
        $key = $this->normalizeKeyName($key);

        $this->conf[$key] = $value;
    }

}
