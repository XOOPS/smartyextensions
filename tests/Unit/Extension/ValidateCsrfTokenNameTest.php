<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\SecurityExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * validate_csrf_token name="…" checks the token of that name, the one
 * generate_csrf_token name="…" issued. It always checked XOOPS_TOKEN before.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(SecurityExtension::class)]
final class ValidateCsrfTokenNameTest extends TestCase
{
    /**
     * @param list<array{mixed, mixed, mixed}> $calls receives the arguments of every check() call:
     *                                              the clear flag, the token and the name
     */
    private function security(bool $result, array &$calls): \XoopsSecurity
    {
        $security = $this->createMock(\XoopsSecurity::class);
        $security->method('check')->willReturnCallback(
            static function ($clearIfValid = true, $token = false, $name = 'XOOPS_TOKEN') use ($result, &$calls): bool {
                $calls[] = [$clearIfValid, $token, $name];

                return $result;
            }
        );

        return $security;
    }

    #[Test]
    public function withoutANameTheDefaultTokenIsChecked(): void
    {
        $calls = [];
        $ext = new SecurityExtension($this->security(true, $calls));
        self::assertSame('1', $ext->validateCsrfToken([], new RecordingTemplate()));
        // A valid token is cleared, so it cannot be used twice; the token is read from the request.
        self::assertSame([[true, false, 'XOOPS_TOKEN']], $calls);
    }

    #[Test]
    public function aNamedTokenIsChecked(): void
    {
        $calls = [];
        $ext = new SecurityExtension($this->security(true, $calls));
        self::assertSame('1', $ext->validateCsrfToken(['name' => 'mailpasswd'], new RecordingTemplate()));
        self::assertSame([[true, false, 'mailpasswd']], $calls);
    }

    #[Test]
    public function aFailedCheckGivesEmptyAndAssignsFalse(): void
    {
        $calls = [];
        $ext = new SecurityExtension($this->security(false, $calls));
        self::assertSame('', $ext->validateCsrfToken(['name' => 'mailpasswd'], new RecordingTemplate()));
        $tpl = new RecordingTemplate();
        self::assertSame('', $ext->validateCsrfToken(['name' => 'mailpasswd', 'assign' => 'ok'], $tpl));
        self::assertFalse($tpl->assigned['ok']);
    }

    #[Test]
    public function anInvalidNameFailsWithoutACheck(): void
    {
        foreach (['', 'bad name', "x\n", 'a/b', str_repeat('a', 65), ['x'], 12] as $name) {
            $calls = [];
            $ext = new SecurityExtension($this->security(true, $calls));
            $tpl = new RecordingTemplate();
            self::assertSame('', $ext->validateCsrfToken(['name' => $name], $tpl));
            self::assertSame('', $ext->validateCsrfToken(['name' => $name, 'assign' => 'ok'], $tpl));
            self::assertFalse($tpl->assigned['ok']);
            self::assertSame([], $calls, 'no check for an invalid name');
        }
    }

    #[Test]
    public function withoutSecurityNothingIsValidated(): void
    {
        self::assertSame('', (new SecurityExtension())->validateCsrfToken(['name' => 'x'], new RecordingTemplate()));
    }
}
