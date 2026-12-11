<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\TranslationExtension;

/**
 * A translation key that has no translation is printed escaped.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(TranslationExtension::class)]
final class TranslationEscapeTest extends TestCase
{
    #[Test]
    public function missingTranslationKeyIsEscaped(): void
    {
        self::assertSame('missing&amp;key', (new TranslationExtension())->xoTransModifier('missing&key'));
    }
}
