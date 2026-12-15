<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\DataExtension;
use Xoops\SmartyExtensions\Extension\FormatExtension;
use Xoops\SmartyExtensions\Extension\FormExtension;
use Xoops\SmartyExtensions\Extension\NavigationExtension;
use Xoops\SmartyExtensions\Extension\SecurityExtension;
use Xoops\SmartyExtensions\Extension\TextExtension;
use Xoops\SmartyExtensions\Extension\XoopsCoreExtension;
use Xoops\SmartyExtensions\ExtensionRegistry;

/**
 * The navigation, form, CSRF token and avatar plugins rendered through a real Smarty (4 or 5),
 * registered as a site registers them.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversNothing]
final class TemplateRenderingTest extends TestCase
{
    /** @var list<string> */
    private array $compileDirs = [];

    protected function setUp(): void
    {
        if (!class_exists(\Smarty\Smarty::class) && !class_exists(\Smarty::class)) {
            self::markTestSkipped('No Smarty runtime available');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->compileDirs as $dir) {
            self::removeTree($dir);
            self::assertDirectoryDoesNotExist($dir);
        }
        $this->compileDirs = [];
    }

    private static function removeTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (array_diff((array) scandir($dir), ['.', '..']) as $entry) {
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && !is_link($path)) {
                self::removeTree($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }

    private function makeSmarty(?callable $dateFormatter = null, array $publicSessionKeys = [], ?\XoopsSecurity $security = null): object
    {
        $smarty = class_exists(\Smarty\Smarty::class) ? new \Smarty\Smarty() : new \Smarty();
        $smarty->setLeftDelimiter('<{');
        $smarty->setRightDelimiter('}>');
        $compileDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'xoops_se_render_' . bin2hex(random_bytes(4));
        mkdir($compileDir, 0755, true);
        $this->compileDirs[] = $compileDir;
        $smarty->setCompileDir($compileDir);

        $sec = $security ?? new \XoopsSecurity();
        $extensions = [
            new TextExtension(),
            new NavigationExtension(),
            new FormatExtension($dateFormatter),
            new FormExtension($sec),
            new SecurityExtension($sec),
            new XoopsCoreExtension(),
            new DataExtension($publicSessionKeys),
        ];
        if ($smarty instanceof \Smarty\Smarty) {
            $registry = new ExtensionRegistry();
            foreach ($extensions as $extension) {
                $registry->add($extension);
            }
            $registry->registerAll($smarty);
        } else {
            // The test bootstrap defines \Smarty\Extension\Base for the adapter tests, which would send
            // registerAll() down its Smarty 5 path; on a Smarty 4 site it calls register() on each.
            foreach ($extensions as $extension) {
                $extension->register($smarty);
            }
        }

        return $smarty;
    }

    #[Test]
    public function navigationExtensionHappyPathUsesEnglishDefaultLabelsAndLinkLast(): void
    {
        $smarty = $this->makeSmarty();

        // The default labels are English text in the plugin; no language constant is read.
        $defaultAlert = $smarty->fetch('string:<{render_alert message="Notice" dismissible=true}>');
        self::assertStringContainsString('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>', $defaultAlert);

        $customAlert = $smarty->fetch('string:<{render_alert message="Notice" dismissible=true closeLabel="Fermer"}>');
        self::assertStringContainsString('aria-label="Fermer"', $customAlert);

        $pager = $smarty->fetch('string:<{render_pagination totalPages=3 currentPage=2 urlPattern="?p={page}"}>');
        self::assertStringContainsString('<a class="page-link" href="?p=1" aria-label="Previous">&laquo;</a>', $pager);
        self::assertStringContainsString('<a class="page-link" href="?p=3" aria-label="Next">&raquo;</a>', $pager);

        $smarty->assign('crumbs', [
            ['title' => 'Home', 'link' => 'index.php'],
            ['title' => 'Section', 'link' => 'section.php'],
        ]);
        self::assertStringNotContainsString('href="section.php"', $smarty->fetch('string:<{render_breadcrumbs items=$crumbs}>'));
        $linkedLast = $smarty->fetch('string:<{render_breadcrumbs items=$crumbs linkLast=true}>');
        self::assertStringContainsString('<li class="breadcrumb-item active" aria-current="page"><a href="section.php">Section</a></li>', $linkedLast);
    }

    #[Test]
    public function navigationExtensionEdgeCasesHandleSinglePageEmptyCrumbsAndNonDismissible(): void
    {
        $smarty = $this->makeSmarty();
        $smarty->assign('emptyCrumbs', []);

        self::assertSame('', $smarty->fetch('string:<{render_pagination totalPages=1 currentPage=1 urlPattern="?p={page}"}>'));
        self::assertSame('', $smarty->fetch('string:<{render_breadcrumbs items=$emptyCrumbs}>'));

        $staticAlert = $smarty->fetch('string:<{render_alert message="Info" dismissible=false}>');
        self::assertStringNotContainsString('btn-close', $staticAlert);
    }

    #[Test]
    public function navigationExtensionHostileInputEscapesLabelsAndRejectsJavascriptUrls(): void
    {
        $smarty = $this->makeSmarty();

        $xssAlert = $smarty->fetch('string:<{render_alert message="<b>x</b>" dismissible=true closeLabel="\" onclick=alert(1)"}>');
        self::assertStringNotContainsString('<b>x</b>', $xssAlert);
        self::assertStringContainsString('&quot; onclick=alert(1)', $xssAlert);

        $smarty->assign('badCrumbs', [
            ['title' => 'Evil', 'link' => 'javascript:alert(1)'],
            ['title' => 'End', 'link' => 'javascript:alert(2)'],
        ]);
        $crumbsOut = $smarty->fetch('string:<{render_breadcrumbs items=$badCrumbs linkLast=true}>');
        self::assertStringNotContainsString('javascript:', $crumbsOut);
    }

    #[Test]
    public function formOpenIgnoresOnsubmitAndInjectsCsrfToken(): void
    {
        $smarty = $this->makeSmarty();
        $out = $smarty->fetch('string:<{form_open action="save.php" method="post" onsubmit="return check();"}>');

        self::assertStringNotContainsString('onsubmit=', $out);
        self::assertStringContainsString('name="XOOPS_TOKEN_REQUEST"', $out);

        $getOut = $smarty->fetch('string:<{form_open action="search.php" method="get"}>');
        self::assertStringContainsString('method="get"', $getOut);
        self::assertStringNotContainsString('XOOPS_TOKEN_REQUEST', $getOut);

        $bad = $smarty->fetch('string:<{form_open action="javascript:alert(1)" method="get" onsubmit="alert(1)"}>');
        self::assertStringContainsString('action=""', $bad);
        self::assertStringNotContainsString('onsubmit=', $bad);
    }

    #[Test]
    public function formOpenEdgeCasesHandleGetMethodAndOmittedOnsubmit(): void
    {
        $smarty = $this->makeSmarty();
        $out = $smarty->fetch('string:<{form_open action="search.php" method="get"}>');

        self::assertStringContainsString('method="get"', $out);
        self::assertStringNotContainsString('onsubmit=', $out);
        self::assertStringNotContainsString('XOOPS_TOKEN_REQUEST', $out);
    }

    #[Test]
    public function formInputHonorsAssignAndNeverEmitsAssignAttribute(): void
    {
        $smarty = $this->makeSmarty();

        $printed = $smarty->fetch('string:<{form_input type="text" name="title" value="hi" assign=""}>');
        self::assertStringContainsString('<input type="text" name="title" value="hi"', $printed);
        self::assertStringNotContainsString('assign=', $printed);

        $assigned = $smarty->fetch('string:<{form_input type="text" name="title" value="hi" assign="fieldHtml"}>|<{$fieldHtml}>');
        [$before, $stored] = explode('|', $assigned, 2);
        self::assertSame('', $before);
        self::assertStringContainsString('<input type="text" name="title" value="hi"', $stored);
        self::assertStringNotContainsString('assign=', $stored);

        $smarty->assign('quoted', 'a"b');
        $direct = $smarty->fetch('string:<{form_input name="title" value=$quoted}>');
        $assigned = $smarty->fetch('string:<{form_input name="title" value=$quoted assign="fieldHtml"}><{$fieldHtml}>');
        self::assertStringContainsString('value="a&quot;b"', $direct);
        self::assertSame($direct, $assigned);
    }

    #[Test]
    public function formOpenIgnoresTokenOptionAndAlwaysAddsCsrfTokenOnSameOriginPost(): void
    {
        $smarty = $this->makeSmarty();
        $out = $smarty->fetch('string:<{form_open action="save.php" method="post" token=false}>');

        self::assertStringContainsString('name="XOOPS_TOKEN_REQUEST"', $out);
        self::assertStringNotContainsString('token=', $out);
    }

    #[Test]
    public function csrfTokensSupportValidNamesFailClosedOnInvalidNamesAndHaveNoReuse(): void
    {
        $security = new class extends \XoopsSecurity {
            public int $calls = 0;
            /** @var list<string> */
            public array $checkedNames = [];

            public function getTokenHTML($name = 'XOOPS_TOKEN')
            {
                ++$this->calls;
                return '<input type="hidden" name="' . $name . '_REQUEST" value="tok_' . $this->calls . '">';
            }

            public function check($clearIfValid = true, $token = false, $name = 'XOOPS_TOKEN')
            {
                $this->checkedNames[] = (string) $name;
                return $name === 'valid_form_1';
            }
        };

        $smarty = $this->makeSmarty(null, [], $security);

        $first = $smarty->fetch('string:<{generate_csrf_token name="valid_form_1" reuse=true}>');
        $second = $smarty->fetch('string:<{generate_csrf_token name="valid_form_1" reuse=true}>');
        self::assertStringContainsString('name="valid_form_1_REQUEST" value="tok_1"', $first);
        self::assertStringContainsString('name="valid_form_1_REQUEST" value="tok_2"', $second);
        self::assertNotSame($first, $second);

        self::assertSame('', $smarty->fetch('string:<{generate_csrf_token name="invalid-name"}>'));
        self::assertSame('1', $smarty->fetch('string:<{validate_csrf_token name="valid_form_1"}>'));
        self::assertSame('', $smarty->fetch('string:<{validate_csrf_token name="invalid-name"}>'));
        self::assertSame(['valid_form_1'], $security->checkedNames);
    }

    #[Test]
    public function missingAvatarClearsPreviousAssignment(): void
    {
        $smarty = $this->makeSmarty();
        $source = 'string:<{xo_avatar email="user@example.com" gravatar=true assign="picture"}>'
            . '[<{$picture}>]<{xo_avatar assign="picture"}>[<{$picture}>]';

        $expected = $smarty->fetch('string:<{xo_avatar email="user@example.com" gravatar=true}>');
        self::assertStringContainsString('<img src="https://www.gravatar.com/avatar/', $expected);
        self::assertSame('[' . $expected . '][]', $smarty->fetch($source));
    }

    #[Test]
    public function xoAvatarGravatarIsOptInOnly(): void
    {
        $smarty = $this->makeSmarty();

        self::assertSame('', $smarty->fetch('string:<{xo_avatar email="user@example.com"}>'));
        self::assertSame('', $smarty->fetch('string:<{xo_avatar email="user@example.com" gravatar="false"}>'));

        $optIn = $smarty->fetch('string:<{xo_avatar email="user@example.com" gravatar=true size=48}>');
        self::assertStringContainsString('https://www.gravatar.com/avatar/', $optIn);
        self::assertStringContainsString('s=48', $optIn);
    }
}
