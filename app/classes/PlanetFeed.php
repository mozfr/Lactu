<?php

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

    public $name;
    public $feed;
    public $website;
    public $isDown;

    public function __construct($name, $feed, $website, $isDown)
    {
        $this->name    = $name;
        $this->feed    = $feed;
        $this->website = $website;
        $this->isDown  = $isDown;
        parent::__construct();
        $this->set_item_class('PlanetItem');
        $this->set_cache_location(__DIR__.'/../../cache');
        $this->set_autodiscovery_level(SIMPLEPIE_LOCATOR_NONE);
        $this->set_feed_url($this->getFeed());
        $this->set_timeout(self::TIMEOUT);
        $this->set_stupidly_fast(true);
    }

    /**
     * A timeout <= 0 would mean "wait forever": use the default one instead.
     */
    public function set_timeout(int $timeout = self::TIMEOUT)
    {
        parent::set_timeout($timeout > 0 ? $timeout : self::TIMEOUT);
    }

    public function getFeed()
    {
        return $this->feed;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getWebsite()
    {
        return $this->website;
    }

    public function getIsDown()
    {
        return $this->isDown;
    }

    /**
     * Compare two Person by their name.
     *
     * @param  $person1
     * @param  $person2
     * @return int
     */
    public static function compare($person1, $person2)
    {
        return strcasecmp($person1->name, $person2->name);
    }
}
