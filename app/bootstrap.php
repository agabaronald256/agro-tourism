<?php
declare(strict_types=1);

define('ATA_ROOT', dirname(__DIR__));
$GLOBALS['ata_config'] = require __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isSecure,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    $c = $GLOBALS['ata_config'];
    if ($c['db_name'] === '' || $c['db_user'] === '') {
        throw new RuntimeException('The site has not been installed yet. Open /install.php to configure it.');
    }
    $dsn = 'mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_setting(string $key, string $fallback = ''): string
{
    static $settings;
    if ($settings === null) {
        $settings = [];
        try {
            foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $ignored) {}
    }
    return (string)($settings[$key] ?? $fallback);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    $sent = (string)($_POST['_csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your session expired. Go back, reload the page, and try again.');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!admin_logged_in()) redirect('/admin/login');
}

function safe_image_path(string $path): string
{
    $path = ltrim(str_replace('\\', '/', trim($path)), '/');
    if (preg_match('~^(uploads|assets/images)/[A-Za-z0-9._-]+\.(jpg|jpeg|png|webp|svg)$~i', $path)) return $path;
    return '';
}

function upload_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('The image could not be uploaded.');
    if (($file['size'] ?? 0) > 6 * 1024 * 1024) throw new RuntimeException('Images must be 6 MB or smaller.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Upload a JPG, PNG or WebP image.');
    $directory = ATA_ROOT . '/public/uploads';
    if (!is_dir($directory)) mkdir($directory, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) throw new RuntimeException('The image could not be saved.');
    return 'uploads/' . $name;
}

function page_by_slug(string $slug): ?array
{
    $q = db()->prepare('SELECT * FROM pages WHERE slug = ? AND is_published = 1 LIMIT 1');
    $q->execute([$slug]);
    return $q->fetch() ?: null;
}

function page_sections(array $page): array
{
    $sections = json_decode((string)($page['content_json'] ?? '[]'), true);
    return is_array($sections) ? $sections : [];
}

function page_image_settings(array $page): array
{
    foreach (page_sections($page) as $section) {
        if (($section['type'] ?? '') === 'image_settings') return $section;
    }
    return [];
}

function render_public(array $page, array $allPages): void
{
    $sections = array_values(array_filter(page_sections($page), fn($section) => !in_array(($section['type'] ?? ''), ['image_settings','home_intro','partner_logo','partner_logos_managed'], true)));
    $title = (string)$page['title'];
    require ATA_ROOT . '/views/public/layout.php';
}

function render_sections(array $sections): void
{
    foreach ($sections as $index => $section) {
        $heading = trim((string)($section['heading'] ?? ''));
        $body = trim((string)($section['body'] ?? ''));
        $image = safe_image_path((string)($section['image'] ?? ''));
        $alt = trim((string)($section['alt'] ?? ''));
        $imageWidth = max(40, min(2400, (int)($section['image_width'] ?? 900)));
        $imageHeight = max(20, min(1600, (int)($section['image_height'] ?? 380)));
        echo '<section class="content-slice"><div class="slice-copy">';
        if ($heading !== '') echo '<h2>' . e($heading) . '</h2>';
        foreach (preg_split('/\R\s*\R/', $body) as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph !== '') echo '<p>' . nl2br(e($paragraph)) . '</p>';
        }
        echo '</div>';
        if ($image !== '') echo '<figure class="slice-image"><img src="/' . e($image) . '" alt="' . e($alt) . '" style="--image-max-width:' . $imageWidth . 'px;--image-max-height:' . $imageHeight . 'px" loading="lazy"></figure>';
        echo '</section>';
    }
}
