<?php

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * An unresponsive feed must never block Lactu for longer than PlanetFeed::TIMEOUT,
 * whatever the number of unresponsive feeds.
 *
 * Regressions covered:
 * - Planet::loadFeeds() used `set_timeout(-1)`, which libcurl treats as "wait
 *   forever" (and which also made SimplePie ignore the cache filled by cron.php,
 *   as the timeout is part of its cache key).
 * - SimplePie fetches feeds one after the other: N dead feeds meant N timeouts.
 */
class PlanetFeedTest extends TestCase
{
    private const int OK_PORT = 8085;

    private static ?Process $server = null;
    private static string $dir;

    /** @var resource A socket that accepts connections and never answers */
    private static $blackhole;
    private static int $blackholePort;

    /** @var string[] Cache files that existed before the tests */
    private static array $cacheBefore = [];

    public static function setUpBeforeClass(): void
    {
        // PlanetFeed caches in <root>/cache, which is not versioned
        $cache = __DIR__ . '/../cache';
        if (!is_dir($cache)) {
            mkdir($cache);
        }
        self::$cacheBefore = glob($cache . '/*') ?: [];

        // The kernel completes the connections of a listening socket, even if
        // nobody calls accept(): the client sends its request and waits forever.
        self::$blackhole = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        self::assertNotFalse(self::$blackhole, "Could not open a socket: $error");
        self::$blackholePort = (int) explode(':', stream_socket_get_name(self::$blackhole, false))[1];

        // A healthy feed, that counts the requests it gets
        self::$dir = sys_get_temp_dir() . '/lactu-feed-' . getmypid();
        mkdir(self::$dir);
        file_put_contents(self::$dir . '/router.php', <<<'PHP'
            <?php
            file_put_contents(__DIR__ . '/hits.log', $_SERVER['REQUEST_URI'] . "\n", FILE_APPEND);
            header('Content-Type: application/rss+xml');
            echo '<?xml version="1.0"?><rss version="2.0"><channel><title>T</title>'
               . '<link>http://example.org/</link><description>d</description>'
               . '<item><title>Hello</title><link>http://example.org/1</link><guid>1</guid>'
               . '<pubDate>Mon, 01 Jan 2024 00:00:00 +0000</pubDate></item></channel></rss>';
            PHP);

        self::$server = new Process(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::OK_PORT, self::$dir . '/router.php']
        );
        self::$server->start();
        sleep(1);
    }

    public static function tearDownAfterClass(): void
    {
        self::$server?->stop(0);
        if (is_resource(self::$blackhole)) {
            fclose(self::$blackhole);
        }
        array_map(unlink(...), glob(self::$dir . '/*') ?: []);
        @rmdir(self::$dir);

        // Don't leave our cache files behind
        foreach (glob(__DIR__ . '/../cache/*') ?: [] as $file) {
            if (!in_array($file, self::$cacheBefore, true)) {
                @unlink($file);
            }
        }
    }

    private function hang(string $name = 'hang'): string
    {
        return 'http://127.0.0.1:' . self::$blackholePort . "/$name.xml?" . uniqid();
    }

    private function healthy(): string
    {
        return 'http://127.0.0.1:' . self::OK_PORT . '/ok.xml?' . uniqid();
    }

    private function hits(): int
    {
        $log = self::$dir . '/hits.log';

        return is_file($log) ? count(file($log, FILE_IGNORE_NEW_LINES)) : 0;
    }

    /** @param string[] $urls */
    private function planet(array $urls): Planet
    {
        $planet = new Planet(new PlanetConfig([
            'name'   => 'Test',
            'url'    => 'http://localhost/',
            'locale' => 'en',
        ]));
        foreach ($urls as $i => $url) {
            $planet->addPerson(new PlanetFeed("feed$i", $url, '', false));
        }

        return $planet;
    }

    public function test_timeout_is_a_positive_bounded_number_of_seconds(): void
    {
        $feed = new PlanetFeed('name', 'http://localhost/feed.xml', '', false);

        $this->assertSame(PlanetFeed::TIMEOUT, $feed->timeout);
        $this->assertGreaterThan(0, $feed->timeout);
        $this->assertLessThanOrEqual(10, $feed->timeout);
    }

    public function test_timeout_cannot_be_disabled(): void
    {
        $feed = new PlanetFeed('name', 'http://localhost/feed.xml', '', false);

        foreach ([-1, 0] as $value) {
            $feed->set_timeout($value);
            $this->assertSame(PlanetFeed::TIMEOUT, $feed->timeout);
        }

        $feed->set_timeout(2);
        $this->assertSame(2, $feed->timeout);
    }

    public function test_unresponsive_feeds_are_fetched_in_parallel(): void
    {
        // One after the other, this would take 4 * TIMEOUT seconds (and with
        // a single unresponsive feed, it checks that the wait is bounded)
        $planet = $this->planet([
            $this->hang('a'), $this->hang('b'), $this->hang('c'), $this->hang('d'),
            $this->healthy(),
        ]);

        $start = microtime(true);
        $planet->loadFeeds();
        $elapsed = microtime(true) - $start;

        $this->assertLessThan(PlanetFeed::TIMEOUT + 3, $elapsed);
        // The healthy feed is not lost because of the others
        $this->assertCount(1, $planet->getItems());
    }

    public function test_feed_in_cache_is_not_fetched_again(): void
    {
        $url = $this->healthy();
        $before = $this->hits();

        $first = $this->planet([$url, $this->healthy()]);
        $first->loadFeeds();
        $this->assertCount(2, $first->getItems());
        $this->assertSame($before + 2, $this->hits());

        // A new request for the same page: everything is read from the cache
        $second = $this->planet([$url]);
        $second->loadFeeds();
        $this->assertCount(1, $second->getItems());
        $this->assertSame($before + 2, $this->hits());
    }

    public function test_fetch_all_returns_each_result_under_its_key(): void
    {
        $request = fn (string $url) => [
            'url'          => $url,
            'headers'      => ['Accept' => '*/*'],
            'useragent'    => 'Lactu tests',
            'timeout'      => 1,
            'curl_options' => [],
        ];
        $ok = $this->healthy();

        $start = microtime(true);
        $results = FeedFetcher::fetchAll([
            'hang1' => $request($this->hang('1')),
            'ok'    => $request($ok),
            'hang2' => $request($this->hang('2')),
        ]);
        $elapsed = microtime(true) - $start;

        $this->assertLessThan(4, $elapsed);
        $this->assertEqualsCanonicalizing(['hang1', 'ok', 'hang2'], array_keys($results));

        $this->assertNull($results['ok']['error']);
        $this->assertSame(200, $results['ok']['status']);
        $this->assertStringContainsString('<title>Hello</title>', $results['ok']['body']);
        $this->assertSame($ok, $results['ok']['url']);
        $this->assertArrayHasKey('content-type', $results['ok']['headers']);

        foreach (['hang1', 'hang2'] as $key) {
            $this->assertSame(0, $results[$key]['status']);
            $this->assertSame('', $results[$key]['body']);
            $this->assertStringContainsString('cURL error 28', (string) $results[$key]['error']);
        }
    }
}
