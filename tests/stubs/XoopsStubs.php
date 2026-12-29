<?php

declare(strict_types=1);

/**
 * Minimal stubs for XOOPS classes used in tests.
 * Only loaded when the real XOOPS classes are not available (standalone test env).
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */

if (!class_exists('XoopsSecurity', false)) {
    class XoopsSecurity
    {
        // getTokenHTML(), check() and createToken() are untyped, matching the real
        // \XoopsSecurity (htdocs/class/xoopssecurity.php) — see project convention on
        // core-method override compatibility (widen/untype, never narrow).

        /**
         * @param string $name
         * @return string
         */
        public function getTokenHTML($name = 'XOOPS_TOKEN')
        {
            return '<input type="hidden" name="' . $name . '_REQUEST" value="test-token">';
        }

        /**
         * @param bool         $clearIfValid
         * @param string|false $token
         * @param string       $name
         * @return bool
         */
        public function check($clearIfValid = true, $token = false, $name = 'XOOPS_TOKEN')
        {
            return true;
        }

        public function createToken($timeout = 0, $name = 'XOOPS_TOKEN')
        {
            return 'test-token';
        }
    }
}

if (!class_exists('XoopsGroupPermHandler', false)) {
    class XoopsGroupPermHandler
    {
        // Untyped, matching the real \XoopsGroupPermHandler (htdocs/kernel/groupperm.php).

        /**
         * @param string                      $gperm_name
         * @param int                         $gperm_itemid
         * @param int|array<array-key, mixed> $gperm_groupid
         * @param int                         $gperm_modid
         * @param bool                        $trueifadmin
         * @return bool
         */
        public function checkRight($gperm_name, $gperm_itemid, $gperm_groupid, $gperm_modid = 1, $trueifadmin = true)
        {
            return false;
        }

        /**
         * @param string $gperm_name
         * @param int    $gperm_itemid
         * @param int    $gperm_modid
         * @return array<array-key, mixed>
         */
        public function getGroupIds($gperm_name, $gperm_itemid, $gperm_modid = 1)
        {
            return [];
        }
    }
}

if (!class_exists('XoopsLogger', false)) {
    class XoopsLogger
    {
        /**
         * The configured debug audience, read as the real XoopsLogger::debugLevel() does
         * (htdocs/class/logger/xoopslogger.php): 0 everyone, 1 members, anything else 2.
         */
        public static function debugLevel(): int
        {
            $config = $GLOBALS['xoopsConfig'] ?? null;
            $raw = \is_array($config) ? ($config['debugLevel'] ?? null) : null;

            return match ($raw) {
                0, '0' => 0,
                1, '1' => 1,
                default => 2,
            };
        }
    }
}

if (!class_exists('XoopsUser', false)) {
    class XoopsUser
    {
        /** @var array<string, mixed> */
        private array $vars = [];

        /** @param array<string, mixed> $vars */
        public function __construct(array $vars = [])
        {
            $this->vars = $vars;
        }

        public function getVar(string $key, string $format = 's'): mixed
        {
            return $this->vars[$key] ?? null;
        }

        /** Like the core: the name is escaped. */
        public static function getUnameFromId(int $userid, int $usereal = 0, bool $linked = false): string
        {
            $name = [2 => 'Laura', 3 => 'Tom &amp; Ana'][$userid] ?? null;
            if ($name === null) {
                return 'Guest';
            }

            return $linked ? '<a href="/userinfo.php?uid=' . $userid . '">' . $name . '</a>' : $name;
        }

        public function isAdmin(int $moduleId = 0): bool
        {
            return false;
        }

        /** @return list<int|string> */
        public function getGroups(): array
        {
            return [];
        }
    }
}

if (!class_exists('XoopsModule', false)) {
    class XoopsModule
    {
        /** @var array<string, mixed> */
        private array $vars = [];

        /** @param array<string, mixed> $vars */
        public function __construct(array $vars = [])
        {
            $this->vars = $vars;
        }

        public static function getByDirname(string $dirname): ?self
        {
            return null;
        }

        public function getVar(string $key, string $format = 's'): mixed
        {
            return $this->vars[$key] ?? null;
        }

        /**
         * @return array<array-key, mixed> the 'adminmenu' value given to the constructor, or, with an
         *     'adminmenu_file', the $adminmenu that this file sets, as core's loadAdminMenu() includes it
         */
        public function getAdminMenu(): array
        {
            $file = $this->vars['adminmenu_file'] ?? null;
            if (\is_string($file)) {
                $adminmenu = [];
                include $file;

                return $adminmenu;
            }
            $menu = $this->vars['adminmenu'] ?? [];

            return \is_array($menu) ? $menu : [];
        }
    }
}

if (!class_exists('XoopsPreload', false)) {
    class XoopsPreload
    {
        /** @var list<array{name: string, args: array<array-key, mixed>}> events triggered since the last reset */
        public static array $events = [];

        public static bool $throw = false;

        private static ?self $instance = null;

        public static function getInstance(): self
        {
            return self::$instance ??= new self();
        }

        /**
         * @param array<array-key, mixed> $args
         */
        public function triggerEvent(string $eventName, array $args = []): void
        {
            if (self::$throw) {
                throw new \RuntimeException('listener failed');
            }
            self::$events[] = ['name' => $eventName, 'args' => $args];
        }
    }
}

if (!function_exists('xoops_loadLanguage')) {
    /**
     * Records the call as "<domain>/<name>" in $GLOBALS['xoopsTestLanguageLoads'], then, like core,
     * includes <root>/modules/<domain>/language/english/<name>.php once, where <root> is
     * $GLOBALS['xoopsTestRootPath']. Without that root it loads nothing.
     */
    function xoops_loadLanguage(string $name, string $domain = '', ?string $language = null): mixed
    {
        $GLOBALS['xoopsTestLanguageLoads'][] = $domain . '/' . $name;
        $root = $GLOBALS['xoopsTestRootPath'] ?? null;
        $file = \is_string($root) ? $root . '/modules/' . $domain . '/language/english/' . $name . '.php' : '';

        return $file !== '' && \is_file($file) ? include_once $file : false;
    }
}

if (!function_exists('xoops_getHandler')) {
    /**
     * @return object{getUser?: callable, getByUser?: callable, getByDirname?: callable}
     */
    function xoops_getHandler(string $name): object
    {
        return new class {
            public function getUser(int $uid): ?XoopsUser
            {
                return null;
            }

            /** @return list<object> */
            public function getByUser(int $uid): array
            {
                return [];
            }

            /** A test registers a module as $GLOBALS['xoopsTestModules'][$dirname]. */
            public function getByDirname(string $dirname): ?XoopsModule
            {
                $module = $GLOBALS['xoopsTestModules'][$dirname] ?? null;

                return $module instanceof XoopsModule ? $module : null;
            }
        };
    }
}
