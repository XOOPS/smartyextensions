<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\FormatExtension;

/**
 * FormatExtension's optional date formatter: format_date and relative_time use it for
 * timestamps, so dates follow the host's calendar.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(FormatExtension::class)]
final class FormatterCallbackTest extends TestCase
{
    #[Test]
    public function relativeTimeUsesTheHostsCalendar(): void
    {
        $formatter = new FormatExtension(static fn (int $timestamp, string $format): string =>
            $timestamp === 42 ? '2024-03-10 01:00:00' : '2024-03-10 03:00:00');
        $zone = date_default_timezone_get();
        try {
            date_default_timezone_set('UTC');
            self::assertSame('2 hours ago', $formatter->relativeTime(42));
            date_default_timezone_set('America/New_York');
            self::assertSame('2 hours ago', $formatter->relativeTime(42));
        } finally {
            date_default_timezone_set($zone);
        }
    }

    #[Test]
    public function dayAndDayTimeUseTheFormatsOfTheSite(): void
    {
        $site = new FormatExtension(static fn (int $timestamp, string $format): string => $format . '&' . $timestamp);

        self::assertSame('s&amp;1700000000', $site->day(1700000000));
        self::assertSame('m&amp;1700000000', $site->dayTime('1700000000'));
        self::assertSame('2027-05-01', $site->day('2027-05-01 18:30'), 'a date string has no time zone to change');
    }

    #[Test]
    public function dayWithoutADateIsEmpty(): void
    {
        $site = new FormatExtension(static fn (int $timestamp, string $format): string => 'must not be asked');

        foreach ([0, '0', '', null] as $nothing) {
            self::assertSame('', $site->day($nothing));
            self::assertSame('', $site->dayTime($nothing));
        }
    }

    #[Test]
    public function dayWithoutASiteUsesTheTimeZoneOfPhp(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo'); // It is the next day there already.
        try {
            self::assertSame('2023-11-15', (new FormatExtension())->day(1700000000));
            self::assertSame('2023-11-15 07:13', (new FormatExtension())->dayTime(1700000000));
        } finally {
            date_default_timezone_set($zone);
        }
    }

    #[Test]
    public function formatDateUsesPhpsTimeZoneOrTheInjectedFormatter(): void
    {
        $ts = 1700000000; // 2023-11-14 22:13:20 UTC

        // Without a formatter the date is shown in PHP's default time zone, here set to UTC.
        $zone = date_default_timezone_get();
        date_default_timezone_set('UTC');
        try {
            $defaultExt = new FormatExtension();
            self::assertSame('2023-11-14 22:13:20', $defaultExt->formatDate($ts, 'Y-m-d H:i:s'));
        } finally {
            date_default_timezone_set($zone);
        }

        $captured = [];
        $injectedExt = new FormatExtension(static function (int $timestamp, string $format) use (&$captured): string {
            $captured[] = [$timestamp, $format];
            return 'HOST<' . $timestamp . ':' . $format . '>';
        });
        self::assertSame('HOST&lt;1700000000:s&gt;', $injectedExt->formatDate($ts, 's'));
        self::assertSame([[1700000000, 's']], $captured);
    }

    #[Test]
    public function formatDateAndRelativeTimeHandleNumericStringAndHostCalendar(): void
    {
        $called = 0;
        $ext = new FormatExtension(static function (int $timestamp, string $format) use (&$called): string {
            ++$called;
            return 'FMT:' . $timestamp;
        });

        self::assertSame('FMT:1700000000', $ext->formatDate('1700000000', 's'));
        self::assertSame(1, $called);

        self::assertSame('', $ext->formatDate(''));
        self::assertSame(1, $called);

        self::assertSame('Already formatted &lt;script&gt;', $ext->formatDate('Already formatted <script>'));
        self::assertSame(1, $called);

        // Fixed host strings for timestamp 100 and for "now": the result is the same at any time.
        $relExt = new FormatExtension(static fn (int $ts, string $fmt): string =>
            $ts === 100 ? '2024-01-15 10:00:00' : '2024-01-15 12:00:00');
        self::assertSame('2 hours ago', $relExt->relativeTime(100));
        self::assertSame('2 hours ago', $relExt->relativeTime('100'));
    }

    /**
     * In the hour a fall-back change repeats, a host's wall clock runs backwards: a timestamp
     * from the first 01:45 is past even though "now" reads 01:15 the second time.
     */
    #[Test]
    public function relativeTimeTakesPastOrFutureFromTheRealTimestamps(): void
    {
        $past = new FormatExtension(static fn (int $ts, string $fmt): string =>
            $ts === 42 ? '2024-11-03 01:45:00' : '2024-11-03 01:15:00');
        self::assertSame('30 minutes ago', $past->relativeTime(42));

        $later = 4102444800; // 2100-01-01 00:00:00 UTC
        $future = new FormatExtension(static fn (int $ts, string $fmt): string =>
            $ts === $later ? '2024-11-03 01:15:00' : '2024-11-03 01:45:00');
        self::assertSame('30 minutes from now', $future->relativeTime($later));
    }

    #[Test]
    public function numericDatesWithoutAFormatterUseTheDefaultTimeZone(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('America/New_York');
        try {
            self::assertSame('2023-11-14 17:13', (new FormatExtension())->formatDate(1700000000, 'Y-m-d H:i'));
        } finally {
            date_default_timezone_set($zone);
        }
    }
}
