<?php

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * An unresponsive feed must never block Lactu for longer than PlanetFeed::TIMEOUT.
 *
 * Regression test: Planet::loadFeeds() used `set_timeout(-1)`, which libcurl
 * treats as "wait forever" (and which also made SimplePie ignore the cache
 * filled by cron.php, as the timeout is part of its cache key).
 */
class PlanetFeedTest extends TestCase
{
    private const PORT = 8085;

    private static ?Process $server = null;
    private static string $dir;

    public static function setUpBeforeClass(): void
    {
        // PlanetFeed caches in <root>/cache, which is not versioned
        $cache = __DIR__ . '/../cache';
        if (!is_dir($cache)) {
            mkdir($cache);
        }

        // A web server that accepts connections but never answers in time
        self::$dir = sys_get_temp_dir() . '/lactu-hang-' . getmypid();
        mkdir(self::$dir);
        file_put_contents(self::$dir . '/router.php', '<?php sleep(30);');

        self::$server = new Process(
            [PHP_BINARY, '-S', 'localhost:' . self::PORT, self::$dir . '/router.php']
        );
        self::$server->start();
        sleep(1);
    }

    public static function tearDownAfterClass(): void
    {
        self::$server?->stop(0);
        @unlink(self::$dir . '/router.php');
        @rmdir(self::$dir);
    }

    public function test_timeout_is_a_positive_bounded_number_of_seconds(): void
    {
        $feed = new PlanetFeed('name', 'http://localhost/feed.xml', '', false);

        $this->assertSame(PlanetFeed::TIMEOUT, $feed->timeout);
        $this->assertGreaterThan(0, $feed->timeout);
        $this->assertLessThanOrEqual(10, $feed->timeout);
    }

    public function test_load_feeds_gives_up_on_an_unresponsive_feed(): void
    {
        $planet = new Planet(new PlanetConfig([
            'name'   => 'Test',
            'url'    => 'http://localhost/',
            'locale' => 'en',
        ]));
        $planet->addPerson(new PlanetFeed(
            'hang',
            'http://localhost:' . self::PORT . '/hang.xml?' . uniqid(),
            '',
            false
        ));

        $start = microtime(true);
        $planet->loadFeeds();
        $elapsed = microtime(true) - $start;

        $this->assertSame([], $planet->getItems());
        $this->assertLessThan(PlanetFeed::TIMEOUT + 3, $elapsed);
    }
}
