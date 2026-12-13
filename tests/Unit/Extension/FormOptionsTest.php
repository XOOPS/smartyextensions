<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\FormExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * form_input stores its markup under a non-empty string assign name, form_open does not
 * print an onsubmit handler, and render_form_errors prints an error object's text only.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(FormExtension::class)]
final class FormOptionsTest extends TestCase
{
    #[Test]
    #[TestWith(['0', true])]
    #[TestWith(['field', true])]
    #[TestWith([7, false])]
    #[TestWith(['', false])]
    public function formInputAssignsOnlyToNonemptyStringNames(mixed $name, bool $assign): void
    {
        $form = new FormExtension();
        $template = new RecordingTemplate();
        $params = ['value' => 'A & B'];
        $html = $form->formInput($params, $template);
        self::assertSame($assign ? '' : $html, $form->formInput($params + ['assign' => $name], $template));
        self::assertSame($assign ? [$name => $html] : [], $template->assigned);
    }

    #[Test]
    public function formOpenIgnoresOnsubmit(): void
    {
        $html = (new FormExtension())->formOpen(['action' => '/x.php', 'onsubmit' => 'return check()'], new RecordingTemplate());

        self::assertSame('<form action="/x.php" method="post">', $html);
    }

    /**
     * An error object prints its __toString() text, alone or in a list, and never its
     * properties; an entry that is no scalar and has no text (an object, a nested list, null)
     * is left out, without a warning.
     */
    #[Test]
    public function renderFormErrorsPrintsAnObjectsTextAndSkipsEntriesWithoutText(): void
    {
        $message = new class ('Display <message>') implements \Stringable {
            public string $visible = 'PUBLIC-STATE';
            protected string $guarded = 'PROTECTED-STATE';
            private object $detail;

            public function __construct(private string $text)
            {
                $this->detail = new \stdClass();
            }

            public function __toString(): string
            {
                return $this->text;
            }
        };
        // Both text and a list: it prints its text once, not the entries it iterates.
        $textAndList = new class implements \Stringable, \IteratorAggregate {
            public function __toString(): string
            {
                return 'Whole message';
            }

            /** @return \ArrayIterator<int, string> */
            public function getIterator(): \ArrayIterator
            {
                return new \ArrayIterator(['PART-1', 'PART-2']);
            }
        };
        $warnings = [];
        set_error_handler(static function (int $level, string $text) use (&$warnings): bool {
            $warnings[] = $text;
            return true;
        });
        try {
            $html = (new FormExtension())->renderFormErrors(['errors' => [
                'name'  => $message,
                'email' => [$message, new \stdClass(), ['nested'], null, 'Required'],
                'age'   => new \stdClass(),
                'title' => $textAndList,
            ]], new RecordingTemplate());
        } finally {
            restore_error_handler();
        }

        self::assertSame(
            '<div class="alert alert-danger"><ul class="mb-0">'
            . '<li><strong>name:</strong> Display &lt;message&gt;</li>'
            . '<li><strong>email:</strong> Display &lt;message&gt;</li>'
            . '<li><strong>email:</strong> Required</li>'
            . '<li><strong>title:</strong> Whole message</li>'
            . '</ul></div>',
            $html,
        );
        self::assertSame([], $warnings);
    }
}
