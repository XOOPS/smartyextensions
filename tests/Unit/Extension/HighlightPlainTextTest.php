<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\TextExtension;

/**
 * highlight_plain_text escapes the text and the class it wraps the terms in.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(TextExtension::class)]
final class HighlightPlainTextTest extends TestCase
{
    #[Test]
    public function highlightEscapesTheClassAndPlainText(): void
    {
        self::assertSame(
            '&lt;<span class="a&quot;b">news</span>&gt;',
            (new TextExtension())->highlightPlainText('<news>', ['news'], 'a"b'),
        );
    }

    #[Test]
    public function highlightPlainTextEscapesTextAndClass(): void
    {
        $ext = new TextExtension();

        self::assertSame(
            '<span class="hit">Tom</span> &amp; <span class="hit">Jerry</span>',
            $ext->highlightPlainText('Tom & Jerry', ['Tom', 'Jerry'], 'hit'),
        );
        self::assertSame(
            '&lt;<span class="a&quot;b">news</span>&gt;',
            $ext->highlightPlainText('<news>', 'news', 'a"b'),
        );
    }
}
