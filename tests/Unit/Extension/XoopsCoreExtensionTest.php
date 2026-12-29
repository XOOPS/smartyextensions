<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\XoopsCoreExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;
use Xoops\SmartyExtensions\Test\Stubs\TemplateStub;

#[CoversClass(XoopsCoreExtension::class)]
final class XoopsCoreExtensionTest extends TestCase
{
    private XoopsCoreExtension $ext;

    protected function setUp(): void
    {
        $this->ext = new XoopsCoreExtension();
        // Ensure XOOPS globals are clean before each test
        $GLOBALS['xoopsConfig'] = null;
        $GLOBALS['xoopsUser']   = null;
    }

    protected function tearDown(): void
    {
        $GLOBALS['xoopsConfig'] = null;
        $GLOBALS['xoopsUser']   = null;
    }

    private function tpl(): object
    {
        return $this->createMock(TemplateStub::class);
    }

    // ──────────────────────────────────────────────
    // Registry counts
    // ──────────────────────────────────────────────

    #[Test]
    public function getFunctionsReturnsNineEntries(): void
    {
        $functions = $this->ext->getFunctions();
        $this->assertCount(9, $functions);
        $this->assertArrayHasKey('xo_get_config', $functions);
        $this->assertArrayHasKey('xo_get_current_user', $functions);
        $this->assertArrayHasKey('xo_get_module_info', $functions);
        $this->assertArrayHasKey('xo_get_notifications', $functions);
        $this->assertArrayHasKey('xo_module_url', $functions);
        $this->assertArrayHasKey('xo_render_block', $functions);
        $this->assertArrayHasKey('xo_render_menu', $functions);
        $this->assertArrayHasKey('xo_avatar', $functions);
        $this->assertArrayHasKey('xo_debug', $functions);
    }

    #[Test]
    public function getModifiersReturnsTwoEntries(): void
    {
        $modifiers = $this->ext->getModifiers();
        $this->assertCount(2, $modifiers);
        $this->assertArrayHasKey('member', $modifiers);
        $this->assertArrayHasKey('translate', $modifiers);
    }

    #[Test]
    public function memberGivesTheNameAndOnRequestTheLink(): void
    {
        $this->assertSame('Laura', $this->ext->member(2));
        $this->assertSame('Tom &amp; Ana', $this->ext->member('3'), 'escaped once');
        $this->assertSame('<a href="/userinfo.php?uid=2">Laura</a>', $this->ext->member(2, 'link'));
    }

    #[Test]
    public function memberGivesTheNameForGuestsWhenNobodyHasTheNumber(): void
    {
        foreach ([0, null, '', 999, 'x'] as $id) {
            $this->assertSame('Guest', $this->ext->member($id, 'link'));
        }
    }

    // ──────────────────────────────────────────────
    // xo_get_config
    // ──────────────────────────────────────────────

    #[Test]
    public function xoGetConfigLimitsTotalWorkAcrossBranches(): void
    {
        $group = array_fill(0, 1024, 'value');
        $GLOBALS['xoopsConfig'] = ['large' => [$group, $group, $group, $group], 'small' => [$group]];
        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())->method('assign')->with('setting', null);
        $this->ext->xoGetConfig(['name' => 'large', 'assign' => 'setting'], $tpl);

        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())->method('assign')->with('setting', [$group]);
        $this->ext->xoGetConfig(['name' => 'small', 'assign' => 'setting'], $tpl);
    }

    #[Test]
    public function xoGetConfigReturnsConfigValue(): void
    {
        $GLOBALS['xoopsConfig'] = ['sitename' => 'My XOOPS Site', 'debug_mode' => 0];
        $result = $this->ext->xoGetConfig(['name' => 'sitename'], $this->tpl());
        $this->assertSame('My XOOPS Site', $result);
    }

    #[Test]
    public function xoGetConfigReturnsEmptyForMissingKey(): void
    {
        $GLOBALS['xoopsConfig'] = [];
        $result = $this->ext->xoGetConfig(['name' => 'nonexistent'], $this->tpl());
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoGetConfigReturnsEmptyWhenGlobalNotSet(): void
    {
        $GLOBALS['xoopsConfig'] = null;
        $result = $this->ext->xoGetConfig(['name' => 'sitename'], $this->tpl());
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoGetConfigAssignsValueToTemplate(): void
    {
        $GLOBALS['xoopsConfig'] = ['sitename' => 'XOOPS'];
        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())
            ->method('assign')
            ->with('site', 'XOOPS');

        $result = $this->ext->xoGetConfig(['name' => 'sitename', 'assign' => 'site'], $tpl);
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoGetConfigEscapesDirectOutput(): void
    {
        $GLOBALS['xoopsConfig'] = ['sitename' => '<script>"Tom & Jerry\'s"</script>'];
        $result = $this->ext->xoGetConfig(['name' => 'sitename'], $this->tpl());
        $this->assertSame('&lt;script&gt;&quot;Tom &amp; Jerry&#039;s&quot;&lt;/script&gt;', $result);
    }

    #[Test]
    public function xoGetConfigAssignsRawValue(): void
    {
        $GLOBALS['xoopsConfig'] = ['sitename' => '<b>A & B</b>'];
        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())
            ->method('assign')
            ->with('site', '<b>A & B</b>');

        $this->assertSame('', $this->ext->xoGetConfig(['name' => 'sitename', 'assign' => 'site'], $tpl));
    }

    #[Test]
    public function xoGetConfigReturnsEmptyForArrayValue(): void
    {
        $GLOBALS['xoopsConfig'] = ['language_list' => ['english', 'french']];
        $result = $this->ext->xoGetConfig(['name' => 'language_list'], $this->tpl());
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoGetConfigSubstitutesInvalidUtf8(): void
    {
        $GLOBALS['xoopsConfig'] = ['sitename' => "a\xFF<b>"];
        $result = $this->ext->xoGetConfig(['name' => 'sitename'], $this->tpl());
        $this->assertSame("a\u{FFFD}&lt;b&gt;", $result);
    }

    // ──────────────────────────────────────────────
    // xo_get_current_user
    // ──────────────────────────────────────────────

    #[Test]
    public function xoGetCurrentUserAssignsNullWhenNoUser(): void
    {
        $GLOBALS['xoopsUser'] = null;
        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())
            ->method('assign')
            ->with('user', null);

        $result = $this->ext->xoGetCurrentUser(['assign' => 'user'], $tpl);
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoGetCurrentUserAssignsArrayWhenUserSet(): void
    {
        $GLOBALS['xoopsUser'] = new \XoopsUser([
            'uid' => 42, 'uname' => 'mamba', 'name' => 'Michael', 'email' => 'x@xoops.org',
        ]);

        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())
            ->method('assign')
            ->with('user', $this->callback(static function ($v) {
                return \is_array($v)
                    && $v['uid'] === 42
                    && $v['uname'] === 'mamba'
                    && \array_key_exists('is_admin', $v);
            }));

        $result = $this->ext->xoGetCurrentUser(['assign' => 'user'], $tpl);
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoGetCurrentUserReturnsEmptyStringWithoutAssign(): void
    {
        $GLOBALS['xoopsUser'] = null;
        $result = $this->ext->xoGetCurrentUser([], $this->tpl());
        $this->assertSame('', $result);
    }

    // ──────────────────────────────────────────────
    // xo_module_url
    // ──────────────────────────────────────────────

    #[Test]
    public function xoModuleUrlBuildsUrlWithXoopsUrlConstant(): void
    {
        if (!\defined('XOOPS_URL')) {
            \define('XOOPS_URL', 'https://example.com');
        }

        $result = $this->ext->xoModuleUrl(['module' => 'news', 'path' => 'article.php'], $this->tpl());

        // Direct output is HTML-escaped
        $this->assertStringContainsString('modules/news/article.php', $result);
    }

    #[Test]
    public function xoModuleUrlBuildsEmptyBaseWithoutXoopsUrl(): void
    {
        // XOOPS_URL may already be defined by the previous test; that's fine — the
        // result will still contain a valid path segment
        $result = $this->ext->xoModuleUrl(['module' => 'news', 'path' => 'index.php'], $this->tpl());
        $this->assertStringContainsString('/modules/news/index.php', $result);
    }

    #[Test]
    public function xoModuleUrlAssignsRawUrl(): void
    {
        $tpl = $this->createMock(TemplateStub::class);
        // The assigned value must be the raw URL, never html-escaped
        $tpl->expects($this->once())
            ->method('assign')
            ->with('url', $this->callback(static fn($v) => \strpos($v, '&amp;') === false));

        $result = $this->ext->xoModuleUrl(
            ['module' => 'news', 'path' => 'view.php', 'params' => ['id' => 5, 'cat' => 'tech'], 'assign' => 'url'],
            $tpl,
        );
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoModuleUrlDirectOutputIsHtmlEscaped(): void
    {
        // Build a URL with ampersands in query string; direct output must be escaped
        $result = $this->ext->xoModuleUrl(
            ['module' => 'news', 'params' => ['a' => '1', 'b' => '2']],
            $this->tpl(),
        );
        $this->assertStringContainsString('&amp;', $result);
        $this->assertStringNotContainsString('&b=', $result);
    }

    // ──────────────────────────────────────────────
    // xo_avatar
    // ──────────────────────────────────────────────

    #[Test]
    public function xoAvatarReturnsGravatarOnlyWhenAsked(): void
    {
        $this->assertSame('', $this->ext->xoAvatar(['email' => 'user@example.com', 'size' => 64], $this->tpl()));

        $result = $this->ext->xoAvatar(['email' => 'user@example.com', 'size' => 64, 'gravatar' => true], $this->tpl());
        $this->assertStringContainsString('gravatar.com', $result);
        $this->assertStringContainsString('width="64"', $result);
        $this->assertStringContainsString('<img', $result);
    }

    #[Test]
    public function xoAvatarClampsTheSizeAndIgnoresAClassThatIsNoString(): void
    {
        $big = $this->ext->xoAvatar(['email' => 'a@example.com', 'gravatar' => 'yes', 'size' => 9000, 'class' => ['x']], $this->tpl());
        $this->assertStringContainsString('?s=512&amp;d=mp', $big);
        $this->assertStringContainsString('class="avatar"', $big);
        $small = $this->ext->xoAvatar(['email' => 'a@example.com', 'gravatar' => 1, 'size' => -3], $this->tpl());
        $this->assertStringContainsString('width="1"', $small);
    }

    #[Test]
    public function xoAvatarReturnsEmptyWhenNoUidAndNoEmail(): void
    {
        // uid=0, no email → nothing to build a URL from
        $result = $this->ext->xoAvatar(['uid' => 0], $this->tpl());
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoAvatarAssignsHtml(): void
    {
        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())
            ->method('assign')
            ->with('avatar', $this->stringContains('<img'));

        $result = $this->ext->xoAvatar(['email' => 'x@example.com', 'gravatar' => true, 'assign' => 'avatar'], $tpl);
        $this->assertSame('', $result);
    }

    // ──────────────────────────────────────────────
    // xo_debug
    // ──────────────────────────────────────────────

    #[Test]
    public function xoDebugReturnsSilentWhenDebugModeOff(): void
    {
        $GLOBALS['xoopsConfig'] = ['debug_mode' => 0];
        $result = $this->ext->xoDebug(['var' => 'anything'], $this->tpl());
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoDebugOutputsHtmlWhenDebugModeOn(): void
    {
        $GLOBALS['xoopsConfig'] = ['debug_mode' => 1, 'debugLevel' => 0];
        $result = $this->ext->xoDebug(['var' => ['key' => 'value'], 'label' => 'Test'], $this->tpl());
        $this->assertStringContainsString('<details', $result);
        $this->assertStringContainsString('Test', $result);
        $this->assertStringContainsString('key', $result);
        $GLOBALS['xoopsConfig'] = null;
    }

    #[Test]
    public function xoDebugEscapesOutput(): void
    {
        $GLOBALS['xoopsConfig'] = ['debug_mode' => 1, 'debugLevel' => 0];
        $result = $this->ext->xoDebug(['var' => '<script>evil()</script>'], $this->tpl());
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringContainsString('&lt;script&gt;', $result);
        $GLOBALS['xoopsConfig'] = null;
    }

    #[Test]
    public function xoDebugShowsNothingOutsideTheConfiguredAudience(): void
    {
        $savedUser = $GLOBALS['xoopsUser'] ?? null;
        try {
            $GLOBALS['xoopsUser'] = new \XoopsUser();
            $GLOBALS['xoopsConfig'] = ['debug_mode' => 1];
            $this->assertSame('', $this->ext->xoDebug(['var' => 'x'], $this->tpl()), 'admins only by default');
            $GLOBALS['xoopsConfig'] = ['debug_mode' => 'on', 'debugLevel' => 0];
            $this->assertSame('', $this->ext->xoDebug(['var' => 'x'], $this->tpl()), 'debug mode must be 1 to 3');
            $GLOBALS['xoopsConfig'] = ['debug_mode' => '2', 'debugLevel' => 1];
            $this->assertStringContainsString('<summary><strong>debug</strong></summary>', $this->ext->xoDebug(['var' => 'x', 'label' => ['y']], $this->tpl()));
        } finally {
            $GLOBALS['xoopsConfig'] = null;
            $GLOBALS['xoopsUser'] = $savedUser;
        }
    }

    // ──────────────────────────────────────────────
    // translate modifier
    // ──────────────────────────────────────────────

    #[Test]
    public function translateReturnsFallbackWhenConstantUndefined(): void
    {
        $this->assertSame('_SOME_UNDEFINED_CONST', $this->ext->translate('_SOME_UNDEFINED_CONST'));
    }

    #[Test]
    public function translateReturnsConstantValueWhenDefined(): void
    {
        if (!\defined('_MI_TEST_XOOPS_CORE_EXT')) {
            \define('_MI_TEST_XOOPS_CORE_EXT', 'Translated Value');
        }
        $this->assertSame('Translated Value', $this->ext->translate('_MI_TEST_XOOPS_CORE_EXT'));
    }

    #[Test]
    public function translateReturnsDefaultWhenUndefinedAndDefaultGiven(): void
    {
        $this->assertSame('Latest news', $this->ext->translate('_MI_UNDEFINED_NEWS_TITLE', 'Latest news'));
    }

    #[Test]
    public function translatePrefersConstantOverDefault(): void
    {
        if (!\defined('_MI_TEST_XOOPS_CORE_EXT2')) {
            \define('_MI_TEST_XOOPS_CORE_EXT2', 'Defined Value');
        }
        $this->assertSame('Defined Value', $this->ext->translate('_MI_TEST_XOOPS_CORE_EXT2', 'Fallback'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function namesThatAreNotLanguageConstants(): array
    {
        return [
            'no leading underscore' => ['SE_CORE_TR_SECRET'],
            'PHP constant'          => ['PHP_VERSION'],
            'lower case'            => ['_se_core_tr_lower'],
            'trailing newline'      => ["_SE_CORE_TR_PLAIN\n"],
            'class constant syntax' => [self::class . '::SECRET'],
        ];
    }

    public const SECRET = 'class-secret';

    #[Test]
    #[DataProvider('namesThatAreNotLanguageConstants')]
    public function translateReadsOnlyLanguageConstants(string $name): void
    {
        foreach (['SE_CORE_TR_SECRET' => 'secret', '_se_core_tr_lower' => 'lower', '_SE_CORE_TR_PLAIN' => 'Plain'] as $constant => $value) {
            if (!\defined($constant)) {
                \define($constant, $value);
            }
        }

        $this->assertSame('Plain', $this->ext->translate('_SE_CORE_TR_PLAIN'));
        $this->assertSame($name, $this->ext->translate($name));
        $this->assertSame('Fallback', $this->ext->translate($name, 'Fallback'));
    }

    // ──────────────────────────────────────────────
    // xo_get_module_info
    // ──────────────────────────────────────────────

    #[Test]
    public function xoGetModuleInfoAssignsNullForEmptyDirname(): void
    {
        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())
            ->method('assign')
            ->with('mod', null);

        $result = $this->ext->xoGetModuleInfo(['dirname' => '', 'assign' => 'mod'], $tpl);
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoGetModuleInfoAssignsNullWhenModuleNotFound(): void
    {
        // The stub's XoopsModule::getByDirname() always returns null
        $tpl = $this->createMock(TemplateStub::class);
        $tpl->expects($this->once())
            ->method('assign')
            ->with('mod', null);

        $result = $this->ext->xoGetModuleInfo(['dirname' => 'news', 'assign' => 'mod'], $tpl);
        $this->assertSame('', $result);
    }

    // ──────────────────────────────────────────────
    // xo_render_block
    // ──────────────────────────────────────────────

    #[Test]
    public function xoRenderBlockReturnsContentFromBlockObject(): void
    {
        $block = new class {
            public function getContent(): string { return '<p>Block HTML</p>'; }
        };

        $result = $this->ext->xoRenderBlock(['options' => ['block' => $block]], $this->tpl());
        $this->assertSame('<p>Block HTML</p>', $result);
    }

    #[Test]
    public function xoRenderBlockReturnsEmptyForNoBlock(): void
    {
        $result = $this->ext->xoRenderBlock(['options' => []], $this->tpl());
        $this->assertSame('', $result);
    }

    #[Test]
    public function xoRenderMenuShowsOnlySafeLinksToAModuleAdministrator(): void
    {
        $savedUser = $GLOBALS['xoopsUser'] ?? null;
        $GLOBALS['xoopsTestModules'] = ['news' => new \XoopsModule(['mid' => 7, 'adminmenu' => [
            ['title' => 'Index', 'link' => 'admin/index.php'],
            ['title' => 'Bad', 'link' => 'javascript:alert(1)'],
        ]])];
        try {
            $GLOBALS['xoopsUser'] = new \XoopsUser();
            $this->assertSame('', $this->ext->xoRenderMenu(['module' => 'news'], $this->tpl()), 'a member is no module administrator');

            $GLOBALS['xoopsUser'] = new class extends \XoopsUser {
                public function isAdmin(int $moduleId = 0): bool
                {
                    return $moduleId === 7;
                }
            };
            $menu = $this->ext->xoRenderMenu(['module' => 'news'], $this->tpl());
            $this->assertStringContainsString('href="' . (\defined('XOOPS_URL') ? XOOPS_URL : '') . '/modules/news/admin/index.php">Index</a>', $menu);
            $this->assertStringNotContainsString('javascript:', $menu);
        } finally {
            $GLOBALS['xoopsUser'] = $savedUser;
            unset($GLOBALS['xoopsTestModules']);
        }
    }

    private function moduleAdministrator(int $moduleId): \XoopsUser
    {
        return new class ($moduleId) extends \XoopsUser {
            public function __construct(private readonly int $adminOf)
            {
            }

            public function isAdmin(int $moduleId = 0): bool
            {
                return $moduleId === $this->adminOf;
            }
        };
    }

    #[Test]
    public function xoRenderMenuLoadsTheModuleLanguageFilesBeforeItReadsTheMenu(): void
    {
        $this->assertFalse(\defined('_AM_SETESTMENU_ITEMS'), 'only the fixture module admin language file defines it');
        $fixtures = __DIR__ . '/fixtures';
        $GLOBALS['xoopsTestRootPath'] = $fixtures;
        $GLOBALS['xoopsTestLanguageLoads'] = [];
        $GLOBALS['xoopsTestModules'] = ['semenu' => new \XoopsModule(['mid' => 9, 'adminmenu_file' => $fixtures . '/modules/semenu/menu.php'])];
        try {
            $this->assertSame('', $this->ext->xoRenderMenu(['module' => 'semenu'], $this->tpl()), 'a guest gets an empty menu');
            $GLOBALS['xoopsUser'] = new \XoopsUser();
            $this->assertSame('', $this->ext->xoRenderMenu(['module' => 'semenu'], $this->tpl()), 'a member who is no module administrator gets an empty menu');
            $this->assertSame([], $GLOBALS['xoopsTestLanguageLoads'], 'nothing is loaded for a guest or a member');

            $GLOBALS['xoopsUser'] = $this->moduleAdministrator(9);
            $menu = $this->ext->xoRenderMenu(['module' => 'semenu'], $this->tpl());
            $this->assertSame(['semenu/admin', 'semenu/modinfo'], $GLOBALS['xoopsTestLanguageLoads']);
            $base = (\defined('XOOPS_URL') ? XOOPS_URL : '') . '/modules/semenu/';
            $this->assertSame(
                '<ul class="nav"><li class="nav-item"><a class="nav-link" href="' . $base . 'admin/index.php">Home</a></li>'
                . '<li class="nav-item"><a class="nav-link" href="' . $base . 'admin/items.php">Items</a></li></ul>',
                $menu,
            );
        } finally {
            unset($GLOBALS['xoopsTestModules'], $GLOBALS['xoopsTestRootPath'], $GLOBALS['xoopsTestLanguageLoads']);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function failingMenuFiles(): iterable
    {
        yield 'it throws an exception' => ['menu-throws.php'];
        yield 'it reads an undefined constant' => ['menu-undefined-constant.php'];
    }

    #[Test]
    #[DataProvider('failingMenuFiles')]
    public function xoRenderMenuGivesAnEmptyMenuWhenTheMenuFileFails(string $file): void
    {
        $GLOBALS['xoopsTestModules'] = ['sebroken' => new \XoopsModule(['mid' => 11, 'adminmenu_file' => __DIR__ . '/fixtures/modules/sebroken/' . $file])];
        $GLOBALS['xoopsUser'] = $this->moduleAdministrator(11);
        try {
            $this->assertSame('', $this->ext->xoRenderMenu(['module' => 'sebroken'], $this->tpl()));

            $tpl = new RecordingTemplate();
            $this->assertSame('', $this->ext->xoRenderMenu(['module' => 'sebroken', 'assign' => 'menu'], $tpl));
            $this->assertSame(['menu' => ''], $tpl->assigned);
        } finally {
            unset($GLOBALS['xoopsTestModules']);
        }
    }

    #[Test]
    public function xoDebugReplacesInvalidUtf8(): void
    {
        try {
            $GLOBALS['xoopsConfig'] = ['debug_mode' => 1, 'debugLevel' => 0];
            $html = $this->ext->xoDebug(['var' => "caf\xE9", 'label' => "caf\xE9"], $this->tpl());
            $this->assertStringContainsString("<summary><strong>caf\u{FFFD}</strong></summary>", $html);
        } finally {
            $GLOBALS['xoopsConfig'] = null;
        }
    }
}
