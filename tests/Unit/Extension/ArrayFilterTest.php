<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\DataExtension;

/**
 * array_filter keeps the rows whose field equals the value, and is no filter_by modifier.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(DataExtension::class)]
final class ArrayFilterTest extends TestCase
{
    #[Test]
    public function arrayFilterKeepsMatchingRows(): void
    {
        $extension = new DataExtension();
        self::assertSame([['id' => 0]], $extension->arrayFilter([[], ['id' => 0], ['id' => 1]], 'id', 0));
        self::assertArrayNotHasKey('filter_by', $extension->getModifiers());
    }
}
