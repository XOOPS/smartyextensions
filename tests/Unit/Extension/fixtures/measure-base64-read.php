<?php

/**
 * Measure the bytes read by base64_encode_file in a dedicated PHP process.
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */

declare(strict_types=1);

use Xoops\SmartyExtensions\Extension\DataExtension;

if (PHP_SAPI !== 'cli' || $argc !== 3 || function_exists('fread')) {
    exit(1);
}

require dirname(__DIR__, 4) . '/src/AbstractExtension.php';
require dirname(__DIR__, 4) . '/src/Extension/DataExtension.php';

define('XOOPS_ROOT_PATH', realpath($argv[1]));
$path = XOOPS_ROOT_PATH . DIRECTORY_SEPARATOR . 'style.css';
$bytesRead = 0;
// The child disables only fread. Delegate its regular-file reads to the native stream.
if (!function_exists('fread')) {
    function fread($stream, int $length): string|false
    {
        global $bytesRead;
        $data = stream_get_contents($stream, $length);
        if ($data !== false) {
            $bytesRead += strlen($data);
        }
        return $data;
    }
}

$limit = (int) $argv[2];
$extension = new DataExtension();
$params = ['path' => $path, 'maxBytes' => $limit];
$warnings = [];
set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
    $warnings[] = [$level, $message];
    return true;
}, E_USER_WARNING);
try {
    $samples = [];
    foreach ([$limit - 1, $limit, $limit + 1, $limit * 3] as $size) {
        if (file_put_contents($path, str_repeat('s', $size)) !== $size) {
            throw new RuntimeException('Could not write the asset fixture.');
        }
        $bytesRead = 0;
        $warnings = [];
        $result = $extension->base64EncodeFile($params, new stdClass());
        $samples[$size] = [$bytesRead, $result, $warnings];
    }
} finally {
    restore_error_handler();
}
echo json_encode($samples, JSON_THROW_ON_ERROR);
