<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_name('JOSTUMREPORTSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$configFile = dirname(__DIR__) . '/config.php';

if (! file_exists($configFile)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configuration Required - JoSTUM ID Report Centre</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; max-width: 620px; width: 100%; padding: 32px; box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
        h1 { margin-top: 0; font-size: 1.5rem; color: #f87171; display: flex; align-items: center; gap: 8px; }
        p { color: #cbd5e1; line-height: 1.6; }
        code { background: #0f172a; color: #38bdf8; padding: 3px 6px; border-radius: 4px; font-size: 0.9em; }
        ol { color: #cbd5e1; line-height: 1.8; padding-left: 20px; }
        .alert { background: #334155; padding: 12px 16px; border-radius: 8px; margin-top: 16px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>⚠️ Configuration File Missing</h1>
        <p>The application could not find <code>config.php</code> in the server root directory.</p>
        <ol>
            <li>In cPanel File Manager, make sure you have copied <code>config.example.php</code> to <code>config.php</code> (not <code>.env</code>).</li>
            <li>Ensure <code>config.php</code> is in the same folder as <code>index.php</code> and the <code>src/</code> directory.</li>
            <li>Fill in your live MySQL database name, database user, and password inside <code>config.php</code>.</li>
        </ol>
        <div class="alert"><strong>Note:</strong> This application uses <code>config.php</code> for database configuration, not <code>.env</code>.</div>
    </div>
</body>
</html>';
    exit;
}

$config = require $configFile;

if (! is_array($config)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invalid Configuration - JoSTUM ID Report Centre</title>
    <style>body { font-family: sans-serif; background: #0f172a; color: #f8fafc; padding: 40px; } .card { max-width: 600px; margin: auto; background: #1e293b; padding: 24px; border-radius: 8px; }</style>
</head>
<body>
    <div class="card">
        <h2 style="color: #f87171;">Invalid config.php Structure</h2>
        <p>Your <code>config.php</code> must return an associative array. Please verify its syntax matches <code>config.example.php</code>:</p>
        <pre style="background: #0f172a; padding: 12px; color: #38bdf8; border-radius: 6px;">&lt;?php
return [
    \'db\' => [ ... ],
    \'app\' => [ ... ],
];</pre>
    </div>
</body>
</html>';
    exit;
}

require_once __DIR__ . '/functions.php';
