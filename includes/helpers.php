<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $msg = (string)$_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function post_string(string $key, int $maxLen = 5000): string
{
    $value = trim((string)($_POST[$key] ?? ''));
    if (mb_strlen($value) > $maxLen) {
        $value = mb_substr($value, 0, $maxLen);
    }
    return $value;
}

function post_int(string $key, int $default = 0): int
{
    $raw = $_POST[$key] ?? null;
    if ($raw === null || $raw === '') {
        return $default;
    }
    return (int)$raw;
}

function get_string(string $key, int $maxLen = 500): string
{
    $value = trim((string)($_GET[$key] ?? ''));
    if (mb_strlen($value) > $maxLen) {
        $value = mb_substr($value, 0, $maxLen);
    }
    return $value;
}

function get_int(string $key, int $default = 0): int
{
    $raw = $_GET[$key] ?? null;
    if ($raw === null || $raw === '') {
        return $default;
    }
    return (int)$raw;
}

function url_for(string $path): string
{
    $path = ltrim($path, '/');
    if (defined('BASE_URL') && constant('BASE_URL') !== '') {
        $basePath = parse_url((string)constant('BASE_URL'), PHP_URL_PATH) ?: '';
        $basePath = rtrim($basePath, '/');
        $prefix = '/' . trim($basePath, '/');
        if ($prefix === '/') {
            return '/' . $path;
        }
        return $prefix . '/' . $path;
    }

    // Fallback: return an absolute path from web root
    return '/' . $path;
}

function slugify(string $value): string
{
    $value = trim(mb_strtolower($value));
    $value = preg_replace('/[^a-z0-9]+/u', '-', $value) ?? '';
    $value = trim($value, '-');
    return $value !== '' ? $value : 'item';
}

function ensure_dir(string $absoluteDir): void
{
    if (!is_dir($absoluteDir)) {
        mkdir($absoluteDir, 0755, true);
    }
}

function starts_with(string $haystack, string $needle): bool
{
    if ($needle === '') {
        return true;
    }

    return strncmp($haystack, $needle, strlen($needle)) === 0;
}

function upload_images(string $inputName, string $relativeTargetDir, int $maxFiles = 8): array
{
    if (!isset($_FILES[$inputName])) {
        return [];
    }

    $files = $_FILES[$inputName];
    if (!is_array($files['name'] ?? null)) {
        return [];
    }

    $projectRoot = dirname(__DIR__);
    $relativeTargetDir = trim($relativeTargetDir, '/\\');
    $absoluteTargetDir = $projectRoot . DIRECTORY_SEPARATOR . $relativeTargetDir;
    ensure_dir($absoluteTargetDir);

    $saved = [];
    $count = min(count($files['name']), $maxFiles);

    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }

        $tmp = (string)$files['tmp_name'][$i];
        $info = @getimagesize($tmp);
        if ($info === false) {
            continue;
        }

        $mime = (string)($info['mime'] ?? '');
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => '',
        };

        if ($ext === '') {
            continue;
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $absolutePath = $absoluteTargetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmp, $absolutePath)) {
            continue;
        }

        $saved[] = str_replace('\\', '/', $relativeTargetDir . '/' . $filename);
    }

    return $saved;
}
