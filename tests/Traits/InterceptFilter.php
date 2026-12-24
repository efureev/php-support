<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

/**
 * Keeps what is written to a stream, and does not let it through: a test must not print anything
 */
class InterceptFilter extends \php_user_filter
{
    public static $cache = '';

    /**
     * @param resource $in
     * @param resource $out
     * @param int $consumed
     * @param bool $closing
     *
     * @return int
     */
    public function filter($in, $out, &$consumed, $closing): int
    {
        while ($bucket = stream_bucket_make_writeable($in)) {
            self::$cache = $bucket->data;

            $consumed += $bucket->datalen;
        }

        return PSFS_FEED_ME;
    }
}
