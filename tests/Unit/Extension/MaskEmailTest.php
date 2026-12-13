<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\SecurityExtension;

/**
 * mask_email counts characters, not bytes, and escapes a value that is no address.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(SecurityExtension::class)]
final class MaskEmailTest extends TestCase
{
    #[Test]
    public function emailMaskCountsCharactersAndEscapesNonAddresses(): void
    {
        $extension = new SecurityExtension();
        self::assertSame('東京****@example.org', $extension->maskEmail('東京日本語文@example.org'));
        self::assertSame('ab****@example.org', $extension->maskEmail('abcdef@example.org'));
        self::assertSame('A&amp;B', $extension->maskEmail('A&B'));
    }
}
