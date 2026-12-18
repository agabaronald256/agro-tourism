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
                    if ($heading !== '' || $body !== '' || $image !== '') $sections[] = ['heading'=>$heading,'body'=>$body,'image'=>$image,'alt'=>trim((string)($alts[$i] ?? '')),'link'=>$link];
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
                $page['content_json'] = json_encode(array_map(fn($i) => ['heading'=>$_POST['section_heading'][$i] ?? '', 'body'=>$_POST['section_body'][$i] ?? '', 'image'=>$_POST['section_image'][$i] ?? '', 'alt'=>$_POST['section_alt'][$i] ?? '', 'link'=>$_POST['section_link'][$i] ?? ''], array_keys($_POST['section_heading'] ?? [])));
            }
        }
        admin_render('page-form', ['title' => $id ? 'Edit page' : 'New page', 'page' => $page, 'sections' => json_decode((string)$page['content_json'], true) ?: [], 'error' => $error ?? '', 'active' => 'pages']);
        exit;
    }

    if (preg_match('~^admin/pages/(\d+)/delete$~', $path, $match) && $method === 'POST') {
        require_admin(); verify_csrf();
        db()->prepare('DELETE FROM pages WHERE id=?')->execute([(int)$match[1]]);
        flash('Page deleted.'); redirect('/admin/pages');
    }

    if ($path === 'admin/homepage-images') {
        require_admin();
        $home = db()->query("SELECT * FROM pages WHERE slug='home' LIMIT 1")->fetch();
        $programs = db()->query("SELECT * FROM pages WHERE slug='programs' LIMIT 1")->fetch();
        $featured = db()->query("SELECT * FROM pages WHERE slug='projects/ecoprosperity' LIMIT 1")->fetch();
        $stories = db()->query("SELECT id,title,slug,hero_image,hero_alt FROM pages WHERE is_published=1 AND page_type='project' AND slug<>'projects/ecoprosperity' ORDER BY nav_order ASC LIMIT 3")->fetchAll();

        if (!$home || !$programs || !$featured) {
            throw new RuntimeException('Homepage content is incomplete. Check the Home, Our Programmes, and EcoProsperity pages.');
        }

        if ($method === 'POST') {
            verify_csrf();
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $storeSetting = $pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                $uploadIndexed = static function (array $files, int|string $key): array {
                    return [
                        'name' => $files['name'][$key] ?? '',
                        'type' => $files['type'][$key] ?? '',
                        'tmp_name' => $files['tmp_name'][$key] ?? '',
                        'error' => $files['error'][$key] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $files['size'][$key] ?? 0,
                    ];
                };

                $heroImage = safe_image_path((string)($_POST['home_hero_path'] ?? $home['hero_image']));
                $newHero = upload_image($_FILES['home_hero_upload'] ?? []);
                if ($newHero !== '') $heroImage = $newHero;
                $heroAlt = trim((string)($_POST['home_hero_alt'] ?? $home['hero_alt']));
                $pdo->prepare('UPDATE pages SET hero_image=?,hero_alt=?,updated_at=NOW() WHERE id=?')->execute([$heroImage,$heroAlt,$home['id']]);

                $introImage = safe_image_path((string)($_POST['home_intro_path'] ?? site_setting('home_intro_image', 'assets/images/farmer-community-group.jpg')));
                $newIntro = upload_image($_FILES['home_intro_upload'] ?? []);
                if ($newIntro !== '') $introImage = $newIntro;
                $storeSetting->execute(['home_intro_image', $introImage]);
                $storeSetting->execute(['home_intro_alt', trim((string)($_POST['home_intro_alt'] ?? site_setting('home_intro_alt', 'Farmers and community members meeting beneath the trees')))]);

                $programSections = page_sections($programs);
                foreach ($programSections as $index => &$section) {
                    $section['image'] = safe_image_path((string)($_POST['program_image_path'][$index] ?? ($section['image'] ?? '')));
                    $newImage = upload_image($uploadIndexed($_FILES['program_image_upload'] ?? [], $index));
                    if ($newImage !== '') $section['image'] = $newImage;
                    $section['alt'] = trim((string)($_POST['program_image_alt'][$index] ?? ($section['alt'] ?? '')));
                }
                unset($section);
                $pdo->prepare('UPDATE pages SET content_json=?,updated_at=NOW() WHERE id=?')->execute([json_encode($programSections, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),$programs['id']]);

                $featuredImage = safe_image_path((string)($_POST['featured_image_path'] ?? $featured['hero_image']));
                $newFeatured = upload_image($_FILES['featured_image_upload'] ?? []);
                if ($newFeatured !== '') $featuredImage = $newFeatured;
                $featuredAlt = trim((string)($_POST['featured_image_alt'] ?? $featured['hero_alt']));
                $pdo->prepare('UPDATE pages SET hero_image=?,hero_alt=?,updated_at=NOW() WHERE id=?')->execute([$featuredImage,$featuredAlt,$featured['id']]);

                foreach ($stories as $story) {
                    $id = (int)$story['id'];
                    $image = safe_image_path((string)($_POST['story_image_path'][$id] ?? $story['hero_image']));
                    $newImage = upload_image($uploadIndexed($_FILES['story_image_upload'] ?? [], $id));
                    if ($newImage !== '') $image = $newImage;
                    $alt = trim((string)($_POST['story_image_alt'][$id] ?? $story['hero_alt']));
                    $pdo->prepare('UPDATE pages SET hero_image=?,hero_alt=?,updated_at=NOW() WHERE id=?')->execute([$image,$alt,$id]);
                }

                $partnerFiles = [
                    'home_partner_goal' => 'partner_goal_upload',
                    'home_partner_pelum' => 'partner_pelum_upload',
                    'home_partner_utb' => 'partner_utb_upload',
                ];
                $partnerDefaults = [
                    'home_partner_goal' => 'assets/images/partner-goal.jpg',
                    'home_partner_pelum' => 'assets/images/partner-pelum.jpg',
                    'home_partner_utb' => 'assets/images/partner-utb.png',
                ];
                foreach ($partnerFiles as $settingKey => $fileKey) {
                    $image = safe_image_path((string)($_POST[$settingKey . '_path'] ?? site_setting($settingKey, $partnerDefaults[$settingKey])));
                    $newImage = upload_image($_FILES[$fileKey] ?? []);
                    if ($newImage !== '') $image = $newImage;
                    $storeSetting->execute([$settingKey, $image]);
                }

                $pdo->commit();
                flash('Homepage images saved.');
                redirect('/admin/homepage-images');
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('ATA homepage image save error: ' . $exception->getMessage());
                $message = $exception instanceof RuntimeException && !($exception instanceof PDOException)
                    ? $exception->getMessage()
                    : 'We could not save the homepage images. Please try again.';
                flash($message, 'error');
                redirect('/admin/homepage-images');
            }
        }

        $settings = [];
        foreach (db()->query('SELECT setting_key,setting_value FROM settings') as $row) $settings[$row['setting_key']] = $row['setting_value'];
        admin_render('homepage-images', ['title'=>'Homepage images','active'=>'homepage-images','home'=>$home,'programs'=>$programs,'programSections'=>page_sections($programs),'featured'=>$featured,'stories'=>$stories,'settings'=>$settings]);
        exit;
    }

    if ($path === 'admin/settings') {
        require_admin();
        if ($method === 'POST') {
            verify_csrf();
            $fields = ['site_name','email','phone','whatsapp','address','footer_text','logo_path'];
            $settings = [];
            foreach ($fields as $field) $settings[$field] = trim((string)($_POST[$field] ?? ''));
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
