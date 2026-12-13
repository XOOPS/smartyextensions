<?php

declare(strict_types=1);

namespace Xoops\SmartyExtensions\Test\Unit\Extension;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xoops\SmartyExtensions\Extension\DataExtension;
use Xoops\SmartyExtensions\Test\Stubs\RecordingTemplate;

/**
 * base64_encode_file reads only asset files below the site root, applies its byte limit
 * before encoding, and reads at most one byte beyond that limit.
 *
 * The site root is a temporary folder given as the document root; the test leaves nothing
 * behind in it.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
#[CoversClass(DataExtension::class)]
final class Base64EncodeFileTest extends TestCase
{
    private const BLANK_GIF = 'R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==';

    private string $root = '';

    private mixed $savedDocumentRoot = null;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'se-docroot-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($this->root . '/uploads', 0700, true));
        self::assertTrue(mkdir($this->root . '/images', 0700));
        file_put_contents($this->root . '/images/blank.gif', base64_decode(self::BLANK_GIF, true));
        $this->savedDocumentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
        $_SERVER['DOCUMENT_ROOT'] = $this->root;
    }

    protected function tearDown(): void
    {
        if ($this->savedDocumentRoot === null) {
            unset($_SERVER['DOCUMENT_ROOT']);
        } else {
            $_SERVER['DOCUMENT_ROOT'] = $this->savedDocumentRoot;
        }
        self::removeTree($this->root);
        self::assertDirectoryDoesNotExist($this->root);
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

    #[Test]
    public function base64FileLimitIsAppliedBeforeEncoding(): void
    {
        $extension = new DataExtension();
        $file = $this->root . '/images/blank.gif';
        $raw = (string) file_get_contents($file);
        $template = new \stdClass();
        self::assertSame(base64_encode($raw), $extension->base64EncodeFile(['path' => $file, 'maxBytes' => strlen($raw)], $template));
        set_error_handler(static fn (): bool => true, E_USER_WARNING);
        try {
            self::assertSame('', $extension->base64EncodeFile(['path' => $file, 'maxBytes' => strlen($raw) - 1], $template));
        } finally {
            restore_error_handler();
        }
    }

    #[Test]
    public function invalidBase64FileLimitsUseTheDefault(): void
    {
        $file = $this->root . '/uploads/' . bin2hex(random_bytes(8)) . '.css';
        $extension = new DataExtension();
        $template = new \stdClass();
        $warnings = [];
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = [$level, $message];
            return true;
        });
        try {
            $raw = str_repeat('a', 2097152);
            file_put_contents($file, $raw);
            $expected = base64_encode($raw);
            foreach ([['5'], 0, -1, 'abc', '1.5', true, 1.0, null] as $invalid) {
                self::assertSame($expected, $extension->base64EncodeFile(['path' => $file, 'maxBytes' => $invalid], $template));
            }
            self::assertSame([], $warnings);
            file_put_contents($file, 'a', FILE_APPEND);
            foreach ([[], ['maxBytes' => strlen($raw)], ['maxBytes' => ['5']], ['maxBytes' => null]] as $params) {
                $warnings = [];
                self::assertSame('', $extension->base64EncodeFile(['path' => $file] + $params, $template));
                self::assertSame([[E_USER_WARNING, 'base64_encode_file exceeded maxBytes.']], $warnings);
            }
        } finally {
            restore_error_handler();
            unlink($file);
        }
    }

    /** Only image, PDF, CSS, JavaScript and font files are encoded. */
    #[Test]
    public function base64EncodeFileReadsOnlyTheAllowedFileTypes(): void
    {
        $dir = $this->root . '/uploads/b64_' . bin2hex(random_bytes(4));
        mkdir($dir, 0777, true);
        $files = [];
        try {
            foreach (['style.css', 'notes.txt', 'code.php'] as $name) {
                $files[$name] = $dir . '/' . $name;
                file_put_contents($files[$name], 'body{}');
            }
            $encode = static fn (string $path): string => (new DataExtension())->base64EncodeFile(['path' => $path], new RecordingTemplate());

            self::assertSame(base64_encode('body{}'), $encode($files['style.css']));
            self::assertSame('', $encode($files['notes.txt']));
            self::assertSame('', $encode($files['code.php']));
        } finally {
            array_map('unlink', $files);
            rmdir($dir);
        }
    }

    /**
     * A positive integer `maxBytes` is the limit, the largest one included: a file one byte
     * above the 2 MiB default is encoded with no warning, and nothing escapes into the template.
     * Without `maxBytes` the same file gives an empty result and a warning.
     */
    #[Test]
    public function base64EncodeFileTakesTheLargestMaxBytes(): void
    {
        $file = $this->root . '/uploads/b64_' . bin2hex(random_bytes(4)) . '.css';
        $body = '/*' . str_repeat('x', 2 * 1024 * 1024 - 3) . '*/';
        file_put_contents($file, $body);
        self::assertSame(2 * 1024 * 1024 + 1, filesize($file));
        $warnings = [];
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        });
        try {
            self::assertSame(base64_encode($body), (new DataExtension())->base64EncodeFile(['path' => $file, 'maxBytes' => PHP_INT_MAX], new RecordingTemplate()));
            self::assertSame([], $warnings);
            self::assertSame('', (new DataExtension())->base64EncodeFile(['path' => $file], new RecordingTemplate()));
            self::assertCount(1, $warnings);
        } finally {
            restore_error_handler();
            unlink($file);
        }
    }

    #[Test]
    public function base64EncodeFileSkipsHiddenAndPrivateFolders(): void
    {
        foreach (['.git/hidden.css', 'vendor/lib.css', 'xoops_data/cache.css', 'xoops_lib/lib.js', 'uploads/.hidden/a.css'] as $file) {
            $path = $this->root . '/' . $file;
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0700, true);
            }
            file_put_contents($path, 'body{}');
            self::assertSame('', (new DataExtension())->base64EncodeFile(['path' => $path], new RecordingTemplate()), $file);
        }
    }

    #[Test]
    public function assetReadsAtMostOneByteBeyondTheLimit(): void
    {
        $root = sys_get_temp_dir() . '/se-base64-read-' . bin2hex(random_bytes(8));
        if (!function_exists('proc_open') || !is_writable(sys_get_temp_dir()) || !mkdir($root, 0700)) {
            self::markTestSkipped('The read measurement requires a PHP child process and a writable temporary directory.');
        }
        try {
            $limit = 8205; // The final read crosses an 8 KiB chunk boundary.
            $process = proc_open([PHP_BINARY, '-n', '-d', 'disable_functions=fread',
                __DIR__ . '/fixtures/measure-base64-read.php', $root, (string) $limit], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
            if ($process === false) {
                self::markTestSkipped('Cannot start the isolated asset reader.');
            }
            $output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            self::assertSame(0, proc_close($process), $output);
            $samples = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
            foreach ([$limit - 1, $limit, $limit + 1, $limit * 3] as $size) {
                [$bytesRead, $result, $warnings] = $samples[$size];
                self::assertLessThanOrEqual($limit + 1, $bytesRead, "Input of $size bytes");
                if ($size <= $limit) {
                    self::assertSame($size, $bytesRead);
                    self::assertSame(base64_encode(str_repeat('s', $size)), $result);
                    self::assertSame([], $warnings);
                } else {
                    self::assertSame('', $result);
                    self::assertSame([[E_USER_WARNING, 'base64_encode_file exceeded maxBytes.']], $warnings);
                }
            }
        } finally {
            if (is_file($root . '/style.css')) {
                unlink($root . '/style.css');
            }
            rmdir($root);
        }
    }
}
