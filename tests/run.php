<?php
declare(strict_types=1);
require __DIR__ . '/../src/Preflight.php';
$root = sys_get_temp_dir() . '/preflight-' . bin2hex(random_bytes(8));
mkdir($root);
try {
    file_put_contents($root . '/artisan', '');
    file_put_contents($root . '/composer.json', '{"require":{"laravel/framework":"^12.0"}}');
    file_put_contents($root . '/.env', "APP_KEY=base64:" . base64_encode(str_repeat('a', 32)) . "\nAPP_DEBUG=false\nAPP_ENV=production\nAPP_URL=https://example.com\nDB_CONNECTION=mysql\nCACHE_STORE=redis\nSESSION_DRIVER=redis\nQUEUE_CONNECTION=redis\n");
    $tool = new DeploymentPreflight\Preflight();
    $checks = $tool->inspect($root);
    if (array_filter($checks, fn ($c) => $c['status'] !== 'pass')) {
        throw new RuntimeException('Expected all checks to pass.');
    }
    $checks = $tool->inspect($root, ['APP_DEBUG' => 'true', 'APP_KEY' => '']);
    $errors = array_column(array_filter($checks, fn ($c) => $c['status'] === 'error'), 'name');
    if (!in_array('debug', $errors, true) || !in_array('app-key', $errors, true)) {
        throw new RuntimeException('Expected configuration errors.');
    }
    if ($tool->inspect($root . '/missing')[0]['status'] !== 'error') {
        throw new RuntimeException('Expected missing project error.');
    }
    echo "All tests passed.\n";
} finally {
    foreach (['artisan', 'composer.json', '.env'] as $file) {
        if (is_file($root . '/' . $file)) unlink($root . '/' . $file);
    }
    rmdir($root);
}
