<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\Performance;

/**
 * One line of JSON per API request, one file per day, in var/logs/performance/.
 * Files older than RETENTION_DAYS are deleted when the first line of a day is
 * written. A plain file on purpose: no table to install, and it keeps working
 * when the database is the thing that is slow.
 *
 * A line: {t: unix time, m: method, r: route name, p: path with ids as :id,
 * s: HTTP status, ms: total ms, db: ms spent in SQL, q: number of queries,
 * mem: peak MB, slow: [{ms, sql}] (only for requests over the slow limit)}.
 */
class PerformanceLog
{
    public const RETENTION_DAYS = 7;

    /** A day's file stops growing at this size (bytes); a longer line is dropped. */
    public const MAX_FILE_BYTES = 20971520;
    public const MAX_LINE_BYTES = 16384;

    /**
     * @param string $prefix file name prefix: 'api' (requests) or 'segments' (segment rebuilds); each prefix reads and purges only its own files
     */
    public function __construct(private string $dir, private string $prefix = 'api')
    {
    }

    /**
     * @param array<string, mixed> $entry
     */
    public function write(array $entry): void
    {
        $file = $this->fileFor((int) ($entry['t'] ?? time()));

        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }

        $firstOfDay = !is_file($file);
        $line       = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";

        if (strlen($line) > self::MAX_LINE_BYTES || (!$firstOfDay && self::size($file) >= self::MAX_FILE_BYTES)) {
            return;
        }

        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);

        if ($firstOfDay) {
            $this->purge();
        }
    }

    private static function size(string $file): int
    {
        // the stat cache is stale in a long CLI run: without this the size cap never applies
        clearstatcache(true, $file);

        return (int) @filesize($file);
    }

    /**
     * Every entry from $since (unix time) on, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function read(int $since): array
    {
        $entries = [];

        for ($day = strtotime('midnight', $since); $day <= time(); $day += 86400) {
            $file = $this->fileFor($day);

            if (!is_file($file)) {
                continue;
            }

            $handle = @fopen($file, 'r');

            if (false === $handle) {
                continue;
            }

            // One line at a time, and never more than the cap of a file (older files may be bigger than the cap now).
            $read = 0;
            while ($read < self::MAX_FILE_BYTES * 2 && false !== ($line = fgets($handle, self::MAX_LINE_BYTES + 2))) {
                $read += strlen($line);
                $entry = json_decode($line, true);

                if (is_array($entry) && ($entry['t'] ?? 0) >= $since) {
                    $entries[] = $entry;
                }
            }

            fclose($handle);
        }

        return $entries;
    }

    private function fileFor(int $time): string
    {
        return $this->dir.'/'.$this->prefix.'-'.date('Y-m-d', $time).'.log';
    }

    private function purge(): void
    {
        $limit = strtotime('-'.self::RETENTION_DAYS.' days midnight');

        foreach (glob($this->dir.'/'.$this->prefix.'-*.log') ?: [] as $file) {
            if (filemtime($file) < $limit) {
                @unlink($file);
            }
        }
    }
}
