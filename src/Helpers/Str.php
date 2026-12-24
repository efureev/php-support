<?php

declare(strict_types=1);

namespace Php\Support\Helpers;

use Php\Support\Exceptions\InvalidParamException;
use Random\Randomizer;

use function array_any;
use function mb_lcfirst;
use function mb_str_pad;
use function mb_str_split;
use function mb_strlen;
use function mb_strpos;
use function mb_strtolower;
use function mb_strtoupper;
use function mb_substr;
use function mb_ucfirst;
use function preg_replace;
use function preg_split;
use function str_ends_with;
use function str_starts_with;
use function trim;

class Str
{
    /**
     * How many distinct source strings each conversion cache keeps.
     *
     * The caches are static, so without a bound they grow for the lifetime of the process -
     * a leak in workers and long-running CLI processes that convert user input.
     */
    public const int CACHE_LIMIT = 1000;

    private const string ALPHANUMERIC = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    /**
     * Crockford base32: no I, L, O or U, which are easy to misread.
     */
    private const string CROCKFORD_BASE32 = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /**
     * The timestamp of a ULID is 48 bits wide.
     */
    private const int ULID_MAX_TIMESTAMP = (1 << 48) - 1;

    /**
     * The cache of delimited converted-cased words.
     *
     * @var array<string, mixed>
     */
    protected static array $delimitedCache = [];

    /**
     * The cache of camel-cased words.
     *
     * @var array<string, mixed>
     */
    protected static array $camelCache = [];

    /**
     * Drops both conversion caches.
     *
     * Useful in long-running processes and between test cases.
     */
    public static function clearCache(): void
    {
        static::$delimitedCache = [];
        static::$camelCache     = [];
    }

    /**
     * Evicts the oldest half of a cache once it outgrows {@see self::CACHE_LIMIT}.
     *
     * @param array<string, mixed> $cache
     * @param-out array<string, mixed> $cache
     */
    private static function evictCache(array &$cache): void
    {
        if (count($cache) < self::CACHE_LIMIT) {
            return;
        }

        $cache = array_slice($cache, (int)(self::CACHE_LIMIT / 2), null, true);
    }

    /**
     * Converts a string to snake_case
     */
    public static function toSnake(string $str): string
    {
        return self::toDelimited($str, '_');
    }

    /**
     * Converts a string to delimited.snake.case (in this case `del = '.'`)
     */
    public static function toDelimited(string $str, string $delimiter): string
    {
        return self::toScreamingDelimited($str, $delimiter, false);
    }

    /**
     * Converts a string to SCREAMING.DELIMITED.SNAKE.CASE (in this case `del = '.'; screaming = true`) or
     * delimited.snake.case (in this case `del = '.'; screaming = false`)
     */
    public static function toScreamingDelimited(string $str, string $delimiter, bool $screaming): string
    {
        $str = self::removeMultiSpace($str);
        $str = self::addWordBoundariesToNumbers($str);
        $str = trim($str);

        if (isset(static::$delimitedCache[$str][$delimiter][$screaming])) {
            return static::$delimitedCache[$str][$delimiter][$screaming];
        }

        $res     = '';
        $letters = mb_str_split($str, 1, 'UTF-8');

        foreach ($letters as $i => $letter) {
            // treat acronyms as words, eg for JSONData -> JSON is a whole word
            $next    = $letters[$i + 1] ?? '';
            $isUpper = self::isUpper($letter);
            $flips   = $isUpper
                ? self::isLower($next)
                : self::isUpper($next) && self::isLower($letter);

            if ($flips && $i > 0 && !str_ends_with($res, $delimiter)) {
                // add the delimiter where the letter case flips
                $res .= $isUpper ? $delimiter . $letter : $letter . $delimiter;
            } else {
                // replace spaces/underscores with delimiters
                $res .= $letter === ' ' || $letter === '_' || $letter === '-' ? $delimiter : $letter;
            }
        }

        $res = $screaming ? mb_strtoupper($res, 'UTF-8') : mb_strtolower($res, 'UTF-8');

        self::evictCache(static::$delimitedCache);

        return static::$delimitedCache[$str][$delimiter][$screaming] = $res;
    }

    /**
     * Whether the character is an upper-case letter, in any script.
     *
     * The conversions used to compare against the ASCII ranges 'A'..'Z', which silently treated
     * every non-Latin letter as neither upper nor lower case.
     */
    private static function isUpper(string $char): bool
    {
        return $char !== ''
            && mb_strtoupper($char, 'UTF-8') === $char
            && mb_strtolower($char, 'UTF-8') !== $char;
    }

    /**
     * Whether the character is a lower-case letter, in any script.
     */
    private static function isLower(string $char): bool
    {
        return $char !== ''
            && mb_strtolower($char, 'UTF-8') === $char
            && mb_strtoupper($char, 'UTF-8') !== $char;
    }

    /**
     * Remove all multi-spaced characters
     *
     * @param string $str
     *
     * @return string
     */
    public static function removeMultiSpace(string $str): string
    {
        $res = preg_replace('/\s+/', ' ', $str);
        return is_string($res) ? $res : $str;
    }

    private static function addWordBoundariesToNumbers(string $str): string
    {
        $res = preg_replace(
            [
                '/(?<=[\p{L}\p{M}])(\d+)(?=\p{L})/u',
                '/(?<=[\p{L}\p{M}])(\d+)/u',
            ],
            [
                ' $1 ',
                ' $1',
            ],
            $str
        );
        return is_string($res) ? $res : $str;
    }

    /**
     * Converts a string to SCREAMING_SNAKE_CASE
     */
    public static function toScreamingSnake(string $str): string
    {
        return self::toScreamingDelimited($str, '_', true);
    }

    /**
     * Converts a string to kebab-case
     */
    public static function toKebab(string $str): string
    {
        return self::toDelimited($str, '-');
    }

    /**
     * Converts a string to CamelCase
     */
    public static function toCamel(string $str): string
    {
        return self::toCamelInitCase($str, true);
    }

    /**
     * Converts a string to CamelCase
     */
    public static function toCamelInitCase(string $str, bool $initCase): string
    {
        $str = self::removeMultiSpace($str);
        $str = self::addWordBoundariesToNumbers($str);
        $str = trim($str);

        if (isset(static::$camelCache[$str][$initCase])) {
            return static::$camelCache[$str][$initCase];
        }

        $res      = '';
        $cap_next = $initCase;

        foreach (mb_str_split($str, 1, 'UTF-8') as $letter) {
            if ($letter === '_' || $letter === ' ' || $letter === '-') {
                // nothing to capitalise after yet: the first word follows $initCase
                $cap_next = $res !== '' || $initCase;
                continue;
            }

            // most scripts have no case at all, so "neither upper nor lower" is no reason to drop a letter
            if (preg_match('/^[\p{L}\p{M}\p{N}]$/u', $letter) === 1) {
                $res .= $cap_next ? mb_strtoupper($letter, 'UTF-8') : $letter;
            }

            $cap_next = false;
        }

        self::evictCache(static::$camelCache);

        return static::$camelCache[$str][$initCase] = $res;
    }

    /**
     * Converts a string to lowerCamelCase
     */
    public static function toLowerCamel(string $str): string
    {
        // whatever comes before the first word would keep lcFirst() from reaching it
        $str = preg_replace('/^[^\p{L}\p{N}]+/u', '', $str) ?? $str;

        return self::toCamelInitCase(self::lcFirst($str), false);
    }

    /**
     * Replace substr by start and finish indents
     */
    public static function replaceStrTo(string $str, int $from_start, int $from_end, string $toStr = '*'): string
    {
        $from_start = max(0, $from_start);
        $from_end   = max(0, $from_end);
        $len        = mb_strlen($str);

        if ($from_start + $from_end >= $len) {
            return $str;
        }

        $start_str = mb_substr($str, 0, $from_start);
        $end_str   = $from_end ? mb_substr($str, -$from_end) : '';

        $replace_str = str_repeat($toStr, $len - $from_end - $from_start);

        return $start_str . $replace_str . $end_str;
    }

    /**
     * Replace templates into string
     * Key = search value
     * Value = replace value
     *
     * The text is gone through once, the longest key first: an inserted value is not searched again.
     *
     * @param string $str
     * @param array<string,string> $replace
     *
     * @return string
     */
    public static function replaceByTemplate(string $str, array $replace): string
    {
        unset($replace['']);

        return strtr($str, $replace);
    }

    public static function isRegExp(string $regex): bool
    {
        return !empty($regex) && @preg_match($regex, '') !== false;
    }

    /**
     * Truncate a string to a specified length, trimming at the last whole word when possible.
     *
     * Note: if the truncated part contains no space (a single long word), the word is cut
     * at the exact $length boundary.
     */
    public static function truncate(string $str, int $length, string $append = '...'): string
    {
        if ($length < 1) {
            throw new InvalidParamException("Length must be a positive integer, $length given", 'length');
        }

        if (mb_strlen($str) <= $length) {
            return $str;
        }

        $ret        = mb_substr($str, 0, $length);
        $last_space = mb_strrpos($ret, ' ');
        $whole      = mb_substr($str, $length, 1) === ' ' && !str_ends_with($ret, ' ');

        // the last word is whole when a space follows it
        if ($last_space !== false && !$whole) {
            $ret = mb_substr($ret, 0, $last_space);
        }

        return $ret . $append;
    }


    /**
     * Generate a string safe for use in URLs from any given string.
     *
     * @param string $str
     * @param string $separator
     * @param bool $firstLetterOnly
     *
     * @return string
     */
    public static function slugify(string $str, string $separator = '-', bool $firstLetterOnly = false): string
    {
        return self::slugifyWithFormat($str, $separator, '([^a-z\d]+)', $firstLetterOnly);
    }

    public static function slugifyWithFormat(
        string $str,
        string $separator = '-',
        string $format = '([^a-z\d]+)',
        bool $firstLetterOnly = false
    ): string {
        $pattern = "/$format/";

        if (!self::isRegExp($pattern)) {
            throw new InvalidParamException("Invalid slug format: $format", 'format');
        }

        $words = preg_split($pattern, mb_strtolower(self::removeAccents($str)), -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false) {
            throw new InvalidParamException("Slug format failed to apply: $format", 'format');
        }

        $slug = implode($separator, $words);

        // A custom format may let the separator through: collapse its runs and trim it off both ends.
        // One made of letters or digits cannot be told from the text, so it is left alone.
        if ($separator !== '' && !ctype_alnum($separator)) {
            $quoted = preg_quote($separator, '/');
            $first  = mb_substr($separator, 0, 1);
            $length = mb_strlen($separator);

            // `--` may meet a `-` of the text: any longer run of the character is one separator then,
            // and at the ends even a shorter one
            $isRun = $length > 1 && $separator === str_repeat($first, $length);
            $run   = $isRun ? '(?:' . preg_quote($first, '/') . '){' . $length . ',}' : "(?:$quoted)+";
            $edge  = $isRun ? '(?:' . preg_quote($first, '/') . ')+' : $quoted;

            $slug = (string)preg_replace(
                [
                    "/$run/",
                    "/^$edge|$edge$/D",
                ],
                [
                    addcslashes($separator, '\\$'),
                    '',
                ],
                $slug
            );
        }

        if ($firstLetterOnly && $slug !== '' && ctype_digit($slug[0])) {
            $digits = [
                'zero',
                'one',
                'two',
                'three',
                'four',
                'five',
                'six',
                'seven',
                'eight',
                'nine',
            ];

            return $digits[(int)$slug[0]] . substr($slug, 1);
        }

        return $slug;
    }


    /**
     * Converts all accent characters to ASCII characters.
     */
    public static function removeAccents(string $str, string $language = ''): string
    {
        if (!preg_match('/[\x80-\xff]/', $str)) {
            return $str;
        }

        return URLify::downcode($str, $language);
    }

    public static function trimPrefix(string $str, string $prefix): string
    {
        return str_starts_with($str, $prefix) ? substr($str, strlen($prefix)) : $str;
    }

    public static function trimSuffix(string $str, string $suffix): string
    {
        return str_ends_with($str, $suffix) ? substr($str, 0, strlen($str) - strlen($suffix)) : $str;
    }

    /**
     * Generate a cryptographically secure random alpha-numeric string.
     *
     * @param int $length
     *
     * @throws InvalidParamException
     */
    public static function random(int $length = 16): string
    {
        if ($length < 1) {
            throw new InvalidParamException("Length must be a positive integer, $length given", 'length');
        }

        return new Randomizer()->getBytesFromString(self::ALPHANUMERIC, $length);
    }

    /**
     * Mask a portion of a string with a repeated character.
     *
     * @param string $str
     * @param string $character Replacement character; an empty one leaves the string untouched.
     * @param int $index Where to start masking; negative counts from the end.
     * @param ?int $length How many characters to mask; null means "to the end".
     */
    public static function mask(string $str, string $character = '*', int $index = 0, ?int $length = null): string
    {
        if ($character === '' || $str === '') {
            return $str;
        }

        $strLength = mb_strlen($str);
        $start     = $index < 0 ? max($strLength + $index, 0) : min($index, $strLength);
        $segment   = mb_substr($str, $start, $length);

        if ($segment === '') {
            return $str;
        }

        $head = mb_substr($str, 0, $start);
        $body = str_repeat(mb_substr($character, 0, 1), mb_strlen($segment));
        $tail = mb_substr($str, $start + mb_strlen($segment));

        return $head . $body . $tail;
    }

    /**
     * Truncate a string to a given number of characters, without word awareness.
     *
     * Unlike {@see self::truncate()} this never trims at a word boundary.
     *
     * @throws InvalidParamException
     */
    public static function limit(string $str, int $length = 100, string $append = '...'): string
    {
        if ($length < 1) {
            throw new InvalidParamException("Length must be a positive integer, $length given", 'length');
        }

        if (mb_strlen($str) <= $length) {
            return $str;
        }

        return mb_substr($str, 0, $length) . $append;
    }

    /**
     * Determine whether the string contains any of the given substrings.
     *
     * @param string|string[] $needles
     */
    public static function contains(string $haystack, string|array $needles, bool $ignoreCase = false): bool
    {
        if ($ignoreCase) {
            $haystack = self::foldCase($haystack);
        }

        return array_any(
            (array)$needles,
            static fn(string $needle): bool => $needle !== ''
                && str_contains($haystack, $ignoreCase ? self::foldCase($needle) : $needle)
        );
    }

    /**
     * Lower case is not enough to compare: a final `Σ` becomes `ς` and any other one `σ`.
     */
    private static function foldCase(string $str): string
    {
        return mb_convert_case(mb_strtolower($str, 'UTF-8'), MB_CASE_FOLD_SIMPLE, 'UTF-8');
    }

    /**
     * Determine whether the string starts with any of the given substrings.
     *
     * @param string|string[] $needles
     */
    public static function startsWith(string $haystack, string|array $needles): bool
    {
        return array_any(
            (array)$needles,
            static fn(string $needle): bool => $needle !== '' && str_starts_with($haystack, $needle)
        );
    }

    /**
     * Determine whether the string ends with any of the given substrings.
     *
     * @param string|string[] $needles
     */
    public static function endsWith(string $haystack, string|array $needles): bool
    {
        return array_any(
            (array)$needles,
            static fn(string $needle): bool => $needle !== '' && str_ends_with($haystack, $needle)
        );
    }

    /**
     * Collapse repeated whitespace and trim the result.
     *
     * {@see self::removeMultiSpace()} only collapses; this also trims the ends.
     */
    public static function squish(string $str): string
    {
        return trim(self::removeMultiSpace($str));
    }

    /**
     * Return everything after the first occurrence of $search.
     *
     * Returns the whole string when $search is empty or not found.
     */
    public static function after(string $str, string $search): string
    {
        if ($search === '') {
            return $str;
        }

        $position = mb_strpos($str, $search);

        return $position === false ? $str : mb_substr($str, $position + mb_strlen($search));
    }

    /**
     * Return everything before the first occurrence of $search.
     *
     * Returns the whole string when $search is empty or not found.
     */
    public static function before(string $str, string $search): string
    {
        if ($search === '') {
            return $str;
        }

        $position = mb_strpos($str, $search);

        return $position === false ? $str : mb_substr($str, 0, $position);
    }

    /**
     * Return the substring between the first $from and the following $to.
     *
     * Returns an empty string when either delimiter is missing.
     */
    public static function between(string $str, string $from, string $to): string
    {
        if ($from === '' || $to === '') {
            return '';
        }

        $start = mb_strpos($str, $from);

        if ($start === false) {
            return '';
        }

        $start += mb_strlen($from);
        $end    = mb_strpos($str, $to, $start);

        return $end === false ? '' : mb_substr($str, $start, $end - $start);
    }

    /**
     * Multibyte-aware ucfirst().
     */
    public static function ucFirst(string $str): string
    {
        return mb_ucfirst($str, 'UTF-8');
    }

    /**
     * Multibyte-aware lcfirst().
     */
    public static function lcFirst(string $str): string
    {
        return mb_lcfirst($str, 'UTF-8');
    }

    /**
     * Pad the string on both sides until it reaches $length characters.
     *
     * Multibyte-aware, unlike str_pad(), which counts bytes.
     *
     * @throws InvalidParamException when the padding is empty
     */
    public static function padBoth(string $str, int $length, string $pad = ' '): string
    {
        return self::pad($str, $length, $pad, STR_PAD_BOTH);
    }

    /**
     * Pad the string on the left until it reaches $length characters.
     *
     * @throws InvalidParamException when the padding is empty
     */
    public static function padLeft(string $str, int $length, string $pad = ' '): string
    {
        return self::pad($str, $length, $pad, STR_PAD_LEFT);
    }

    /**
     * Pad the string on the right until it reaches $length characters.
     *
     * @throws InvalidParamException when the padding is empty
     */
    public static function padRight(string $str, int $length, string $pad = ' '): string
    {
        return self::pad($str, $length, $pad, STR_PAD_RIGHT);
    }

    /**
     * @throws InvalidParamException when the padding is empty
     */
    private static function pad(string $str, int $length, string $pad, int $type): string
    {
        if ($pad === '') {
            throw new InvalidParamException('Padding must not be empty', 'pad');
        }

        return mb_str_pad($str, $length, $pad, $type, 'UTF-8');
    }

    /**
     * Wrap the string in $before and $after; a single argument wraps on both sides.
     */
    public static function wrap(string $str, string $before, ?string $after = null): string
    {
        return $before . $str . ($after ?? $before);
    }

    /**
     * Upper-case the first letter of every word and lower-case the rest, multibyte-aware.
     */
    public static function title(string $str): string
    {
        return mb_convert_case($str, MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Generate an RFC 4122 version 4 UUID.
     */
    public static function uuid(): string
    {
        $bytes = random_bytes(16);

        // version 4, variant 10xx
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Generate a ULID: 26 characters of Crockford base32, sortable by creation time.
     *
     * @param ?int $timestampMs Milliseconds since the epoch; defaults to now
     *
     * @throws InvalidParamException when the timestamp is negative or does not fit into 48 bits
     */
    public static function ulid(?int $timestampMs = null): string
    {
        $timestamp = $timestampMs ?? (int)(microtime(true) * 1000);

        if ($timestamp < 0 || $timestamp > self::ULID_MAX_TIMESTAMP) {
            throw new InvalidParamException("Timestamp is out of range: $timestamp", 'timestampMs');
        }

        $time = '';
        for ($i = 0; $i < 10; $i++) {
            $time      = self::CROCKFORD_BASE32[$timestamp % 32] . $time;
            $timestamp = intdiv($timestamp, 32);
        }

        return $time . new Randomizer()->getBytesFromString(self::CROCKFORD_BASE32, 16);
    }
}
