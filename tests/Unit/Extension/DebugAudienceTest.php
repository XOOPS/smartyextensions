<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\XoopsCoreExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * xo_debug shows the dump only when debug_mode is 1, 2 or 3 and the viewer is in the audience
 * that XoopsLogger::debugLevel() names, checked on each render.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(XoopsCoreExtension::class)]
final class DebugAudienceTest extends TestCase
{
    private mixed $savedConfig = null;

    private mixed $savedUser = null;

    protected function setUp(): void
    {
        $this->savedConfig = $GLOBALS['xoopsConfig'] ?? null;
        $this->savedUser = $GLOBALS['xoopsUser'] ?? null;
    }

    protected function tearDown(): void
    {
        $GLOBALS['xoopsConfig'] = $this->savedConfig;
        $GLOBALS['xoopsUser'] = $this->savedUser;
    }

    #[Test]
    public function debugAudienceIsCheckedOnEachRender(): void
    {
        $previous = $GLOBALS['xoopsConfig'] ?? null;
        $viewer = $GLOBALS['xoopsUser'] ?? null;
        $GLOBALS['xoopsUser'] = null;
        try {
            $extension = new XoopsCoreExtension();
            $template = new \stdClass();
            $GLOBALS['xoopsConfig'] = ['debug_mode' => 1, 'debugLevel' => 0];
            self::assertStringContainsString('visible', $extension->xoDebug(['var' => 'visible'], $template));
            $GLOBALS['xoopsConfig']['debugLevel'] = 'unknown';
            self::assertSame('', $extension->xoDebug(['var' => 'visible'], $template));
            $GLOBALS['xoopsConfig'] = ['debug_mode' => 'invalid', 'debugLevel' => 0];
            self::assertSame('', $extension->xoDebug(['var' => 'visible'], $template));
        } finally {
            $GLOBALS['xoopsConfig'] = $previous;
            $GLOBALS['xoopsUser'] = $viewer;
        }
    }

    #[Test]
    public function onlyDebugMode1To3ShowsTheDump(): void
    {
        $GLOBALS['xoopsUser'] = null;
        $extension = new XoopsCoreExtension();
        foreach ([1, 2, 3, '1', '3'] as $mode) {
            $GLOBALS['xoopsConfig'] = ['debug_mode' => $mode, 'debugLevel' => 0];
            self::assertStringContainsString('visible', $extension->xoDebug(['var' => 'visible'], new RecordingTemplate()), (string) $mode);
        }
        foreach ([0, 4, 'invalid', true, '1 ', null] as $mode) {
            $GLOBALS['xoopsConfig'] = ['debug_mode' => $mode, 'debugLevel' => 0];
            self::assertSame('', $extension->xoDebug(['var' => 'visible'], new RecordingTemplate()), var_export($mode, true));
        }
    }
}
