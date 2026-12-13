<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\SecurityExtension;

/**
 * xo_permission group= is satisfied only by a valid group id of the viewer.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(SecurityExtension::class)]
final class PermissionGroupTest extends TestCase
{
    #[Test]
    public function onlyValidGroupIdsSatisfyTheGroupGate(): void
    {
        $user = $this->createMock(\XoopsUser::class);
        $user->method('getGroups')->willReturn([true, '5']);
        $previousUser = $GLOBALS['xoopsUser'] ?? null;
        $GLOBALS['xoopsUser'] = $user;

        try {
            $extension = new SecurityExtension();
            $template = new \stdClass();
            $repeat = false;

            self::assertSame('', $extension->xoPermission(['group' => 1], 'content', $template, $repeat));
            self::assertSame('content', $extension->xoPermission(['group' => 5], 'content', $template, $repeat));
        } finally {
            $GLOBALS['xoopsUser'] = $previousUser;
        }
    }
}
