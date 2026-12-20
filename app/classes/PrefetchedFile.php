<?php

declare(strict_types=1);

/**
 * A SimplePie "file" (HTTP response) that can be served from a prefetched result.
 *
 * It lets Planet::initFeeds() fetch all the feeds in parallel while SimplePie
 * keeps doing everything else (cache, conditional requests, parsing):
 *
 * 1. In recording mode, creating a file doesn't fetch anything, the request is
 *    remembered and reported as failed. Feeds still in cache don't make any.
 * 2. The recorded requests are performed together by FeedFetcher.
 * 3. SimplePie is run again and each request is answered with its result.
 *
 * Outside of these steps it behaves like the regular SimplePie file.
 */
class PrefetchedFile extends \SimplePie\File
{
    private static bool $recording = false;
    private static int $recorded = 0;

    /** @var array<string, array{url: string, headers: array<string, string>, useragent: ?string, timeout: int, curl_options: array<int, mixed>}> */
    private static array $requests = [];

    /** @var array<string, array{url: string, permanent_url: string, status: int, headers: array<string, string>, body: string, error: ?string}> */
    private static array $responses = [];

    /**
     * @param ?array<string, string> $headers
     * @param array<int, mixed> $curl_options
     */
    public function __construct(
        string $url,
        int $timeout = 10,
        int $redirects = 5,
        ?array $headers = null,
        ?string $useragent = null,
        bool $force_fsockopen = false,
        array $curl_options = []
    ) {
        $key = self::key($url, (array) $headers);
        $remote = preg_match('/^https?:\/\//i', $url) === 1;

        if ($remote && self::$recording) {
            self::$recorded++;
            self::$requests[$key] ??= [
                'url'          => $url,
                'headers'      => (array) $headers,
                'useragent'    => $useragent,
                'timeout'      => $timeout,
                'curl_options' => $curl_options,
            ];
            $this->fail($url, 'Fetch postponed');

            return;
        }

        if ($remote && isset(self::$responses[$key])) {
            $response = self::$responses[$key];
            $this->url = $response['url'];
            $this->permanent_url = $response['permanent_url'];
            $this->useragent = $useragent;
            $this->method = \SimplePie\SimplePie::FILE_SOURCE_REMOTE | \SimplePie\SimplePie::FILE_SOURCE_CURL;
            $this->status_code = $response['status'];
            $this->headers = $response['headers'];
            $this->error = $response['error'];
            $this->success = $response['error'] === null;
            // Like SimplePie, remove the whitespace that can precede the XML declaration
            $this->body = (string) preg_replace('/^[ \n\r\t\v]+</', '<', $response['body']);

            return;
        }

        parent::__construct($url, $timeout, $redirects, $headers, $useragent, $force_fsockopen, $curl_options);
    }

    private function fail(string $url, string $error): void
    {
        $this->url = $url;
        $this->permanent_url = $url;
        $this->method = \SimplePie\SimplePie::FILE_SOURCE_REMOTE | \SimplePie\SimplePie::FILE_SOURCE_CURL;
        $this->status_code = 0;
        $this->body = '';
        $this->error = $error;
        $this->success = false;
    }

    /**
     * Identifies a request: a feed with a cache sends validators (ETag...), another one doesn't.
     *
     * @param array<string, string> $headers
     */
    public static function key(string $url, array $headers): string
    {
        ksort($headers);

        return $url . "\n" . json_encode($headers);
    }

    public static function startRecording(): void
    {
        self::reset();
        self::$recording = true;
    }

    /** Number of requests that were postponed so far (duplicates included). */
    public static function recordedCount(): int
    {
        return self::$recorded;
    }

    /**
     * Stop recording and return what has to be fetched.
     *
     * @return array<string, array{url: string, headers: array<string, string>, useragent: ?string, timeout: int, curl_options: array<int, mixed>}>
     */
    public static function stopRecording(): array
    {
        self::$recording = false;

        return self::$requests;
    }

    /**
     * @param array<string, array{url: string, permanent_url: string, status: int, headers: array<string, string>, body: string, error: ?string}> $responses
     */
    public static function setResponses(array $responses): void
    {
        self::$responses = $responses;
    }

    public static function reset(): void
    {
        self::$recording = false;
        self::$recorded = 0;
        self::$requests = [];
        self::$responses = [];
    }
}
