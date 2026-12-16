<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$lock = dirname(__DIR__) . '/app/install.lock';
$error = '';
$done = is_file($lock);
$configuredDb = $GLOBALS['ata_config']['db_name'] !== '' && $GLOBALS['ata_config']['db_user'] !== '';
if (!$done && $configuredDb) {
    try {
        $done = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
    } catch (Throwable $ignored) {}
}

if (!$done && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $host = $configuredDb ? $GLOBALS['ata_config']['db_host'] : (trim((string)($_POST['db_host'] ?? '')) ?: '127.0.0.1');
    $name = $configuredDb ? $GLOBALS['ata_config']['db_name'] : trim((string)($_POST['db_name'] ?? ''));
    $user = $configuredDb ? $GLOBALS['ata_config']['db_user'] : trim((string)($_POST['db_user'] ?? ''));
    $pass = $configuredDb ? $GLOBALS['ata_config']['db_pass'] : (string)($_POST['db_pass'] ?? '');
    $siteName = trim((string)($_POST['site_name'] ?? 'Agro-Tourism Association'));
    $adminEmail = strtolower(trim((string)($_POST['admin_email'] ?? '')));
    $adminPassword = (string)($_POST['admin_password'] ?? '');
    if ($name === '' || $user === '' || $siteName === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPassword) < 12) {
        $error = 'Enter the database name and user, a valid admin email, and a password of at least 12 characters.';
    } else {
        try {
            $pdo = new PDO('mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4', $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
            $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,created_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS pages (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,title VARCHAR(220) NOT NULL,slug VARCHAR(220) NOT NULL UNIQUE,nav_label VARCHAR(120) NOT NULL DEFAULT '',summary VARCHAR(500) NOT NULL DEFAULT '',hero_title VARCHAR(260) NOT NULL DEFAULT '',hero_image VARCHAR(255) NOT NULL DEFAULT '',hero_alt VARCHAR(255) NOT NULL DEFAULT '',page_type VARCHAR(32) NOT NULL DEFAULT 'standard',content_json LONGTEXT NOT NULL,is_published TINYINT(1) NOT NULL DEFAULT 0,show_in_nav TINYINT(1) NOT NULL DEFAULT 0,nav_order INT NOT NULL DEFAULT 50,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,INDEX published_nav (is_published,show_in_nav,nav_order)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(80) NOT NULL PRIMARY KEY,setting_value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $q = $pdo->prepare('INSERT INTO admins(email,password_hash,created_at) VALUES(?,?,NOW())');
            $q->execute([$adminEmail, password_hash($adminPassword, PASSWORD_DEFAULT)]);
            $settings = [
                'site_name'=>$siteName,
                'email'=>trim((string)($_POST['contact_email'] ?? 'info@agro-tourism.org')),
                'phone'=>trim((string)($_POST['contact_phone'] ?? '+256 772 062 903')),
                'whatsapp'=>trim((string)($_POST['whatsapp'] ?? '+256 774 084 091')),
                'address'=>trim((string)($_POST['address'] ?? 'Plot 1890, Amans House, 3rd Floor, Suite 2C, Kireka, Kampala, Uganda')),
                'footer_text'=>'Working alongside farmers, young people and rural enterprises to grow opportunity through agriculture and tourism.',
                'logo_path'=>'assets/images/ata-logo.png',
            ];
            $s = $pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?)');
            foreach ($settings as $key=>$value) $s->execute([$key,$value]);
            $seed = require dirname(__DIR__) . '/database/seed_pages.php';
            $p = $pdo->prepare('INSERT INTO pages(title,slug,nav_label,summary,hero_title,hero_image,hero_alt,page_type,content_json,is_published,show_in_nav,nav_order,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
            foreach ($seed as $page) {
                $p->execute([$page['title'],$page['slug'],$page['nav_label'],$page['summary'],$page['hero_title'],$page['hero_image'],$page['hero_alt'],$page['page_type'],json_encode($page['sections'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$page['is_published'],$page['show_in_nav'],$page['nav_order']]);
            }
            if (!$configuredDb) {
                $localConfig = ['db_host'=>$host,'db_name'=>$name,'db_user'=>$user,'db_pass'=>$pass,'site_title'=>$siteName];
                $configCode = "<?php\ndeclare(strict_types=1);\nreturn " . var_export($localConfig, true) . ";\n";
                file_put_contents(dirname(__DIR__) . '/app/config.local.php', $configCode, LOCK_EX);
                @chmod(dirname(__DIR__) . '/app/config.local.php', 0640);
            }
            file_put_contents($lock, date(DATE_ATOM), LOCK_EX);
            @chmod($lock, 0640);
            $done = true;
        } catch (Throwable $exception) {
            error_log('ATA installer: ' . $exception->getMessage());
            $error = 'Setup could not connect or create the site tables. Check the database details and confirm the database already exists.';
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ATA site setup</title><link rel="stylesheet" href="/assets/admin.css"></head><body class="login-shell"><main class="login-card installer-card"><a class="login-logo" href="/"><img src="/assets/images/ata-logo.png" alt="Agro-Tourism Association"></a><?php if ($done): ?><span class="login-kicker">SETUP COMPLETE</span><h1>Your site is ready.</h1><p>Sign in to the custom ATA admin area to edit your pages and settings.</p><a class="admin-primary full-width installer-link" href="/admin/login">Go to admin sign in →</a><p class="install-footnote">The database already contains an administrator, so setup is locked.</p><?php else: ?><span class="login-kicker">ONE-TIME SETUP</span><h1>Set up your ATA website.</h1><p>Create the first administrator account to finish setup.</p><?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?><form method="post" action="/install.php"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><?php if (!$configuredDb): ?><h2>Database</h2><label>Database host<input name="db_host" value="<?= e($_POST['db_host'] ?? '127.0.0.1') ?>" required></label><label>Database name<input name="db_name" value="<?= e($_POST['db_name'] ?? '') ?>" required></label><label>Database user<input name="db_user" value="<?= e($_POST['db_user'] ?? '') ?>" required></label><label>Database password<input type="password" name="db_pass" autocomplete="new-password"></label><?php else: ?><p class="install-footnote">Your hosting environment is providing the database connection.</p><?php endif; ?><h2>Site and admin</h2><label>Site name<input name="site_name" value="<?= e($_POST['site_name'] ?? 'Agro-Tourism Association') ?>" required></label><label>Admin email<input type="email" name="admin_email" value="<?= e($_POST['admin_email'] ?? '') ?>" required></label><label>Admin password<input type="password" name="admin_password" minlength="12" autocomplete="new-password" required><small>Use at least 12 characters. The password is stored as a one-way hash.</small></label><button class="admin-primary full-width" type="submit">Install custom site →</button></form><p class="install-footnote">The installer creates your database tables and initial editable pages. It does not contact or modify the old website.</p><?php endif; ?></main></body></html>
