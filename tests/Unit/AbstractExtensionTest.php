<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\AbstractExtension;

#[CoversClass(AbstractExtension::class)]
final class AbstractExtensionTest extends TestCase
{
    #[Test]
    public function defaultGettersReturnEmptyArrays(): void
    {
        $ext = new class extends AbstractExtension {};

        $this->assertSame([], $ext->getModifiers());
        $this->assertSame([], $ext->getFunctions());
        $this->assertSame([], $ext->getBlockHandlers());
    }

    #[Test]
    public function registerCallsRegisterPluginForEachType(): void
    {
        $ext = new class extends AbstractExtension {
            public function getModifiers(): array
            {
                return ['my_mod' => strtolower(...)];
            }
            public function getFunctions(): array
            {
                return ['my_func' => fn(array $p, object $t): string => 'ok'];
            }
            public function getBlockHandlers(): array
            {
                return ['my_block' => fn(array $p, ?string $c, object $t, bool &$r): string => ''];
            }
        };

        $smarty = new class {
            /** @var list<array{string, string, bool}> */
            public array $calls = [];
            public function registerPlugin(string $type, string $name, callable $callback, bool $cacheable = true): void
            {
                $this->calls[] = [$type, $name, $cacheable];
            }
        };

        $ext->register($smarty);

        // Functions and blocks are non-cacheable, matching Smarty5Adapter
        $this->assertSame([
            ['modifier', 'my_mod', true],
            ['function', 'my_func', false],
            ['block', 'my_block', false],
        ], $smarty->calls);
    }

    /** An extension that makes the protected helpers callable. */
    private static function helpers(): object
    {
        return new class extends AbstractExtension {
            public static function bool(mixed $value, bool $default = false): bool
            {
                return self::booleanParam($value, $default);
            }

            /** @param array<array-key, mixed> $params */
            public static function query(string $url, array $params): string
            {
                return self::appendQuery($url, $params);
            }

            public static function tokenName(string $name): bool
            {
                return self::isValidTokenName($name);
            }

            public static function debugAudience(): bool
            {
                return self::isDebugAudience();
            }
        };
    }

    #[Test]
    public function booleanParamReadsTheConventionalSpellings(): void
    {
        $h = self::helpers();
        foreach ([true, 1, '1', 'true', 'TRUE', 'yes', 'On'] as $value) {
            $this->assertTrue($h::bool($value), \var_export($value, true));
        }
        foreach ([false, 0, '0', 'false', 'No', 'off', ''] as $value) {
            $this->assertFalse($h::bool($value, true), \var_export($value, true));
        }
        foreach ([null, 'maybe', 2, ['1'], 1.0] as $value) {
            $this->assertFalse($h::bool($value), \var_export($value, true));
            $this->assertTrue($h::bool($value, true), \var_export($value, true));
        }
    }

    #[Test]
    public function appendQueryReplacesKeysInPlaceAndKeepsOtherPairs(): void
    {
        $h = self::helpers();
        $this->assertSame('/a?x=1&b=2#top', $h::query('/a?x=1#top', ['b' => 2]));
        $this->assertSame('/a?x=new&keep=a+b&y=1', $h::query('/a?x=old&keep=a+b&x=older', ['x' => 'new', 'y' => 1]));
        $this->assertSame('/a?q=a%20b', $h::query('/a', ['q' => 'a b']));
        $this->assertSame('/a', $h::query('/a', []));
    }

    #[Test]
    public function isValidTokenNameAcceptsUpTo64WordCharacters(): void
    {
        $h = self::helpers();
        $this->assertTrue($h::tokenName('XOOPS_TOKEN'));
        $this->assertTrue($h::tokenName(\str_repeat('a', 64)));
        foreach (['', 'bad name', "x\n", 'a-b', \str_repeat('a', 65)] as $name) {
            $this->assertFalse($h::tokenName($name), \var_export($name, true));
        }
    }

    #[Test]
    public function isDebugAudienceFollowsDebugModeAndTheLoggerLevel(): void
    {
        $h = self::helpers();
        $savedConfig = $GLOBALS['xoopsConfig'] ?? null;
        $savedUser = $GLOBALS['xoopsUser'] ?? null;
        try {
            $GLOBALS['xoopsUser'] = null;
            $GLOBALS['xoopsConfig'] = ['debug_mode' => 0, 'debugLevel' => 0];
            $this->assertFalse($h::debugAudience());
            $GLOBALS['xoopsConfig'] = ['debug_mode' => 2, 'debugLevel' => 0];
            $this->assertTrue($h::debugAudience());
            $GLOBALS['xoopsConfig']['debugLevel'] = 1;
            $this->assertFalse($h::debugAudience());
            $GLOBALS['xoopsUser'] = new \XoopsUser();
            $this->assertTrue($h::debugAudience());
            $GLOBALS['xoopsConfig']['debugLevel'] = 2;
            $this->assertFalse($h::debugAudience(), 'the member is no admin');
        } finally {
            $GLOBALS['xoopsConfig'] = $savedConfig;
            $GLOBALS['xoopsUser'] = $savedUser;
        }
    }
}
