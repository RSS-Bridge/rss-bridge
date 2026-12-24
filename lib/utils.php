<?php

// https://github.com/nette/utils/blob/master/src/Utils/Json.php
final class Json
{
    public static function encode($value, bool $pretty = true, bool $asciiSafe = false): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES;
        if (! $asciiSafe) {
            $flags |= JSON_UNESCAPED_UNICODE;
        }
        if ($pretty) {
            $flags |= JSON_PRETTY_PRINT;
        }
        return \json_encode($value, $flags);
    }

    public static function decode(string $json, bool $assoc = true): mixed
    {
        return \json_decode($json, $assoc, 512, JSON_THROW_ON_ERROR);
    }
}

/**
 * Get the home page url of rss-bridge e.g. 'https://example.com/' or 'https://example.com/bridge/'
 */
function get_home_page_url(): string
{
    $https = $_SERVER['HTTPS'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (($pos = strpos($uri, '?')) !== false) {
        $uri = substr($uri, 0, $pos);
    }
    $scheme = $https === 'on' ? 'https' : 'http';
    return "{$scheme}://{$host}{$uri}";
}

/**
 * Get the full current url e.g. 'http://example.com/?action=display&bridge=FooBridge'
 */
function get_current_url(): string
{
    $https = $_SERVER['HTTPS'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $scheme = $https === 'on' ? 'https' : 'http';
    return "{$scheme}://{$host}{$uri}";
}

function create_sane_exception_message(\Throwable $e): string
{
    $sanitizedMessage = sanitize_root($e->getMessage());
    $sanitizedFilepath = sanitize_root($e->getFile());
    return sprintf(
        '%s: %s in %s line %s',
        $e::class,
        $sanitizedMessage,
        $sanitizedFilepath,
        $e->getLine()
    );
}

/**
 * Returns e.g. https://github.com/RSS-Bridge/rss-bridge/blob/master/bridges/AO3Bridge.php#L8
 */
function render_github_url(string $file, int $line, string $revision = 'master'): string
{
    return sprintf('https://github.com/RSS-Bridge/rss-bridge/blob/%s/%s#L%s', $revision, $file, $line);
}

function trace_from_exception(\Throwable $e): array
{
    $frames = array_reverse($e->getTrace());
    $frames[] = [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ];
    $trace = [];
    foreach ($frames as $frame) {
        $trace[] = [
            'file'      => sanitize_root($frame['file'] ?? ''),
            'line'      => $frame['line'] ?? null,
            'class'     => $frame['class'] ?? null,
            'type'      => $frame['type'] ?? null,
            'function'  => $frame['function'] ?? null,
        ];
    }
    return $trace;
}

function trace_to_call_points(array $trace): array
{
    return array_map(frame_to_call_point(...), $trace);
}

/**
 * @param array<string, mixed> $frame
 */
function frame_to_call_point(array $frame): string
{
    if ($frame['class']) {
        return sprintf(
            '%s(%s): %s%s%s()',
            $frame['file'],
            $frame['line'],
            $frame['class'],
            $frame['type'],
            $frame['function'],
        );
    }
    if ($frame['function']) {
        return sprintf(
            '%s(%s): %s()',
            $frame['file'],
            $frame['line'],
            $frame['function'],
        );
    }
    return sprintf(
        '%s(%s)',
        $frame['file'],
        $frame['line'],
    );
}

/**
 * Trim path prefix for privacy/security reasons
 *
 * Example: "/home/davidsf/rss-bridge/index.php" => "index.php"
 */
function sanitize_root(string $filePath): string
{
    // Root folder of the project e.g. /home/satoshi/repos/rss-bridge
    $root = dirname(__DIR__);
    return _sanitize_path_name($filePath, $root);
}

function _sanitize_path_name(string $s, string $pathName): string
{
    // Remove all occurrences of $pathName in the string
    return str_replace(["{$pathName}/", $pathName], '', $s);
}

/**
 * This is buggy because strip_tags() removes a lot that isn't html
 */
function is_html(string $text): bool
{
    return strlen(strip_tags($text)) !== strlen($text);
}

/**
 * Remove characters that are not allowed in XML 1.0, not even when escaped.
 *
 * https://www.w3.org/TR/xml/#charsets
 */
function remove_invalid_xml_characters(string $xml): string
{
    // Control characters except tab, newline and carriage return, and the utf-8 bytes of U+FFFE and U+FFFF
    return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xEF\xBF[\xBE\xBF]/', '', $xml);
}

/**
 * Determines the MIME type from a URL/Path file extension.
 *
 * _Remarks_:
 *
 * * The built-in functions `mime_content_type` and `fileinfo` require fetching
 * remote contents.
 * * A caller can hint for a MIME type by appending `#.ext` to the URL (i.e. `#.image`).
 *
 * Based on https://stackoverflow.com/a/1147952
 *
 * @param string $url The URL or path to the file.
 * @return string The MIME type of the file.
 */
function parse_mime_type(string $url): string
{
    static $mime = null;

    if ($mime === null) {
        // Default values, overriden by /etc/mime.types when present
        $mime = [
            'jpg' => 'image/jpeg',
            'gif' => 'image/gif',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'image' => 'image/*',
            'mp3' => 'audio/mpeg',
        ];
        // if-check to avoid excessive php errors about open_basedir restriction (#4502)
        $open_basedir = ini_get('open_basedir');
        if (! $open_basedir) {
            // '@' is used to mute open_basedir warning, see issue #818
            if (@is_readable('/etc/mime.types')) {
                $file = fopen('/etc/mime.types', 'r');
                while (($line = fgets($file)) !== false) {
                    $line = trim(preg_replace('/#.*/', '', $line));
                    if (! $line) {
                        continue;
                    }
                    $parts = preg_split('/\s+/', $line);
                    if (count($parts) === 1) {
                        continue;
                    }
                    $type = array_shift($parts);
                    foreach ($parts as $part) {
                        $mime[$part] = $type;
                    }
                }
                fclose($file);
            }
        }
    }

    if (str_contains($url, '?')) {
        $url_temp = substr($url, 0, strpos($url, '?'));
        if (str_contains($url, '#')) {
            $anchor = substr($url, strpos($url, '#'));
            $url_temp .= $anchor;
        }
        $url = $url_temp;
    }

    $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
    if (! empty($mime[$ext])) {
        return $mime[$ext];
    }

    return 'application/octet-stream';
}

/**
 * https://stackoverflow.com/a/2510459
 */
function format_bytes(int $bytes, int $precision = 2): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];

    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= 1024 ** $pow;

    return round($bytes, $precision) . ' ' . $units[$pow];
}

function now(): \DateTimeImmutable
{
    return new \DateTimeImmutable();
}

function create_random_string(int $bytes = 16): string
{
    return bin2hex(openssl_random_pseudo_bytes($bytes));
}

/**
 * Mostly thrown by bridges to indicate user failure
 *
 * Will only be logged as debug log record
 */
final class ClientException extends \Exception
{
}

/**
 * @return never
 */
function throwClientException(string $message = ''): void
{
    throw new ClientException($message, 400);
}

/**
 * @return never
 */
function throwServerException(string $message = ''): void
{
    throw new \Exception($message, 500);
}

/**
 * @return never
 */
function throwRateLimitException(string $message = ''): void
{
    throw new RateLimitException($message);
}

/**
 * @deprecated Use throwClientException() instead
 */
function returnClientError(string $message = ''): void
{
    throw new \Exception($message);
}

/**
 * @deprecated Use throwServerException() instead
 */
function returnServerError(string $message = ''): void
{
    throw new \Exception($message);
}
