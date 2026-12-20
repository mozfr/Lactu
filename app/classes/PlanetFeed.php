<?php

declare(strict_types=1);

/**
 * Planet person
 */

class PlanetFeed extends SimplePie
{
    /**
     * Maximum number of seconds to wait for a remote feed (connection and
     * transfer). Never use a value <= 0: libcurl then waits forever, and
     * SimplePie includes the timeout in its cache key, so a different value
     * would also bypass the cache filled by the cron job.
     */
    public const TIMEOUT = 5;

    public function __construct(
        public readonly string $name,
        public readonly string $feed,
        public readonly string $website,
        public readonly bool $isDown,
    ) {
        parent::__construct();
        $this->get_registry()->register(\SimplePie\Item::class, PlanetItem::class);
        $this->set_cache_location(__DIR__.'/../../cache');
        $this->set_autodiscovery_level(SIMPLEPIE_LOCATOR_NONE);
        $this->set_feed_url($this->getFeed());
        $this->set_timeout(self::TIMEOUT);
        $this->set_stupidly_fast(true);
    }

    /**
     * A timeout <= 0 would mean "wait forever": use the default one instead.
     */
    public function set_timeout(int $timeout = self::TIMEOUT): void
    {
        parent::set_timeout($timeout > 0 ? $timeout : self::TIMEOUT);
    }

    public function getFeed(): string
    {
        return $this->feed;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getWebsite(): string
    {
        return $this->website;
    }

    public function getIsDown(): bool
    {
        return $this->isDown;
    }

    /**
     * Compare two Person by their name.
     *
     * @param  self $person1
     * @param  self $person2
     * @return int
     */
    public static function compare(self $person1, self $person2): int
    {
        return strcasecmp($person1->name, $person2->name);
    }
}
