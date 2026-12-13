<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\XoopsCoreExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * xo_get_config removes secret settings at every depth, and template parameters cannot
 * change that filter.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(XoopsCoreExtension::class)]
final class ConfigSecretFilterTest extends TestCase
{
    private mixed $savedConfig = null;

    protected function setUp(): void
    {
        $this->savedConfig = $GLOBALS['xoopsConfig'] ?? null;
    }

    protected function tearDown(): void
    {
        $GLOBALS['xoopsConfig'] = $this->savedConfig;
    }

    #[Test]
    public function configAssignRemovesSecretsAtEveryDepth(): void
    {
        $previous = $GLOBALS['xoopsConfig'] ?? null;
        $GLOBALS['xoopsConfig'] = ['settings' => ['visible' => ['apiKey' => 'hidden', 'title' => 'News'], 'two_factor_state' => true]];
        $template = new class {
            public mixed $assigned;
            public function assign(string $name, mixed $value): void
            {
                $this->assigned = $value;
            }
        };
        try {
            (new XoopsCoreExtension())->xoGetConfig(['name' => 'settings', 'assign' => 'cfg'], $template);
            self::assertSame(['visible' => ['title' => 'News']], $template->assigned);
        } finally {
            $GLOBALS['xoopsConfig'] = $previous;
        }
    }

    #[Test]
    public function configSecretsAreRemovedAtEveryDepth(): void
    {
        $GLOBALS['xoopsConfig'] = [
            'settings' => ['visible' => ['apiKey' => 'x', 'title' => 'News'], 'two_factor_state' => true, 'smtpuser' => 'm'],
            'adminmail' => 'admin@example.org',
        ];
        $tpl = new RecordingTemplate();
        (new XoopsCoreExtension())->xoGetConfig(['name' => 'settings', 'assign' => 'cfg'], $tpl);
        self::assertSame(['visible' => ['title' => 'News']], $tpl->assigned['cfg']);
        self::assertSame('', (new XoopsCoreExtension())->xoGetConfig(['name' => 'adminmail'], new RecordingTemplate()));
    }

    /** adminmail, smtpuser and ldap_manager_dn never reach a template, at any depth. */
    #[Test]
    public function configNeverGivesTheAccountNames(): void
    {
        $saved = $GLOBALS['xoopsConfig'] ?? null;
        $GLOBALS['xoopsConfig'] = [
            'adminmail' => 'admin@example.org',
            'smtpuser' => 'mailer',
            'ldap_manager_dn' => 'cn=admin',
            'mail' => ['smtpuser' => 'mailer', 'ldap_manager_dn' => 'cn=admin', 'from' => 'site'],
        ];
        try {
            $ext = new XoopsCoreExtension();
            foreach (['adminmail', 'smtpuser', 'ldap_manager_dn'] as $name) {
                self::assertSame('', $ext->xoGetConfig(['name' => $name], new RecordingTemplate()), $name);
            }
            $tpl = new RecordingTemplate();
            $ext->xoGetConfig(['name' => 'mail', 'assign' => 'cfg'], $tpl);
            self::assertSame(['from' => 'site'], $tpl->assigned['cfg']);
        } finally {
            $GLOBALS['xoopsConfig'] = $saved;
        }
    }

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function templateParametersCannotReplaceTheConfigSecretFilter(): void
    {
        $GLOBALS['xoopsConfig'] = ['api_key' => 'fixture', 'group' => ['colour' => 'green', 'api_key' => 'fixture']];
        $params = ['publicConfigKeys' => ['api_key'], 'secretKeys' => [], 'deniedKeys' => []];
        $extension = new XoopsCoreExtension();
        $tpl = new RecordingTemplate();
        self::assertSame('', $extension->xoGetConfig(['name' => 'api_key'] + $params, $tpl));
        self::assertSame('', $extension->xoGetConfig(['name' => 'api_key', 'assign' => 'key'] + $params, $tpl));
        self::assertSame('', $extension->xoGetConfig(['name' => 'group', 'assign' => 'group'] + $params, $tpl));
        self::assertSame(['key' => null, 'group' => ['colour' => 'green']], $tpl->assigned);
    }
}
