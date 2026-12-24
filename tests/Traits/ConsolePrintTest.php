<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use Php\Support\Traits\ConsolePrint;
use PHPUnit\Framework\TestCase;

/**
 * Class ConsolePrintTest
 */
final class ConsolePrintTest extends TestCase
{
    public function testStdOut(): void
    {
        stream_filter_register('intercept', InterceptFilter::class);

        $filter = stream_filter_append(STDOUT, 'intercept');

        try {
            $str1 = 'Test message';
            $this->cls()->print($str1);
            $this->assertEquals($str1 . PHP_EOL, InterceptFilter::$cache);

            $this->cls()->print($str1, false);
            $this->assertEquals($str1, InterceptFilter::$cache);

            $array = [
                'key'   => 'value',
                'int'   => 323,
                'float' => 3.12,
            ];

            $this->cls()->print($array, false);
            $this->assertEquals(print_r($array, true), InterceptFilter::$cache);

            $this->cls()->print($array);
            $this->assertEquals(print_r($array, true) . PHP_EOL, InterceptFilter::$cache);
        } finally {
            stream_filter_remove($filter);
        }
    }

    /*
    public function testErrOut(): void
    {
        stream_filter_register('intercept', InterceptFilter::class);

        stream_filter_append(STDERR, 'intercept');

        $str1 = 'Error message';
        $this->cls()->printError($str1);
        $this->assertEquals($str1 . PHP_EOL, InterceptFilter::$cache);

        $this->cls()->printError($str1, false);
        $this->assertEquals($str1, InterceptFilter::$cache);
    }*/

    public function testStdErr(): void
    {
        stream_filter_register('intercept-err', InterceptFilter::class);
        $filter = stream_filter_append(STDERR, 'intercept-err');

        try {
            $this->cls()->printError('Error message');
            $this->assertEquals('Error message' . PHP_EOL, InterceptFilter::$cache);

            $this->cls()->printError('Error message', false);
            $this->assertEquals('Error message', InterceptFilter::$cache);
        } finally {
            stream_filter_remove($filter);
        }
    }

    private function cls()
    {
        return new class () {
            use ConsolePrint;
        };
    }

    public function testFallsBackToThePhpWrapperWhenNoConstantExists(): void
    {
        // STDOUT/STDERR exist under CLI, so the wrapper branch is only reachable with a target
        // that has no constant - which is exactly the situation under php-fpm
        $stream = new \ReflectionMethod($this->cls(), 'consoleStream');

        $first = $stream->invoke(null, 'output');

        self::assertIsResource($first);
        self::assertSame($first, $stream->invoke(null, 'output'), 'the handle is cached');
    }
}
