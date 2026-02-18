<?php
require __DIR__ . '/../lib/bootstrap.php';

require_login();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create_site') {
    $subdomain = sanitize_subdomain((string) ($_POST['subdomain'] ?? ''));
    if ($subdomain === null) {
        json_response(['ok' => false, 'error' => 'Invalid subdomain'], 422);
    }

    $result = create_site($subdomain);
    if (!$result['ok']) {
        json_response($result, 409);
    }

    json_response(['ok' => true, 'subdomain' => $subdomain]);
}

if ($action === 'upload') {
    $subdomain = sanitize_subdomain((string) ($_POST['subdomain'] ?? ''));
    if ($subdomain === null) {
        json_response(['ok' => false, 'error' => 'Invalid subdomain'], 422);
    }

    $dir = site_dir($subdomain);
    if (!is_dir($dir)) {
        json_response(['ok' => false, 'error' => 'Site not found'], 404);
    }

    if (empty($_FILES['files'])) {
        json_response(['ok' => false, 'error' => 'No files uploaded'], 400);
    }

    $files = $_FILES['files'];
    $paths = $_POST['paths'] ?? [];
    $total = 0;
    $stored = 0;
    $errors = [];

    foreach ($files['name'] as $index => $name) {
        $total++;
        $error = $files['error'][$index] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            $errors[] = $name . ' failed to upload';
            continue;
        }

        $tmp = $files['tmp_name'][$index] ?? '';
        $relative = $paths[$index] ?? $name;
        $relative = clean_rel_path($relative);
        if ($relative === '') {
            $relative = basename($name);
        }

        $target = $dir . '/' . $relative;
        $targetDir = dirname($target);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        if (move_uploaded_file($tmp, $target)) {
            $stored++;
        } else {
            $errors[] = $name . ' failed to save';
        }
    }

    json_response([
        'ok' => $stored > 0,
        'stored' => $stored,
        'total' => $total,
        'errors' => $errors,
    ]);
}

json_response(['ok' => false, 'error' => 'Unknown action'], 400);
