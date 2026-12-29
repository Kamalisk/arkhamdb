<?php

namespace App\Tests\Util;

use App\Util\LegacyFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * LegacyFilter stands in for FILTER_SANITIZE_STRING (removed in PHP 8.1),
 * which the 3.4 code used on request input.
 */
final class LegacyFilterTest extends TestCase
{
    public static function strings(): iterable
    {
        yield 'plain text' => ['Roland Banks', 'Roland Banks', 'Roland Banks'];
        yield 'tags stripped' => ['<b>Bold</b> <script>x()</script>', 'Bold x()', 'Bold x()'];
        yield 'NUL removed' => ["a\0b", 'ab', 'ab'];
        yield 'quotes' => ['He said "it\'s"', 'He said &#34;it&#39;s&#34;', 'He said "it\'s"'];
        yield 'number' => [42, '42', '42'];
        yield 'null' => [null, '', ''];
    }

    #[DataProvider('strings')]
    public function testSanitizeString(mixed $input, string $encoded, string $notEncoded): void
    {
        $this->assertSame($encoded, LegacyFilter::sanitizeString($input));
        $this->assertSame($notEncoded, LegacyFilter::sanitizeString($input, false));
    }

    public function testArrayIsRejected(): void
    {
        $this->assertFalse(LegacyFilter::sanitizeString(['a']));
    }

    public function testSanitizeArrayRecurses(): void
    {
        $this->assertSame(
            ['a', ['key' => '&#34;b&#34;']],
            LegacyFilter::sanitizeArray(['<i>a</i>', ['key' => '<b>"b"</b>']]),
        );
    }
}
