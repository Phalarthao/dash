<?php
function load_sites(): array
{
    $raw = @file_get_contents(SITES_INDEX);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return [];
    }
    return $data;
}

function save_sites(array $sites): void
{
    $payload = json_encode($sites, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents(SITES_INDEX, $payload === false ? '{}' : $payload, LOCK_EX);
}

function site_dir(string $subdomain): string
{
    return SITES_DIR . '/' . $subdomain;
}

function ensure_site_registered(string $subdomain): array
{
    $sites = load_sites();
    if (!isset($sites[$subdomain])) {
        $sites[$subdomain] = [
            'subdomain' => $subdomain,
            'created_at' => date('Y-m-d H:i:s'),
            'views' => 0,
            'last_view_at' => null,
        ];
        save_sites($sites);
    }
    return $sites[$subdomain];
}

function create_site(string $subdomain): array
{
    $dir = site_dir($subdomain);
    if (is_dir($dir)) {
        return ['ok' => false, 'error' => 'Subdomain already exists'];
    }

    if (!mkdir($dir, 0755, true)) {
        return ['ok' => false, 'error' => 'Failed to create site directory'];
    }

    $sites = load_sites();
    $sites[$subdomain] = [
        'subdomain' => $subdomain,
        'created_at' => date('Y-m-d H:i:s'),
        'views' => 0,
        'last_view_at' => null,
    ];
    save_sites($sites);

    $indexPath = $dir . '/index.html';
    if (!file_exists($indexPath)) {
        $starter = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'
            . htmlspecialchars($subdomain, ENT_QUOTES, 'UTF-8')
            . '</title><style>body{font-family:Arial, sans-serif;background:#111;color:#eee;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}h1{font-weight:600}</style></head><body><h1>'
            . htmlspecialchars($subdomain, ENT_QUOTES, 'UTF-8')
            . ' is live</h1></body></html>';
        @file_put_contents($indexPath, $starter);
    }

    return ['ok' => true];
}

function increment_views(string $subdomain): void
{
    $sites = load_sites();
    if (!isset($sites[$subdomain])) {
        $sites[$subdomain] = [
            'subdomain' => $subdomain,
            'created_at' => date('Y-m-d H:i:s'),
            'views' => 0,
            'last_view_at' => null,
        ];
    }

    $sites[$subdomain]['views'] = (int) ($sites[$subdomain]['views'] ?? 0) + 1;
    $sites[$subdomain]['last_view_at'] = date('Y-m-d H:i:s');
    save_sites($sites);
}

function get_site_stats(string $subdomain): array
{
    $dir = site_dir($subdomain);
    $files = 0;
    $bytes = 0;
    if (is_dir($dir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files++;
                $bytes += $file->getSize();
            }
        }
    }

    return ['files' => $files, 'bytes' => $bytes];
}

function list_sites(): array
{
    $sites = load_sites();
    ksort($sites);
    $result = [];
    foreach ($sites as $subdomain => $site) {
        $stats = get_site_stats($subdomain);
        $result[] = [
            'subdomain' => $subdomain,
            'created_at' => $site['created_at'] ?? null,
            'views' => (int) ($site['views'] ?? 0),
            'last_view_at' => $site['last_view_at'] ?? null,
            'files' => $stats['files'],
            'bytes' => $stats['bytes'],
        ];
    }
    return $result;
}

function serve_site(string $subdomain): void
{
    $dir = site_dir($subdomain);
    if (!is_dir($dir)) {
        http_response_code(404);
        echo 'Site not found';
        exit;
    }

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    $path = clean_rel_path($path);
    $path = ltrim($path, '/');

    if ($path === '') {
        $path = 'index.html';
    }

    $target = $dir . '/' . $path;
    if (is_dir($target)) {
        $target = rtrim($target, '/\\') . '/index.html';
    }

    if (!is_file($target)) {
        http_response_code(404);
        echo 'File not found';
        exit;
    }

    if ($path === 'index.html' || $path === 'index.htm' || preg_match('/\\.html?$/', $path)) {
        increment_views($subdomain);
    }

    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . get_mime_type($target));
    header('Content-Length: ' . filesize($target));
    readfile($target);
    exit;
}
