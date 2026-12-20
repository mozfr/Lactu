<?php

declare(strict_types=1);

/**
 * Slow down password guessing on the admin login.
 *
 * Failed attempts are remembered per client address in a small JSON file.
 * After MAX_FAILURES failures within WINDOW seconds the address is locked out
 * until the oldest of those failures leaves the window.
 */
class LoginThrottle
{
    public const MAX_FAILURES = 5;

    /** Seconds during which a failure counts. */
    public const WINDOW = 900;

    public function __construct(private readonly string $file)
    {
    }

    /**
     * Seconds the client must still wait, 0 if it may try.
     */
    public function retryAfter(string $client, ?int $now = null): int
    {
        $now ??= time();
        $failures = $this->read($now)[$this->key($client)] ?? [];
        if (count($failures) < self::MAX_FAILURES) {
            return 0;
        }

        return max(1, min($failures) + self::WINDOW - $now);
    }

    public function recordFailure(string $client, ?int $now = null): void
    {
        $now ??= time();
        $this->update(function (array $data) use ($client, $now): array {
            $data[$this->key($client)][] = $now;
            return $data;
        }, $now);
    }

    public function reset(string $client): void
    {
        $this->update(function (array $data) use ($client): array {
            unset($data[$this->key($client)]);
            return $data;
        }, time());
    }

    private function key(string $client): string
    {
        return hash('sha256', $client);
    }

    /**
     * @return array<string, list<int>> Failures still inside the window
     */
    private function read(int $now): array
    {
        $json = is_file($this->file) ? file_get_contents($this->file) : false;
        $data = is_string($json) ? json_decode($json, true) : null;

        return $this->prune(is_array($data) ? $data : [], $now);
    }

    /**
     * @param array<mixed> $data
     * @return array<string, list<int>>
     */
    private function prune(array $data, int $now): array
    {
        $kept = [];
        foreach ($data as $key => $times) {
            if (!is_string($key) || !is_array($times)) {
                continue;
            }
            $times = array_values(array_filter(
                $times,
                static fn($t): bool => is_int($t) && $t > $now - self::WINDOW
            ));
            if ($times !== []) {
                $kept[$key] = $times;
            }
        }

        return $kept;
    }

    /**
     * Read-modify-write under an exclusive lock.
     *
     * @param callable(array<string, list<int>>): array<string, list<int>> $change
     */
    private function update(callable $change, int $now): void
    {
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $handle = @fopen($this->file, 'c+');
        if ($handle === false) {
            return;
        }
        if (flock($handle, LOCK_EX)) {
            $json = stream_get_contents($handle);
            $data = is_string($json) ? json_decode($json, true) : null;
            $data = $change($this->prune(is_array($data) ? $data : [], $now));
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($data, JSON_THROW_ON_ERROR));
            fflush($handle);
            flock($handle, LOCK_UN);
        }
        fclose($handle);
    }
}
