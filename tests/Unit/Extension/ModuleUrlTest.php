<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\XoopsCoreExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * xo_module_url takes a module dirname only ([A-Za-z0-9_-]) and a path whose part before the
 * query or fragment, taken as written after its leading slashes, holds only ASCII letters,
 * digits, ".", "_", "~", "-" and "/", with no "." or ".." segment and no empty segment except
 * one trailing slash, and whose query or fragment holds no literal control character or
 * backslash. A query key given both in path= and in params= appears once, with the params=
 * value.
 *
 * Each test runs in its own process, which defines XOOPS_URL; the other tests of the suite
 * run without it.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(XoopsCoreExtension::class)]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ModuleUrlTest extends TestCase
{
    protected function setUp(): void
    {
        if (!\defined('XOOPS_URL')) {
            \define('XOOPS_URL', 'https://example.com');
        }
    }

    private static function url(array $params): string
    {
        return (new XoopsCoreExtension())->xoModuleUrl($params, new RecordingTemplate());
    }

    private static function base(): string
    {
        return rtrim(XOOPS_URL, '/');
    }

    #[Test]
    public function aModuleUrlIsBuiltAsBefore(): void
    {
        self::assertSame(self::base() . '/modules/news', self::url(['module' => 'news']));
        self::assertSame(self::base() . '/modules/news/article.php', self::url(['module' => 'news', 'path' => '/article.php']));
        self::assertSame(self::base() . '/modules/news/article.php?id=5', self::url(['module' => 'news', 'path' => 'article.php', 'params' => ['id' => 5]]));
        // The tag output is HTML-escaped; assign= stores the raw URL.
        self::assertSame(self::base() . '/modules/news/index.php?op=list&amp;page=2#top', self::url(['module' => 'news', 'path' => 'index.php?op=list#top', 'params' => ['page' => 2]]));
        self::assertSame(self::base() . '/modules/my_mod-2/index.php?q=a%20b', self::url(['module' => 'my_mod-2', 'path' => 'index.php', 'params' => ['q' => 'a b']]));
    }

    #[Test]
    public function aPathQueryWithoutParamsIsKeptAsWritten(): void
    {
        self::assertSame(self::base() . '/modules/news/index.php?op=list&amp;op=x', self::url(['module' => 'news', 'path' => 'index.php?op=list&op=x']));
    }

    /**
     * Compares the parsed query, not the URL string, so the order of the parameters does not
     * matter. Gives the part before "?" and the query's key=value pairs, sorted; a key that
     * appears twice stays as two pairs.
     *
     * @return array{string, list<string>}
     */
    private static function parsed(string $url): array
    {
        $parts = explode('?', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 2);
        $pairs = isset($parts[1]) && $parts[1] !== '' ? explode('&', $parts[1]) : [];
        sort($pairs, SORT_STRING);

        return [$parts[0], $pairs];
    }

    #[Test]
    public function aDuplicateKeyTakesTheParamsValue(): void
    {
        self::assertSame([self::base() . '/modules/news/index.php', ['id=3', 'op=edit']], self::parsed(self::url(['module' => 'news', 'path' => 'index.php?op=list&id=3', 'params' => ['op' => 'edit']])));
        self::assertSame([self::base() . '/modules/news/index.php', ['op=edit']], self::parsed(self::url(['module' => 'news', 'path' => 'index.php?op=list', 'params' => ['op' => 'edit']])));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function badModuleProvider(): array
    {
        return [
            'empty'      => [''],
            'traversal'  => ['../admin'],
            'slash'      => ['news/../system'],
            'query'      => ['news?x=1'],
            'newline'    => ["news\n"],
            'space'      => ['my news'],
            'markup'     => ['"><script>'],
            'array'      => [['news']],
            'omitted'    => [null],
        ];
    }

    #[Test]
    #[DataProvider('badModuleProvider')]
    public function anInvalidModuleGivesNoUrl(mixed $module): void
    {
        $params = null === $module ? [] : ['module' => $module];
        self::assertSame('', self::url($params + ['path' => 'index.php']));
        $tpl = new RecordingTemplate();
        self::assertSame('', (new XoopsCoreExtension())->xoModuleUrl($params + ['assign' => 'u'], $tpl));
        self::assertSame('', $tpl->assigned['u']);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function badPathProvider(): array
    {
        return [
            'array'           => [[]],
            'object'          => [new \stdClass()],
            'integer'         => [123],
            'parent'          => ['../../admin/x.php'],
            'inner parent'    => ['sub/../../system/admin.php'],
            'parent last'     => ['sub/..'],
            'parent at query' => ['sub/..?op=x'],
            'encoded parent'  => ['%2E%2e/admin.php'],
            'half encoded'    => ['.%2e/admin.php'],
            'backslash'       => ['sub\\..\\admin.php'],
            'scheme'          => ['javascript:alert(1)'],
            'url'             => ['https://evil.example/x.php'],
            'slashes and url' => ['//https://evil.example/'],
            // A browser drops tab, LF and CR inside a URL, so ".<tab>./" resolves as "../".
            'tab in parent'      => [".\t./index.php"],
            'newline in parent'  => [".\n./index.php"],
            'return in parent'   => [".\r./index.php"],
            'nul'                => ["\x00../x.php"],
            'delete'             => ["a\x7F/x.php"],
            'next line U+0085'   => ["a\u{85}b/x.php"],
            'control in query'   => ["x.php?a=1\nb"],
            'fragment control'   => ["report.php#a\nb"],
            'backslash in query' => ['report.php?q=a\\b'],
            // A browser strips a literal space at the very end of a URL before it resolves "..";
            // the other spaces, written or encoded, are refused because the path may not hold them.
            'trailing space'     => ['.. '],
            'encoded trailing'   => ['..%20'],
            'space before query' => ['sub/.. ?op=x'],
            'leading space'      => [' ../x.php'],
            'encoded leading'    => ['%20../x.php'],
            // A server may decode %2e, %2f and %5c before it resolves the path.
            'encoded slash'      => ['..%2fadmin.php'],
            'inner encoded'      => ['sub/..%2F..%2Fadmin.php'],
            'all encoded'        => ['%2e%2e%2fadmin.php'],
            'encoded backslash'  => ['..%5cadmin.php'],
            'lone encoded bs'    => ['a%5Cb.php'],
            'twice encoded dots' => ['%252e%252e/admin.php'],
            'twice encoded /'    => ['..%252fadmin.php'],
            'twice encoded bs'   => ['a%255cb.php'],
            // Before the query or fragment only ASCII letters, digits, ".", "_", "~", "-" and "/".
            'space inside'       => ['my page.php'],
            'encoded space'      => ['sub/my%20page.php'],
            'encoded slash only' => ['sub%2fpage.php'],
            'encoded dot only'   => ['a%2eb.php'],
            'encoded dot seg'    => ['%2e/x.php'],
            'non-ASCII'          => ["caf\u{E9}.php"],
            'colon'              => ['a:b.php'],
            'plus'               => ['a+b.php'],
            'at sign'            => ['a@b.php'],
            'semicolon'          => ['a;b.php'],
            'quote'              => ['a"b.php'],
            // No "." or ".." segment, and no empty segment except one trailing slash.
            'dot segment'        => ['./x.php'],
            'inner dot'          => ['sub/./x.php'],
            'dot last'           => ['sub/.'],
            'dot alone'          => ['.'],
            'parent alone'       => ['..'],
            'empty segment'      => ['sub//x.php'],
            'two trailing'       => ['admin//'],
            'dot then query'     => ['.?op=x'],
        ];
    }

    #[Test]
    #[DataProvider('badPathProvider')]
    public function aRefusedPathGivesNoUrl(mixed $path): void
    {
        self::assertSame('', self::url(['module' => 'news', 'path' => $path, 'params' => ['id' => 5]]));
        $tpl = new RecordingTemplate();
        self::assertSame('', (new XoopsCoreExtension())->xoModuleUrl(['module' => 'news', 'path' => $path, 'assign' => 'u'], $tpl));
        self::assertSame('', $tpl->assigned['u']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function goodPathProvider(): array
    {
        return [
            'file'                => ['index.php', '/index.php'],
            'admin file'          => ['admin/index.php', '/admin/index.php'],
            'nested'              => ['sub/dir/page-2_b~c.v1.php', '/sub/dir/page-2_b~c.v1.php'],
            'trailing slash'      => ['admin/', '/admin/'],
            'query'               => ['index.php?op=list&id=3', '/index.php?op=list&id=3'],
            'fragment'            => ['index.php#top', '/index.php#top'],
            'query and fragment'  => ['index.php?op=list#top', '/index.php?op=list#top'],
            'dots in a name'      => ['a..b/x.php', '/a..b/x.php'],
            'leading slash'       => ['/article.php', '/article.php'],
            'leading slashes'     => ['//article.php', '/article.php'],
            'only a slash'        => ['/', ''],
            'only a query'        => ['?op=x', '/?op=x'],
            'only a fragment'     => ['#top', '/#top'],
            'dots in the query'   => ['x.php?next=../y&t=10:30', '/x.php?next=../y&t=10:30'],
            'dots in a fragment'  => ['x.php#../top', '/x.php#../top'],
            // The query and fragment are not decoded, and may hold a space or an encoded control.
            'encoded query'       => ['x.php?next=%2e%2e%2fy&b=%5c&c=%252e&t=%09', '/x.php?next=%2e%2e%2fy&b=%5c&c=%252e&t=%09'],
            'space in query'      => ['x.php?q=a b ', '/x.php?q=a b '],
            'space in fragment'   => ['x.php#a ', '/x.php#a '],
        ];
    }

    /** The tag prints the URL HTML-escaped; assign= stores it raw. */
    #[Test]
    #[DataProvider('goodPathProvider')]
    public function anOrdinaryPathStays(string $path, string $suffix): void
    {
        $url = self::base() . '/modules/news' . $suffix;
        self::assertSame(htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), self::url(['module' => 'news', 'path' => $path]));
        $tpl = new RecordingTemplate();
        self::assertSame('', (new XoopsCoreExtension())->xoModuleUrl(['module' => 'news', 'path' => $path, 'assign' => 'u'], $tpl));
        self::assertSame($url, $tpl->assigned['u']);
    }

    #[Test]
    public function assignStoresTheUrl(): void
    {
        $tpl = new RecordingTemplate();
        self::assertSame('', (new XoopsCoreExtension())->xoModuleUrl(['module' => 'news', 'assign' => 'u'], $tpl));
        self::assertSame(self::base() . '/modules/news', $tpl->assigned['u']);
    }

    #[Test]
    public function moduleUrlReplacesKeysInPlaceAndPreservesUnrelatedBytes(): void
    {
        $url = (new XoopsCoreExtension())->xoModuleUrl([
            'module' => 'news',
            'path' => 'index.php?a=1&keep=first&keep=a+b&a=2&v%2Ex=A%2fB#top',
            'params' => ['a' => 'x y', 'next' => 0],
        ], new \stdClass());

        self::assertStringEndsWith('/news/index.php?a=x%20y&amp;keep=first&amp;keep=a+b&amp;v%2Ex=A%2fB&amp;next=0#top', $url);
    }

    /** A key the path repeats and params does not set keeps both of its pairs. */
    #[Test]
    public function moduleUrlKeepsUntouchedRepeatedPairs(): void
    {
        $url = (new XoopsCoreExtension())->xoModuleUrl([
            'module' => 'news',
            'path' => 'index.php?a=1&keep=first&keep=a+b&a=2#top',
            'params' => ['a' => 'x y'],
        ], new \stdClass());

        self::assertStringEndsWith('/news/index.php?a=x%20y&amp;keep=first&amp;keep=a+b#top', $url);
    }

    #[Test]
    public function replacingRepeatedKeysPreservesUntouchedPairsAndAppendOrder(): void
    {
        $tpl = new RecordingTemplate();
        $result = (new XoopsCoreExtension())->xoModuleUrl([
            'module' => 'news', 'path' => 'page?keep=a+b&set=old&keep=a%20b&set=older#end',
            'params' => ['z' => 'added first', 'set' => 'new value', 'a' => 'added last'], 'assign' => 'url',
        ], $tpl);
        self::assertSame('', $result);
        self::assertSame(rtrim(XOOPS_URL, '/') . '/modules/news/page?keep=a+b&set=new%20value&keep=a%20b&z=added%20first&a=added%20last#end',
            $tpl->assigned['url']);
    }

    #[Test]
    public function encodedBracketKeyIsReplacedOnceOrRemoved(): void
    {
        $tpl = new RecordingTemplate();
        (new XoopsCoreExtension())->xoModuleUrl([
            'module' => 'news', 'path' => 'page?a%5Bx%5D=old&a[y]=keep&a[x]=again', 'params' => ['a[x]' => 'new'], 'assign' => 'url',
        ], $tpl);
        self::assertSame(rtrim(XOOPS_URL, '/') . '/modules/news/page?a%5Bx%5D=new&a[y]=keep', $tpl->assigned['url']);

        (new XoopsCoreExtension())->xoModuleUrl([
            'module' => 'news', 'path' => 'page?a%5Bx%5D=old&a[y]=keep', 'params' => ['a[x]' => null], 'assign' => 'url',
        ], $tpl);
        self::assertSame(rtrim(XOOPS_URL, '/') . '/modules/news/page?a[y]=keep', $tpl->assigned['url']);
    }
}
