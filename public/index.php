<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

function admin_render(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require ATA_ROOT . '/views/admin/' . $view . '.php';
    $content = ob_get_clean();
    require ATA_ROOT . '/views/admin/layout.php';
}

$config = $GLOBALS['ata_config'];
if ($config['db_name'] === '' && !str_starts_with((string)($_SERVER['REQUEST_URI'] ?? ''), '/install.php')) {
    redirect('/install.php');
}

$path = trim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/'), '/');
$path = preg_replace('~^public/~', '', $path) ?? $path;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($path === 'admin/login') {
        $error = '';
        if ($method === 'POST') {
            verify_csrf();
            $now = time();
            $attempts = array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $t > $now - 900);
            if (count($attempts) >= 8) {
                $error = 'Too many attempts. Wait 15 minutes before trying again.';
            } else {
                $email = strtolower(trim((string)($_POST['email'] ?? '')));
                $q = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email = ? LIMIT 1');
                $q->execute([$email]);
                $admin = $q->fetch();
                if ($admin && password_verify((string)($_POST['password'] ?? ''), $admin['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$admin['id'];
                    $_SESSION['admin_email'] = $admin['email'];
                    unset($_SESSION['login_attempts']);
                    redirect('/admin');
                }
                $attempts[] = $now;
                $_SESSION['login_attempts'] = $attempts;
                $error = 'The email or password was not recognized.';
            }
        }
        admin_render('login', ['error' => $error, 'title' => 'Sign in']);
        exit;
    }

    if ($path === 'admin/logout' && $method === 'POST') {
        verify_csrf();
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('/admin/login');
    }

    if ($path === 'admin' || $path === 'admin/') {
        require_admin();
        $stats = [
            'pages' => (int)db()->query('SELECT COUNT(*) FROM pages')->fetchColumn(),
            'published' => (int)db()->query('SELECT COUNT(*) FROM pages WHERE is_published = 1')->fetchColumn(),
            'drafts' => (int)db()->query('SELECT COUNT(*) FROM pages WHERE is_published = 0')->fetchColumn(),
        ];
        $recent = db()->query('SELECT id,title,slug,is_published,updated_at FROM pages ORDER BY updated_at DESC LIMIT 7')->fetchAll();
        admin_render('dashboard', ['title' => 'Overview', 'stats' => $stats, 'recent' => $recent, 'active' => 'overview']);
        exit;
    }

    if ($path === 'admin/pages' && $method === 'GET') {
        require_admin();
        $pages = db()->query('SELECT id,title,slug,is_published,show_in_nav,updated_at FROM pages ORDER BY nav_order,title')->fetchAll();
        admin_render('pages', ['title' => 'Pages', 'pages' => $pages, 'active' => 'pages']);
        exit;
    }

    if ($path === 'admin/pages/new' || preg_match('~^admin/pages/(\d+)/edit$~', $path, $match)) {
        require_admin();
        $id = $path === 'admin/pages/new' ? null : (int)$match[1];
        $page = null;
        if ($id) {
            $q = db()->prepare('SELECT * FROM pages WHERE id=?'); $q->execute([$id]); $page = $q->fetch();
            if (!$page) { http_response_code(404); exit('Page not found'); }
        } else {
            $page = ['id'=>null,'title'=>'','slug'=>'','nav_label'=>'','summary'=>'','hero_title'=>'','hero_image'=>'','hero_alt'=>'','page_type'=>'standard','content_json'=>'[]','is_published'=>0,'show_in_nav'=>0,'nav_order'=>50];
        }
        if ($method === 'POST') {
            verify_csrf();
            try {
                $title = trim((string)($_POST['title'] ?? ''));
                $slugInput = trim((string)($_POST['slug'] ?? ''), '/');
                $slugParts = array_map(fn($part) => trim(preg_replace('~[^a-z0-9-]+~', '-', strtolower($part)) ?? '', '-'), explode('/', $slugInput));
                $slug = implode('/', array_filter($slugParts, fn($part) => $part !== ''));
                if ($title === '' || $slug === '') throw new RuntimeException('Enter a page title and URL slug.');
                $heroImage = safe_image_path((string)($_POST['hero_image'] ?? ''));
                $newHero = upload_image($_FILES['hero_image_upload'] ?? []);
                if ($newHero !== '') $heroImage = $newHero;
                $sections = [];
                $headings = $_POST['section_heading'] ?? [];
                $bodies = $_POST['section_body'] ?? [];
                $images = $_POST['section_image'] ?? [];
                $alts = $_POST['section_alt'] ?? [];
                $links = $_POST['section_link'] ?? [];
                for ($i = 0; $i < count($headings); $i++) {
                    $heading = trim((string)($headings[$i] ?? ''));
                    $body = trim((string)($bodies[$i] ?? ''));
                    $image = safe_image_path((string)($images[$i] ?? ''));
                    $file = $_FILES['section_image_upload'] ?? null;
                    if ($file && isset($file['error'][$i]) && $file['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                        $newImage = upload_image(['error'=>$file['error'][$i],'size'=>$file['size'][$i],'tmp_name'=>$file['tmp_name'][$i]]);
                        if ($newImage !== '') $image = $newImage;
                    }
                    $link = trim((string)($links[$i] ?? ''), '/');
                    if ($heading !== '' || $body !== '' || $image !== '') $sections[] = [
                        'heading'=>$heading,
                        'body'=>$body,
                        'image'=>$image,
                        'alt'=>trim((string)($alts[$i] ?? '')),
                        'link'=>$link,
                        'image_width'=>max(40, min(2400, (int)($_POST['section_image_width'][$i] ?? 900))),
                        'image_height'=>max(20, min(1600, (int)($_POST['section_image_height'][$i] ?? 380))),
                    ];
                }
                $contentBeforeSave = $id ? page_sections($page) : [];
                $imageSettings = ['type'=>'image_settings',
                        'hero_width'=>max(40, min(2400, (int)($_POST['hero_image_width'] ?? 2400))),
                        'hero_height'=>max(20, min(1600, (int)($_POST['hero_image_height'] ?? 1000))),
                ];
                $sections[] = $imageSettings;
                if ($slug === 'home') {
                    $currentHomeIntro = [];
                    foreach ($contentBeforeSave as $item) if (($item['type'] ?? '') === 'home_intro') { $currentHomeIntro = $item; break; }
                    $introImage = safe_image_path((string)($_POST['home_intro_image'] ?? ($currentHomeIntro['image'] ?? site_setting('home_intro_image', 'assets/images/farmer-community-group.jpg'))));
                    $introUpload = upload_image($_FILES['home_intro_upload'] ?? []);
                    if ($introUpload !== '') $introImage = $introUpload;
                    $sections[] = ['type'=>'home_intro','image'=>$introImage,'alt'=>trim((string)($_POST['home_intro_alt'] ?? ($currentHomeIntro['alt'] ?? site_setting('home_intro_alt', 'Farmers and community members meeting beneath the trees')))),
                        'image_width'=>max(40, min(2400, (int)($_POST['home_intro_width'] ?? ($currentHomeIntro['image_width'] ?? 700)))),
                        'image_height'=>max(20, min(1600, (int)($_POST['home_intro_height'] ?? ($currentHomeIntro['image_height'] ?? 450)))),
                    ];
                    $sections[] = ['type'=>'partner_logos_managed'];

                    $currentPartners = array_values(array_filter($contentBeforeSave, fn($item) => ($item['type'] ?? '') === 'partner_logo'));
                    if (!$currentPartners) {
                        foreach ([['GOAL','home_partner_goal','assets/images/partner-goal.jpg'],['PELUM Uganda','home_partner_pelum','assets/images/partner-pelum.jpg'],['Uganda Tourism Board','home_partner_utb','assets/images/partner-utb.png']] as $partnerIndex => [$partnerName,$settingKey,$defaultImage]) {
                            $currentPartners[] = ['name'=>$partnerName,'image'=>site_setting($settingKey,$defaultImage),'alt'=>$partnerName . ' logo','image_width'=>(int)site_setting($settingKey . '_width','240'),'image_height'=>(int)site_setting($settingKey . '_height','100')];
                        }
                    }
                    $partnerNames = $_POST['partner_name'] ?? [];
                    $partnerImages = $_POST['partner_image'] ?? [];
                    foreach ($partnerNames as $i => $partnerName) {
                        $partnerName = trim((string)$partnerName);
                        $partnerImage = safe_image_path((string)($partnerImages[$i] ?? ($currentPartners[$i]['image'] ?? '')));
                        $upload = $_FILES['partner_image_upload'] ?? [];
                        if (isset($upload['error'][$i]) && $upload['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                            $uploadedImage = upload_image(['error'=>$upload['error'][$i],'size'=>$upload['size'][$i],'tmp_name'=>$upload['tmp_name'][$i]]);
                            if ($uploadedImage !== '') $partnerImage = $uploadedImage;
                        }
                        if ($partnerName === '' && $partnerImage === '') continue;
                        $sections[] = ['type'=>'partner_logo','name'=>$partnerName,'image'=>$partnerImage,
                            'alt'=>trim((string)(($_POST['partner_alt'][$i] ?? '') ?: ($partnerName . ' logo'))),
                            'image_width'=>max(40, min(480, (int)($_POST['partner_image_width'][$i] ?? ($currentPartners[$i]['image_width'] ?? 240)))),
                            'image_height'=>max(20, min(240, (int)($_POST['partner_image_height'][$i] ?? ($currentPartners[$i]['image_height'] ?? 100)))),
                        ];
                    }
                }
                $values = [$title,$slug,trim((string)($_POST['nav_label'] ?? '')) ?: $title,trim((string)($_POST['summary'] ?? '')),trim((string)($_POST['hero_title'] ?? '')),$heroImage,trim((string)($_POST['hero_alt'] ?? '')),in_array($_POST['page_type'] ?? 'standard',['standard','program','project','home'],true) ? $_POST['page_type'] : 'standard',json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),isset($_POST['is_published']) ? 1 : 0,isset($_POST['show_in_nav']) ? 1 : 0,max(0,(int)($_POST['nav_order'] ?? 50))];
                if ($id) {
                    $values[] = $id;
                    $q = db()->prepare('UPDATE pages SET title=?,slug=?,nav_label=?,summary=?,hero_title=?,hero_image=?,hero_alt=?,page_type=?,content_json=?,is_published=?,show_in_nav=?,nav_order=?,updated_at=NOW() WHERE id=?');
                    $q->execute($values);
                } else {
                    $q = db()->prepare('INSERT INTO pages (title,slug,nav_label,summary,hero_title,hero_image,hero_alt,page_type,content_json,is_published,show_in_nav,nav_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?, ?,NOW(),NOW())');
                    $q->execute($values);
                    $id = (int)db()->lastInsertId();
                }
                flash('Page saved.');
                redirect('/admin/pages/' . $id . '/edit');
            } catch (Throwable $exception) {
                $error = $exception instanceof PDOException && str_contains($exception->getMessage(), 'Duplicate') ? 'That URL slug is already in use.' : $exception->getMessage();
                $page = array_merge($page, $_POST);
                $page['id'] = $id;
                $page['content_json'] = json_encode(array_map(fn($i) => ['heading'=>$_POST['section_heading'][$i] ?? '', 'body'=>$_POST['section_body'][$i] ?? '', 'image'=>$_POST['section_image'][$i] ?? '', 'alt'=>$_POST['section_alt'][$i] ?? '', 'link'=>$_POST['section_link'][$i] ?? '', 'image_width'=>$_POST['section_image_width'][$i] ?? 900, 'image_height'=>$_POST['section_image_height'][$i] ?? 380], array_keys($_POST['section_heading'] ?? [])));
            }
        }
        $contentEntries = json_decode((string)$page['content_json'], true) ?: [];
        $sections = array_values(array_filter($contentEntries, fn($item) => !in_array(($item['type'] ?? ''), ['image_settings','home_intro','partner_logo','partner_logos_managed'], true)));
        $imageSettings = array_values(array_filter($contentEntries, fn($item) => ($item['type'] ?? '') === 'image_settings'))[0] ?? [];
        $homeIntro = array_values(array_filter($contentEntries, fn($item) => ($item['type'] ?? '') === 'home_intro'))[0] ?? [
            'image'=>site_setting('home_intro_image','assets/images/farmer-community-group.jpg'),
            'alt'=>site_setting('home_intro_alt','Farmers and community members meeting beneath the trees'),
            'image_width'=>700,'image_height'=>450,
        ];
        $partnerLogos = array_values(array_filter($contentEntries, fn($item) => ($item['type'] ?? '') === 'partner_logo'));
        $partnerLogosManaged = (bool)array_filter($contentEntries, fn($item) => ($item['type'] ?? '') === 'partner_logos_managed');
        if (!$partnerLogos && !$partnerLogosManaged) foreach ([['GOAL','home_partner_goal','assets/images/partner-goal.jpg'],['PELUM Uganda','home_partner_pelum','assets/images/partner-pelum.jpg'],['Uganda Tourism Board','home_partner_utb','assets/images/partner-utb.png']] as [$partnerName,$settingKey,$defaultImage]) {
            $partnerLogos[] = ['name'=>$partnerName,'image'=>site_setting($settingKey,$defaultImage),'alt'=>$partnerName . ' logo','image_width'=>(int)site_setting($settingKey . '_width','240'),'image_height'=>(int)site_setting($settingKey . '_height','100')];
        }
        admin_render('page-form', ['title' => $id ? 'Edit page' : 'New page', 'page' => $page, 'sections' => $sections, 'imageSettings'=>$imageSettings,'homeIntro'=>$homeIntro,'partnerLogos'=>$partnerLogos,'error' => $error ?? '', 'active' => 'pages']);
        exit;
    }

    if (preg_match('~^admin/pages/(\d+)/delete$~', $path, $match) && $method === 'POST') {
        require_admin(); verify_csrf();
        db()->prepare('DELETE FROM pages WHERE id=?')->execute([(int)$match[1]]);
        flash('Page deleted.'); redirect('/admin/pages');
    }

    if ($path === 'admin/settings') {
        require_admin();
        if ($method === 'POST') {
            verify_csrf();
            $fields = ['site_name','email','phone','whatsapp','address','footer_text','logo_path'];
            $settings = [];
            foreach ($fields as $field) $settings[$field] = trim((string)($_POST[$field] ?? ''));
            $settings['logo_width'] = (string)max(40, min(800, (int)($_POST['logo_width'] ?? 220)));
            $settings['logo_height'] = (string)max(20, min(400, (int)($_POST['logo_height'] ?? 70)));
            $logo = upload_image($_FILES['logo_upload'] ?? []);
            if ($logo !== '') $settings['logo_path'] = $logo;
            $q = db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach ($settings as $key=>$value) $q->execute([$key,$value]);
            flash('Site settings saved.'); redirect('/admin/settings');
        }
        $values = [];
        foreach (db()->query('SELECT setting_key,setting_value FROM settings') as $row) $values[$row['setting_key']] = $row['setting_value'];
        admin_render('settings', ['title' => 'Site settings', 'settings' => $values, 'active' => 'settings']);
        exit;
    }

    if ($path === '' || $path === 'index.php') {
        $page = page_by_slug('home');
    } else {
        $page = page_by_slug($path);
    }
    if (!$page) {
        http_response_code(404);
        $page = ['title'=>'Page not found','slug'=>'404','nav_label'=>'','summary'=>'We could not find that page.','hero_title'=>'This page is missing.','hero_image'=>'','hero_alt'=>'','content_json'=>'[]','is_published'=>1];
    }
    $allPages = db()->query('SELECT id,title,slug,nav_label,nav_order FROM pages WHERE is_published=1 AND show_in_nav=1 ORDER BY nav_order,title')->fetchAll();
    render_public($page, $allPages);
} catch (Throwable $exception) {
    http_response_code(500);
    error_log('ATA site error: ' . $exception->getMessage());
    echo '<!doctype html><meta charset="utf-8"><title>Temporarily unavailable</title><p>We could not load this page. Please try again shortly.</p>';
}
