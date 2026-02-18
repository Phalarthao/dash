<?php
require __DIR__ . '/../lib/bootstrap.php';

$host = normalize_host($_SERVER['HTTP_HOST'] ?? '');
if (!is_dashboard_host($host, $config)) {
    $subdomain = extract_subdomain($host, $config);
    if ($subdomain !== null) {
        serve_site($subdomain);
    }
    http_response_code(404);
    echo 'Not found';
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        $auth = $config['auth'] ?? [];
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $validUser = isset($auth['username']) && hash_equals((string) $auth['username'], $username);
        $validPass = false;

        if (!empty($auth['password_hash'])) {
            $validPass = password_verify($password, (string) $auth['password_hash']);
        } elseif (isset($auth['password'])) {
            $validPass = hash_equals((string) $auth['password'], $password);
        }

        if ($validUser && $validPass) {
            session_regenerate_id(true);
            $_SESSION['auth'] = ['username' => $username];
            redirect_to('/');
        }

        $error = 'Invalid username or password.';
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        redirect_to('/');
    }
}

if (!is_logged_in()):
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Phalar Dashboard Login</title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="auth">
    <div class="bg-glow"></div>
    <main class="auth-shell">
        <div class="auth-card">
            <div class="auth-header">
                <span class="pill">Secure Console</span>
                <h1>Phalar Dashboard</h1>
                <p>Sign in to manage subdomains and uploads.</p>
            </div>
            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="action" value="login">
                <label>
                    <span>Username</span>
                    <input type="text" name="username" autocomplete="username" required>
                </label>
                <label>
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <button type="submit" class="btn primary">Sign in</button>
            </form>
        </div>
    </main>
</body>
</html>
<?php
exit;
endif;

$sites = list_sites();
$baseDomain = $config['base_domain'] ?? '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Phalar Dashboard</title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="dashboard">
    <div class="bg-glow"></div>
    <header class="topbar">
        <div>
            <div class="brand">Phalar Console</div>
            <div class="subtle">Subdomain manager</div>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="btn ghost">Log out</button>
        </form>
    </header>
    <main class="layout">
        <section class="panel sites">
            <div class="panel-header">
                <h2>Sites</h2>
                <span class="badge"><?php echo count($sites); ?> total</span>
            </div>
            <?php if (empty($sites)): ?>
                <div class="empty">
                    <h3>No sites yet</h3>
                    <p>Create your first subdomain to start uploading files.</p>
                </div>
            <?php else: ?>
                <div class="site-grid">
                    <?php foreach ($sites as $site): ?>
                        <?php
                            $sub = $site['subdomain'];
                            $hostLabel = $baseDomain ? ($sub . '.' . $baseDomain) : $sub;
                            $fullUrl = $baseDomain ? ($scheme . '://' . $hostLabel) : $hostLabel;
                        ?>
                        <article class="site-card" data-subdomain="<?php echo htmlspecialchars($sub, ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="site-head">
                                <div>
                                    <div class="site-name"><?php echo htmlspecialchars($sub, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="site-url"><?php echo htmlspecialchars($hostLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                                </div>
                                <span class="metric">Views <?php echo (int) $site['views']; ?></span>
                            </div>
                            <div class="site-meta">
                                <span>Files <?php echo (int) $site['files']; ?></span>
                                <span>Size <?php echo htmlspecialchars(format_bytes((int) $site['bytes']), ENT_QUOTES, 'UTF-8'); ?></span>
                                <span>Created <?php echo htmlspecialchars((string) $site['created_at'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="site-actions">
                                <button type="button" class="btn ghost copy-btn" data-copy-url="<?php echo htmlspecialchars($fullUrl, ENT_QUOTES, 'UTF-8'); ?>">Copy URL</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <aside class="panel actions">
            <div class="panel-block">
                <h2>Create subdomain</h2>
                <form id="create-form" class="stack">
                    <label>
                        <span>Subdomain name</span>
                        <input type="text" name="subdomain" placeholder="e.g. studio" required>
                    </label>
                    <button class="btn primary" type="submit">Create site</button>
                </form>
                <div class="hint">Allowed: letters, numbers, dashes. 1-63 chars.</div>
            </div>
            <div class="panel-block">
                <h2>Upload files</h2>
                <label>
                    <span>Select site</span>
                    <select id="site-select">
                        <option value="">Choose...</option>
                        <?php foreach ($sites as $site): ?>
                            <option value="<?php echo htmlspecialchars($site['subdomain'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($site['subdomain'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div id="dropzone" class="dropzone">
                    <div class="drop-title">Drag and drop files here</div>
                    <div class="drop-sub">or use the picker below</div>
                </div>
                <div class="file-controls">
                    <label class="btn ghost" for="file-input">Choose files</label>
                    <input id="file-input" type="file" multiple hidden>
                    <label class="btn ghost" for="folder-input">Choose folder</label>
                    <input id="folder-input" type="file" webkitdirectory directory multiple hidden>
                </div>
                <div id="upload-log" class="upload-log"></div>
            </div>
            <div class="panel-block">
                <h2>Domain status</h2>
                <p class="hint">Dashboard host: <?php echo htmlspecialchars((string) ($config['dashboard_host'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="hint">Base domain: <?php echo htmlspecialchars((string) ($baseDomain ?: 'Not set'), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </aside>
    </main>
    <script src="/assets/app.js"></script>
</body>
</html>
