<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\NavigationExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * The alert's dismissible flag and close label, render_pagination's handling of keep and its
 * link text, and breadcrumb labels that arrive escaped.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(NavigationExtension::class)]
final class NavigationOptionsTest extends TestCase
{
    /** @var array<mixed> */
    private array $savedGet = [];

    protected function setUp(): void
    {
        $this->savedGet = $_GET;
    }

    protected function tearDown(): void
    {
        $_GET = $this->savedGet;
    }

    #[Test]
    #[TestWith(['yes', '', 'Close'])]
    #[TestWith([true, '0', '0'])]
    #[TestWith([true, 'A & B', 'A &amp; B'])]
    #[TestWith(['false', '', null])]
    public function alertUsesTheBooleanFlagAndAccessibleLabel(mixed $flag, string $label, ?string $expected): void
    {
        $html = (new NavigationExtension())->renderAlert([
            'message' => 'Saved', 'dismissible' => $flag, 'closeLabel' => $label,
        ], new RecordingTemplate());
        if ($expected === null) {
            self::assertStringNotContainsString('<button', $html);
        } else {
            self::assertStringContainsString('aria-label="' . $expected . '"', $html);
        }
    }

    #[Test]
    public function paginationIgnoresKeepAndExpandsThePagePlaceholder(): void
    {
        $page = (new NavigationExtension())->renderPagination([
            'totalPages' => 2,
            'currentPage' => 1,
            'urlPattern' => '/news?p={page}#list',
            'keep' => ['p', 'q'],
            'query' => ['p' => 99, 'q' => 'a b'],
        ], new \stdClass());

        self::assertStringContainsString('/news?p=2#list', $page);
    }

    #[Test]
    public function paginationIgnoresKeep(): void
    {
        $_GET = ['q' => 'term'];
        $html = (new NavigationExtension())->renderPagination(['totalPages' => 2, 'currentPage' => 1, 'keep' => 'q'], new RecordingTemplate());
        self::assertStringContainsString('href="?page=2"', $html);
        self::assertStringNotContainsString('q=term', $html);
    }

    /** render_pagination ignores keep, from the request or from a query parameter. */
    #[Test]
    public function renderPaginationIgnoresKeep(): void
    {
        $saved = $_GET;
        $_GET = ['q' => 'term'];
        try {
            $html = (new NavigationExtension())->renderPagination([
                'totalPages' => 2, 'currentPage' => 1, 'keep' => 'q', 'query' => ['q' => 'term'],
            ], new RecordingTemplate());
        } finally {
            $_GET = $saved;
        }

        self::assertStringContainsString('page=2', $html);
        self::assertStringNotContainsString('q=term', $html);
    }

    /** Only an empty string or no text at all gives the arrows; "0" is printed as written. */
    #[Test]
    #[TestWith(['0', '0', '0', '0'])]
    #[TestWith(['', '', '&laquo;', '&raquo;'])]
    #[TestWith([0, null, '&laquo;', '&raquo;'])]
    #[TestWith(['Back', 'On', 'Back', 'On'])]
    public function paginationPrintsTheLinkTextAsGiven(mixed $prev, mixed $next, string $prevHtml, string $nextHtml): void
    {
        $html = (new NavigationExtension())->renderPagination([
            'totalPages' => 3, 'currentPage' => 2, 'urlPattern' => '?p={page}', 'prevText' => $prev, 'nextText' => $next,
        ], new RecordingTemplate());

        self::assertStringContainsString('href="?p=1" aria-label="Previous">' . $prevHtml . '</a>', $html);
        self::assertStringContainsString('href="?p=3" aria-label="Next">' . $nextHtml . '</a>', $html);
    }

    #[Test]
    public function preEscapedBreadcrumbsKeepEntitiesOnlyInLabels(): void
    {
        $params = ['items' => [['link' => 'news?a=1&amp;b=2&c=3', 'title' => "A&amp;B \"'"]], 'linkLast' => true];
        $extension = new NavigationExtension();
        $href = '<a href="news?a=1&amp;amp;b=2&amp;c=3">';
        self::assertStringContainsString($href . 'A&amp;amp;B &quot;&#039;</a>', $extension->renderBreadcrumbs($params, new RecordingTemplate()));
        self::assertStringContainsString($href . 'A&amp;B &quot;&#039;</a>',
            $extension->renderBreadcrumbs($params + ['escapedLabels' => 'true'], new RecordingTemplate()));
    }
}
