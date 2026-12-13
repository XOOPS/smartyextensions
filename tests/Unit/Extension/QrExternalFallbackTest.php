<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\NavigationExtension;

/**
 * render_qr_code reads externalFallback as a boolean. A template attribute arrives as a
 * string, and !empty("false") enabled the external QR service. Public API only.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(NavigationExtension::class)]
final class QrExternalFallbackTest extends TestCase
{
    /**
     * Whether renderQrCode() links the external service. The text is longer than any QR
     * code holds, so local generation fails and only externalFallback decides.
     */
    private static function enabled(array $params): bool
    {
        $html = (new NavigationExtension())->renderQrCode(['text' => str_repeat('x', 4000)] + $params, new \stdClass());

        return str_contains($html, 'https://api.qrserver.com/');
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function onProvider(): array
    {
        return ['true' => [true], '"true"' => ['true'], '"1"' => ['1'], '1' => [1], '"yes"' => ['yes'], '"on"' => ['on'], '"TRUE"' => ['TRUE']];
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function offProvider(): array
    {
        return [
            'false' => [false], '"false"' => ['false'], '"0"' => ['0'], '0' => [0], '"no"' => ['no'],
            '"off"' => ['off'], '""' => [''], 'null' => [null], 'junk' => ['maybe'], 'array' => [['1']],
        ];
    }

    #[Test]
    #[DataProvider('onProvider')]
    public function theseEnableTheFallback(mixed $value): void
    {
        self::assertTrue(self::enabled(['externalFallback' => $value]));
    }

    #[Test]
    #[DataProvider('offProvider')]
    public function theseLeaveItOff(mixed $value): void
    {
        self::assertFalse(self::enabled(['externalFallback' => $value]));
    }

    #[Test]
    public function omittedMeansOff(): void
    {
        self::assertFalse(self::enabled([]));
    }

    #[Test]
    public function anEmptyTextStillRendersNothing(): void
    {
        self::assertSame('', (new NavigationExtension())->renderQrCode(['text' => '', 'externalFallback' => 'true'], new \stdClass()));
    }
}
