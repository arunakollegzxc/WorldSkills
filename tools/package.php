<?php

// Run from CLI: php tools/package.php. Includes hidden Git history and local dependencies.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (! class_exists(ZipArchive::class)) {
    fwrite(STDERR, "Enable the zip extension.\n");
    exit(1);
}
$root = dirname(__DIR__);
$output = dirname($root).'/worldskills-event-platform-ready.zip';
$zip = new ZipArchive;
if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    throw new RuntimeException('Cannot create archive');
}
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$count = 0;
foreach ($files as $file) {
    if (! $file->isFile()) {
        continue;
    }
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if ($relative === '.env' || str_starts_with($relative, '.env.') && $relative !== '.env.example') {
        continue;
    }
    if (preg_match('~^(node_modules/|storage/logs/|storage/framework/(views|sessions|cache)/|bootstrap/cache/|\.phpunit\.cache/)|(^|/)(\.phpunit\.result\.cache|\.phpunit-watcher.yml|\.pint.cache|index.lock)$|^reference/task-page-~', $relative) && basename($relative) !== '.gitignore') {
        continue;
    }
    $entry = 'worldskills-event-platform/'.$relative;
    $zip->addFromString($entry, file_get_contents($file->getPathname()));
    $zip->setCompressionName($entry, ZipArchive::CM_DEFLATE, 1);
    $count++;
}
echo "Compressing {$count} files...\n";
if (! $zip->close()) {
    throw new RuntimeException('Cannot finish archive');
}
echo "Created {$output} ({$count} files). Git history, vendor and SQLite data included. Local .env and runtime caches excluded.\n";
