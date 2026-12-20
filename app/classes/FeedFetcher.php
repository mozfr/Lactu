<?php

declare(strict_types=1);

/**
 * Fetch several remote feeds at the same time.
 *
 * SimplePie fetches one feed after the other: with N unresponsive feeds,
 * Lactu would wait N * PlanetFeed::TIMEOUT seconds. Here all the requests run
 * in parallel, so the total time is bounded by the slowest one, which itself
 * never exceeds the timeout of a request (redirections included).
 *
 * @see PrefetchedFile how the results are handed back to SimplePie
 */
class FeedFetcher
{
    /**
     * Maximum number of simultaneous transfers. The others wait for a free
     * slot, their timeout only starts when they do.
     */
    public const CONCURRENCY = 20;

    public const MAX_REDIRECTS = 5;

    /**
     * @param array<string, array{url: string, headers: array<string, string>, useragent: ?string, timeout: int, curl_options: array<int, mixed>}> $requests
     * @return array<string, array{url: string, permanent_url: string, status: int, headers: array<string, string>, body: string, error: ?string}>
     *         Same keys as $requests
     */
    public static function fetchAll(array $requests): array
    {
        $results = [];
        $pending = array_keys($requests);
        $transfers = []; // spl_object_id(handle) => [key, handle]
        $state = [];     // spl_object_id(handle) => ['headers' => [], 'codes' => []]
        $multi = curl_multi_init();

        do {
            while ($pending !== [] && count($transfers) < self::CONCURRENCY) {
                $key = array_shift($pending);
                $handle = self::createHandle($requests[$key], $state);
                curl_multi_add_handle($multi, $handle);
                $transfers[spl_object_id($handle)] = [$key, $handle];
            }

            curl_multi_exec($multi, $running);

            while (($done = curl_multi_info_read($multi)) !== false) {
                $id = spl_object_id($done['handle']);
                [$key, $handle] = $transfers[$id];
                $results[$key] = self::collect($requests[$key], $handle, $state[$id]);
                curl_multi_remove_handle($multi, $handle); // the handle is freed with its last reference
                unset($transfers[$id], $state[$id]);
            }

            if ($running > 0 && curl_multi_select($multi, 1.0) === -1) {
                usleep(1000);
            }
        } while ($running > 0 || $pending !== [] || $transfers !== []);

        curl_multi_close($multi);

        return $results;
    }

    /**
     * @param array{url: string, headers: array<string, string>, useragent: ?string, timeout: int, curl_options: array<int, mixed>} $request
     * @param array<int, array{headers: array<string, string>, codes: list<int>}> $state
     */
    private static function createHandle(array $request, array &$state): \CurlHandle
    {
        // A timeout <= 0 would mean "wait forever"
        $timeout = $request['timeout'] > 0 ? $request['timeout'] : PlanetFeed::TIMEOUT;

        $handle = curl_init();
        $id = spl_object_id($handle);
        $state[$id] = ['headers' => [], 'codes' => []];

        $headers = [];
        foreach ($request['headers'] as $name => $value) {
            $headers[] = "$name: $value";
        }
        $extra = $request['curl_options'][CURLOPT_HTTPHEADER] ?? [];
        unset($request['curl_options'][CURLOPT_HTTPHEADER]);

        curl_setopt_array($handle, [
            CURLOPT_URL            => $request['url'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => self::MAX_REDIRECTS,
            // Both limits are for the whole transfer, redirections included
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_ENCODING       => '',
            CURLOPT_USERAGENT      => $request['useragent'] ?? '',
            CURLOPT_REFERER        => \SimplePie\Misc::url_remove_credentials($request['url']),
            CURLOPT_HTTPHEADER     => array_merge($headers, is_array($extra) ? $extra : []),
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$state, $id): int {
                $length = strlen($line);
                $line = trim($line);
                if (stripos($line, 'HTTP/') === 0) {
                    // A new response (redirections have several): keep the last one only
                    $state[$id]['headers'] = [];
                    $state[$id]['codes'][] = (int) (explode(' ', $line)[1] ?? 0);
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $name = strtolower(trim($name));
                    $value = trim($value);
                    $state[$id]['headers'][$name] = isset($state[$id]['headers'][$name])
                        ? $state[$id]['headers'][$name] . ', ' . $value
                        : $value;
                }

                return $length;
            },
        ]);

        // Only talk HTTP(S), even after a redirection
        if (defined('CURLOPT_PROTOCOLS_STR')) {
            curl_setopt($handle, CURLOPT_PROTOCOLS_STR, 'http,https');
        }

        // Options coming from SimplePie (e.g. ignore certificates if asked in the config)
        foreach ($request['curl_options'] as $option => $value) {
            curl_setopt($handle, $option, $value);
        }

        return $handle;
    }

    /**
     * @param array{url: string, headers: array<string, string>, useragent: ?string, timeout: int, curl_options: array<int, mixed>} $request
     * @param array{headers: array<string, string>, codes: list<int>} $state
     * @return array{url: string, permanent_url: string, status: int, headers: array<string, string>, body: string, error: ?string}
     */
    private static function collect(array $request, \CurlHandle $handle, array $state): array
    {
        $effective = (string) curl_getinfo($handle, CURLINFO_EFFECTIVE_URL);
        $errno = curl_errno($handle);

        // The permanent URL is the target of a chain of permanent redirections only
        $redirects = array_slice($state['codes'], 0, -1);
        $permanent = array_filter($redirects, fn (int $code): bool => in_array($code, [301, 308], true));

        return [
            'url'           => $effective !== '' ? $effective : $request['url'],
            'permanent_url' => count($permanent) === count($redirects) ? $effective : $request['url'],
            'status'        => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            'headers'       => $state['headers'],
            'body'          => $errno === 0 ? (string) curl_multi_getcontent($handle) : '',
            'error'         => $errno === 0 ? null : 'cURL error ' . $errno . ': ' . curl_error($handle),
        ];
    }
}
