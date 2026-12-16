<?php
declare(strict_types=1);

$localConfig = __DIR__ . '/config.local.php';
$config = is_file($localConfig) ? require $localConfig : [];

return [
    'db_host' => $config['db_host'] ?? getenv('ATA_DB_HOST') ?: '127.0.0.1',
    'db_name' => $config['db_name'] ?? getenv('ATA_DB_NAME') ?: '',
    'db_user' => $config['db_user'] ?? getenv('ATA_DB_USER') ?: '',
    'db_pass' => $config['db_pass'] ?? getenv('ATA_DB_PASS') ?: '',
    'site_title' => $config['site_title'] ?? 'Agro-Tourism Association',
];
