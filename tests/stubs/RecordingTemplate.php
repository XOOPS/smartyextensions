<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Stubs;

/**
 * The part of a Smarty template the plugins use: assign(). Keeps every assigned value.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
final class RecordingTemplate
{
    /** @var array<string, mixed> */
    public array $assigned = [];

    public function assign(string $name, mixed $value): void
    {
        $this->assigned[$name] = $value;
    }
}
