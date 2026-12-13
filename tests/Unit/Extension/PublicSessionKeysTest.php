<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\DataExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * get_session_data gives only the session keys that DataExtension's constructor approved;
 * a template parameter cannot add one.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(DataExtension::class)]
final class PublicSessionKeysTest extends TestCase
{
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function onlyConstructorApprovedSessionKeysReachPrintAndAssign(): void
    {
        $_SESSION = ['colour' => 'red & blue', 'shape' => 'circle'];
        $params = ['publicSessionKeys' => ['shape', 'colour']];
        foreach ([new DataExtension(), new DataExtension(['colour'])] as $index => $extension) {
            foreach ($_SESSION as $key => $value) {
                $allowed = $index === 1 && $key === 'colour';
                $tpl = new RecordingTemplate();
                self::assertSame($allowed ? 'red &amp; blue' : '', $extension->getSessionData(['key' => $key] + $params, $tpl));
                self::assertSame('', $extension->getSessionData(['key' => $key, 'assign' => 's'] + $params, $tpl));
                self::assertSame(['s' => $allowed ? $value : null], $tpl->assigned);
            }
        }
    }
}
