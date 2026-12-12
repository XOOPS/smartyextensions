<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Core;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\XoopsCoreExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * xo_avatar prefers the stored avatar to a Gravatar image, even when Gravatar is asked for.
 *
 * Needs a XOOPS installation: it loads the core's XoopsUser and member handler from
 * XOOPS_ROOT_PATH, so it is not part of the Unit suite. Run it with a XOOPS test bootstrap.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(XoopsCoreExtension::class)]
final class StoredAvatarTest extends TestCase
{
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function storedAvatarWinsEvenWithEmailAndExplicitGravatarOptIn(): void
    {
        require_once XOOPS_ROOT_PATH . '/kernel/user.php';
        $user = new \XoopsUser();
        $user->setVar('user_avatar', 'stored.png');
        $members = \xoops_getHandler('member');
        (new \ReflectionProperty($members, 'membersWorkingList'))->setValue($members, [37 => $user]);
        $html = (new XoopsCoreExtension())->xoAvatar(['uid' => 37, 'email' => 'avatar@example.org', 'gravatar' => true], new RecordingTemplate());
        $base = defined('XOOPS_UPLOAD_URL') ? XOOPS_UPLOAD_URL : 'uploads';
        self::assertStringContainsString('src="' . htmlspecialchars($base . '/stored.png', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"', $html);
        self::assertStringNotContainsString('gravatar.com', $html);
    }
}
