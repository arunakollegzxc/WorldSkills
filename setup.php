<?php

// Portable setup: php setup.php. Existing application data is preserved.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
chdir(__DIR__);
if (version_compare(PHP_VERSION, '8.2', '<')) {
    fwrite(STDERR, "PHP 8.2 or newer is required.\n");
    exit(1);
}
foreach (['pdo_sqlite', 'mbstring', 'openssl', 'fileinfo', 'dom'] as $extension) {
    if (! extension_loaded($extension)) {
        fwrite(STDERR, "Enable PHP extension: {$extension}\n");
        exit(1);
    }
}
if (! file_exists('vendor/autoload.php')) {
    fwrite(STDERR, "Run composer install first, then php setup.php.\n");
    exit(1);
}
if (! file_exists('.env')) {
    copy('.env.example', '.env');
}
foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}
if (! file_exists('database/database.sqlite')) {
    touch('database/database.sqlite');
}
// Remove only generated config; paths cached on another laptop must not survive a move.
if (file_exists('bootstrap/cache/config.php')) {
    unlink('bootstrap/cache/config.php');
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
if (! config('app.key')) {
    $kernel->call('key:generate', ['--force' => true]);
    echo $kernel->output();
}
$kernel->call('view:clear');
echo $kernel->output();
$kernel->call('migrate', ['--force' => true]);
echo $kernel->output();
if (! Illuminate\Support\Facades\DB::table('organizers')->exists()) {
    $kernel->call('db:seed', ['--force' => true]);
    echo $kernel->output();
}
echo "Ready. Run: php -S 127.0.0.1:8000 -t public\nOpen: http://127.0.0.1:8000/login\n";
