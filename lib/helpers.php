<?php
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function redirect_to(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['auth']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        json_response(['ok' => false, 'error' => 'Not authenticated'], 401);
    }
}

function normalize_host(string $host): string
{
    $host = strtolower($host);
    $host = preg_replace('/:\\d+$/', '', $host);
    return $host ?? '';
}

function is_dashboard_host(string $host, array $config): bool
{
    if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') {
        return true;
    }

    $dashboardHost = strtolower(trim($config['dashboard_host'] ?? ''));
    $baseDomain = strtolower(trim($config['base_domain'] ?? ''));

    if ($dashboardHost === '' && $baseDomain !== '') {
        $dashboardHost = $baseDomain;
    }

    if ($dashboardHost !== '' && $host === $dashboardHost) {
        return true;
    }

    if ($baseDomain !== '' && $host === $baseDomain) {
        return true;
    }

    return false;
}

function extract_subdomain(string $host, array $config): ?string
{
    $baseDomain = strtolower(trim($config['base_domain'] ?? ''));
    if ($baseDomain === '') {
        return null;
    }

    if ($host === $baseDomain) {
        return null;
    }

    $suffix = '.' . $baseDomain;
    if (substr($host, -strlen($suffix)) !== $suffix) {
        return null;
    }

    $subdomain = substr($host, 0, -strlen($suffix));
    if ($subdomain === '' || $subdomain === 'www') {
        return null;
    }

    $subdomain = sanitize_subdomain($subdomain);
    return $subdomain;
}

function sanitize_subdomain(string $input): ?string
{
    $input = strtolower(trim($input));
    $input = preg_replace('/\\s+/', '-', $input);
    if ($input === '') {
        return null;
    }

    if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $input)) {
        return null;
    }

    return $input;
}

function clean_rel_path(string $path): string
{
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('#/+#', '/', $path);
    $segments = explode('/', $path);
    $safe = [];
    foreach ($segments as $seg) {
        if ($seg === '' || $seg === '.') {
            continue;
        }
        if ($seg === '..') {
            array_pop($safe);
            continue;
        }
        $safe[] = $seg;
    }
    return implode('/', $safe);
}

function format_bytes(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    $value = (float) $bytes;
    while ($value >= 1024 && $i < count($units) - 1) {
        $value /= 1024;
        $i++;
    }
    $precision = $i === 0 ? 0 : 1;
    return number_format($value, $precision) . ' ' . $units[$i];
}

function get_mime_type(string $file): string
{
    if (function_exists('mime_content_type')) {
        $type = mime_content_type($file);
        if ($type) {
            return $type;
        }
    }

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $map = [
        'html' => 'text/html',
        'htm' => 'text/html',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'txt' => 'text/plain',
        'webp' => 'image/webp',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
    ];

    return $map[$ext] ?? 'application/octet-stream';
}
