<?php
declare(strict_types=1);

namespace DeploymentPreflight;

final class Preflight
{
    public function inspect(string $root, array $environment = [], ?string $envFile = null): array
    {
        $checks = [];
        $add = static function (string $name, string $status, string $message) use (&$checks): void {
            $checks[] = compact('name', 'status', 'message');
        };
        if (!is_dir($root)) {
            $add('project', 'error', 'Project directory does not exist.');
            return $checks;
        }
        $add('artisan', is_file($root . '/artisan') ? 'pass' : 'error', 'Laravel artisan file must exist.');
        $manifest = $root . '/composer.json';
        $data = is_readable($manifest) ? json_decode(file_get_contents($manifest), true) : null;
        if (!is_array($data)) {
            $add('composer', 'error', 'A valid composer.json is required.');
        } else {
            $found = isset($data['require']['laravel/framework']);
            $add('composer', $found ? 'pass' : 'warn', 'Check the Laravel framework dependency.');
        }
        $file = $envFile ?? $root . '/.env';
        $values = [];
        if (is_readable($file) && is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (!preg_match('/^\s*(?:export\s+)?([A-Z_][A-Z0-9_]*)\s*=\s*(.*)$/', $line, $m)) {
                    continue;
                }
                $value = trim($m[2]);
                if (strlen($value) >= 2 && (($value[0] === '"' && $value[-1] === '"') || ($value[0] === "'" && $value[-1] === "'"))) {
                    $value = substr($value, 1, -1);
                } else {
                    $value = trim(preg_replace('/\s+#.*$/', '', $value) ?? $value);
                }
                $values[$m[1]] = $value;
            }
        } elseif ($envFile !== null) {
            $add('env-file', 'error', 'Requested environment file is unreadable.');
        }
        $values = array_replace($values, $environment);
        $key = $values['APP_KEY'] ?? '';
        $valid = is_string($key) && $key !== '' && !str_contains($key, '$');
        if ($valid && str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            $valid = $decoded !== false && in_array(strlen($decoded), [16, 32], true);
        }
        $add('app-key', $valid ? 'pass' : 'error', 'APP_KEY must be set to a resolved key.');
        $debug = strtolower((string) ($values['APP_DEBUG'] ?? ''));
        $add('debug', in_array($debug, ['false', '0', 'off', 'no'], true) ? 'pass' : 'error', 'APP_DEBUG should be explicitly disabled.');
        $add('environment', ($values['APP_ENV'] ?? '') === 'production' ? 'pass' : 'warn', 'APP_ENV should be production for deployment.');
        $url = parse_url((string) ($values['APP_URL'] ?? ''));
        $add('app-url', is_array($url) && ($url['scheme'] ?? '') === 'https' && !empty($url['host']) ? 'pass' : 'error', 'APP_URL must be an HTTPS URL.');
        $db = $values['DB_CONNECTION'] ?? '';
        $add('database', in_array($db, ['mysql', 'mariadb', 'pgsql', 'sqlsrv'], true) ? 'pass' : 'warn', 'Review the production database driver.');
        foreach (['CACHE_STORE', 'SESSION_DRIVER', 'QUEUE_CONNECTION'] as $name) {
            $value = $values[$name] ?? '';
            $add(strtolower($name), $value === '' || in_array($value, ['array', 'sync'], true) ? 'warn' : 'pass', 'Review the configured ' . $name . '.');
        }
        return $checks;
    }
}
