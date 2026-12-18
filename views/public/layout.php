<?php
$brand = site_setting('site_name', $GLOBALS['ata_config']['site_title'] ?? 'Agro-Tourism Association');
$logo = safe_image_path(site_setting('logo_path', 'assets/images/ata-logo.png')) ?: 'assets/images/ata-logo.png';
$email = site_setting('email', 'info@agro-tourism.org');
$phone = site_setting('phone', '+256 772 062 903');
$wa = preg_replace('/[^0-9]/', '', site_setting('whatsapp', '+256 774 084 091'));
$activeSlug = (string)($page['slug'] ?? '');
$heroImage = safe_image_path((string)($page['hero_image'] ?? ''));
$homeIntroImage = safe_image_path(site_setting('home_intro_image', 'assets/images/farmer-community-group.jpg')) ?: 'assets/images/farmer-community-group.jpg';
$homeIntroAlt = site_setting('home_intro_alt', 'Farmers and community members meeting beneath the trees');
$partnerGoal = safe_image_path(site_setting('home_partner_goal', 'assets/images/partner-goal.jpg')) ?: 'assets/images/partner-goal.jpg';
$partnerPelum = safe_image_path(site_setting('home_partner_pelum', 'assets/images/partner-pelum.jpg')) ?: 'assets/images/partner-pelum.jpg';
$partnerUtb = safe_image_path(site_setting('home_partner_utb', 'assets/images/partner-utb.png')) ?: 'assets/images/partner-utb.png';
$sections = page_sections($page);
$isHome = $activeSlug === 'home';
$theme = 'forest';
if ($isHome) {
    $aboutPage = page_by_slug('about');
    $aboutSections = $aboutPage ? page_sections($aboutPage) : [];
    $programIndex = page_by_slug('programs');
    $programCards = $programIndex ? page_sections($programIndex) : [];
    $currentProject = page_by_slug('projects/ecoprosperity');
    $projectCards = db()->query("SELECT title,slug,summary,hero_image,hero_alt FROM pages WHERE is_published=1 AND page_type='project' AND slug<>'projects/ecoprosperity' ORDER BY nav_order ASC LIMIT 3")->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f5ee">
  <meta name="description" content="<?= e($page['summary'] ?? '') ?>">
  <title><?= e($title) ?> | <?= e($brand) ?></title>
  <link rel="stylesheet" href="/assets/site.css?v=2">
</head>
<body class="<?= $isHome ? 'home-page' : 'inner-page' ?>">
  <div class="announcement"><div class="wrap announcement-inner"><span>Uganda-rooted work in agriculture, enterprise and tourism</span><div><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><span class="announcement-dot">·</span><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $phone)) ?>"><?= e($phone) ?></a></div></div></div>
  <header class="site-header"><div class="wrap header-inner">
    <a class="site-brand" href="/" aria-label="<?= e($brand) ?> home"><img src="/<?= e($logo) ?>" alt="<?= e($brand) ?>"></a>
    <nav class="desktop-nav" aria-label="Main navigation">
      <?php foreach ($allPages as $navPage): if ($navPage['slug'] === 'home') continue; ?>
        <a class="<?= $activeSlug === $navPage['slug'] ? 'current' : '' ?>" href="/<?= e($navPage['slug']) ?>"><?= e($navPage['nav_label']) ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="button button-small header-cta" href="/contact">Talk to ATA <span aria-hidden="true">↗</span></a>
    <details class="mobile-nav"><summary aria-label="Open site menu"><span></span><span></span></summary><nav aria-label="Mobile navigation"><a href="/">Home</a><?php foreach ($allPages as $navPage): if ($navPage['slug'] === 'home') continue; ?><a href="/<?= e($navPage['slug']) ?>"><?= e($navPage['nav_label']) ?></a><?php endforeach; ?><a class="mobile-contact" href="/contact">Talk to ATA ↗</a></nav></details>
  </div></header>
  <main>
  <?php if ($isHome): ?>
    <section class="home-hero"><div class="home-hero-image"><?php if ($heroImage): ?><img src="/<?= e($heroImage) ?>" alt="<?= e($page['hero_alt']) ?>"><?php endif; ?></div><div class="home-hero-shade"></div><div class="wrap home-hero-inner"><div class="hero-copy"><div class="eyebrow eyebrow-light"><i></i> Agriculture · Enterprise · Experience</div><h1><?= e($page['hero_title'] ?: $page['title']) ?></h1><p><?= e($page['summary']) ?></p><div class="hero-actions"><a class="button" href="/programs">Explore our work <span aria-hidden="true">→</span></a><a class="button button-glass" href="/contact">Partner with ATA <span aria-hidden="true">↗</span></a></div></div><div class="hero-caption"><span class="caption-mark">ATA</span><span>Working alongside<br>Uganda's rural communities</span></div></div></section>
    <section class="proof-strip"><div class="wrap proof-grid"><div><span class="proof-symbol">01</span><strong>Farmer-centred</strong><small>Practical enterprise support</small></div><div><span class="proof-symbol">02</span><strong>Market-connected</strong><small>Stronger value-chain links</small></div><div><span class="proof-symbol">03</span><strong>Community-led</strong><small>Opportunity rooted locally</small></div></div></section>
    <section class="home-intro section-space"><div class="wrap intro-layout"><div class="intro-photo"><img src="/<?= e($homeIntroImage) ?>" alt="<?= e($homeIntroAlt) ?>" loading="lazy"><div class="photo-note"><span>Rooted in Uganda</span><b>Growing income.<br>Sharing knowledge.</b></div></div><div class="intro-copy"><div class="eyebrow"><i></i> Who we are</div><h2><?= e($aboutPage['hero_title'] ?? 'When agriculture grows, communities grow with it.') ?></h2><p><?= e($aboutPage['summary'] ?? '') ?></p><?php if (!empty($aboutSections[0]['body'])): ?><p><?= e($aboutSections[0]['body']) ?></p><?php endif; ?><a class="text-link" href="/about">Get to know ATA <span aria-hidden="true">→</span></a></div></div></section>
    <section class="pathways section-space"><div class="wrap"><div class="section-heading"><div><div class="eyebrow"><i></i> Find your path</div><h2>Practical work for people building what comes next.</h2></div><p>Whether you grow food, run an enterprise, study agriculture or build partnerships, find where to start.</p></div><div class="pathway-grid">
      <?php foreach (array_slice($sections, 0, 4) as $i => $pathway): $pathwayLink=trim((string)($pathway['link']??''),'/'); $pathwayLabels=['FARMERS','ENTERPRISES','STUDENTS','PARTNERS']; $pathwayIcons=['✳','◉','↗','⌂']; ?>
        <a class="pathway-card <?= $i===3 ? 'pathway-partner' : '' ?>" href="/<?= e($pathwayLink ?: 'contact') ?>"><span class="card-kicker"><?= e(str_pad((string)($i+1),2,'0',STR_PAD_LEFT)) ?> / <?= e($pathwayLabels[$i]??'COMMUNITY') ?></span><span class="pathway-icon"><?= e($pathwayIcons[$i]??'✳') ?></span><h3><?= e($pathway['heading']??'') ?></h3><p><?= e($pathway['body']??'') ?></p><span class="arrow-link">Explore <b>↗</b></span></a>
      <?php endforeach; ?>
    </div></div></section>
    <section class="program-overview section-space"><div class="wrap"><div class="section-heading"><div><div class="eyebrow"><i></i> What we do</div><h2>One mission. Five connected areas of work.</h2></div><a class="text-link" href="/programs">See all programmes <span aria-hidden="true">→</span></a></div><div class="program-list">
      <?php foreach ($programCards as $i => $card): $cardImage=safe_image_path((string)($card['image']??'')); $cardLink=trim((string)($card['link']??''),'/'); ?>
        <a class="program-row" href="/<?= e($cardLink ?: 'programs') ?>"><span class="program-number"><?= e(str_pad((string)($i+1),2,'0',STR_PAD_LEFT)) ?></span><?php if($cardImage): ?><img src="/<?= e($cardImage) ?>" alt="<?= e($card['alt']??'') ?>" loading="lazy"><?php endif; ?><span class="program-name"><?= e($card['heading']??'') ?></span><span class="program-desc"><?= e($card['body']??'') ?></span><span class="round-arrow">↗</span></a>
      <?php endforeach; ?>
    </div></div></section>
    <?php if ($currentProject): $currentImage=safe_image_path((string)$currentProject['hero_image']); ?><section class="current-project section-space"><div class="wrap current-project-inner"><div class="current-project-image"><?php if($currentImage): ?><img src="/<?= e($currentImage) ?>" alt="<?= e($currentProject['hero_alt']) ?>" loading="lazy"><?php endif; ?><span class="image-index">ATA / PARTNERSHIP</span></div><div class="current-project-copy"><div class="eyebrow eyebrow-light"><i></i> Current partnership</div><span class="project-overline">ECOPROSPERITY · WESTERN UGANDA</span><h2><?= e($currentProject['hero_title']) ?></h2><p><?= e($currentProject['summary']) ?></p><a class="button button-light" href="/projects/ecoprosperity">Explore the partnership <span aria-hidden="true">→</span></a></div></div></section><?php endif; ?>
    <section class="story-preview section-space"><div class="wrap"><div class="section-heading"><div><div class="eyebrow"><i></i> From the field</div><h2>Stories of enterprise, learning and local leadership.</h2></div><a class="text-link" href="/projects">View ATA projects <span aria-hidden="true">→</span></a></div><div class="story-grid"><?php foreach ($projectCards as $story): $storyImage=safe_image_path((string)($story['hero_image']??'')); ?><a class="story-card" href="/<?= e($story['slug']) ?>"><?php if($storyImage): ?><img src="/<?= e($storyImage) ?>" alt="<?= e($story['hero_alt']??'') ?>" loading="lazy"><?php endif; ?><span class="story-meta">PROJECT · ATA</span><h3><?= e($story['title']) ?></h3><span class="text-link">Explore the programme →</span></a><?php endforeach; ?></div></div></section>
    <section class="partner-strip"><div class="wrap"><div class="partner-strip-heading"><span class="eyebrow"><i></i> In good company</span><p>Working alongside a wider community of agriculture and tourism partners.</p></div><div class="partner-logo-row"><img src="/<?= e($partnerGoal) ?>" alt="GOAL partner logo" loading="lazy"><img src="/<?= e($partnerPelum) ?>" alt="PELUM Uganda partner logo" loading="lazy"><img src="/<?= e($partnerUtb) ?>" alt="Uganda Tourism Board partner logo" loading="lazy"></div></div></section>
  <?php else: ?>
    <section class="page-hero <?= $heroImage ? 'has-image' : '' ?>"><?php if ($heroImage): ?><img class="page-hero-image" src="/<?= e($heroImage) ?>" alt="<?= e($page['hero_alt'] ?? '') ?>"><?php endif; ?><div class="page-hero-shade"></div><div class="wrap page-hero-inner"><div class="eyebrow eyebrow-light"><i></i> <?= e(($page['page_type'] ?? '') === 'project' ? 'Project profile' : (($page['page_type'] ?? '') === 'program' ? 'Our work' : 'Agro-Tourism Association')) ?></div><h1><?= e($page['hero_title'] ?: $title) ?></h1><p><?= e($page['summary']) ?></p><div class="breadcrumbs"><a href="/">Home</a><span> / </span><?= e($title) ?></div></div></section>
    <?php if ($activeSlug === 'programs' || $activeSlug === 'projects'): ?>
      <section class="listing-section section-space"><div class="wrap"><div class="section-heading"><div><div class="eyebrow"><i></i> <?= $activeSlug === 'programs' ? 'Our programmes' : 'Project portfolio' ?></div><h2><?= $activeSlug === 'programs' ? 'Explore the areas where ATA works.' : 'Programmes supporting enterprise and livelihoods.' ?></h2></div><p><?= e($page['summary']) ?></p></div><div class="listing-grid">
        <?php foreach ($sections as $section): $slug = trim((string)($section['link'] ?? '')); $image = safe_image_path((string)($section['image'] ?? '')); ?>
          <a class="listing-card" href="/<?= e($slug) ?>"><?php if ($image): ?><img src="/<?= e($image) ?>" alt="<?= e($section['alt'] ?? '') ?>" loading="lazy"><?php endif; ?><div class="listing-card-copy"><span class="story-meta"><?= $activeSlug === 'programs' ? 'PROGRAMME' : 'PROJECT' ?></span><h3><?= e($section['heading'] ?? '') ?></h3><p><?= e($section['body'] ?? '') ?></p><span class="text-link">Explore <b>→</b></span></div></a>
        <?php endforeach; ?>
      </div></div></section>
    <?php elseif ($activeSlug === 'contact'): ?>
      <section class="contact-section section-space"><div class="wrap contact-grid"><div class="contact-copy"><div class="eyebrow"><i></i> Talk to our team</div><h2>Let’s find the right way to work together.</h2><p>Tell us whether you’re a farmer, student, enterprise or partner, and what you’d like to explore. The ATA team can direct your enquiry to the right programme.</p><div class="contact-detail"><span>Email</span><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></div><div class="contact-detail"><span>Call</span><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $phone)) ?>"><?= e($phone) ?></a></div><?php if ($wa): ?><div class="contact-detail"><span>WhatsApp</span><a href="https://wa.me/<?= e($wa) ?>">Message ATA ↗</a></div><?php endif; ?><div class="contact-detail"><span>Office</span><address><?= nl2br(e(site_setting('address', 'Plot 1890, Amans House, 3rd Floor, Suite 2C, Kireka, Kampala, Uganda'))) ?></address></div></div><div class="contact-panel"><span class="contact-panel-mark">ATA</span><h3>Start a conversation</h3><p>Share a short note by email and the team will help you find the next step.</p><a class="button" href="mailto:<?= e($email) ?>?subject=Enquiry%20for%20Agro-Tourism%20Association">Email the team ↗</a><small>For a faster response, include your district and the programme you’re asking about.</small></div></div></section>
    <?php else: ?>
      <section class="page-content section-space"><div class="wrap content-wrap">
        <?php if ($activeSlug === 'about'): ?><div class="about-lead"><span class="about-number">ATA</span><p>Agro-Tourism Association is an agribusiness and tourism development organization working across Uganda’s value chains. Since 2010, its work has connected practical enterprise skills, market opportunities and local visitor experiences.</p></div><?php endif; ?>
        <?php if ($activeSlug === 'internship-apprenticeship'): ?><aside class="notice-box"><strong>Planning an internship?</strong><p>Program availability, application steps, fees and travel arrangements can change. Contact ATA to confirm current details before making plans.</p><a class="text-link" href="/contact">Ask about the program →</a></aside><?php endif; ?>
        <?php if ($activeSlug === 'projects/ecoprosperity'): ?><div class="notice-box"><strong>Current partnership profile</strong><p>This profile reflects Swisscontact’s 2026 public announcement. ATA should update the page as delivery milestones and outcomes are confirmed.</p></div><?php endif; ?>
        <?php render_sections($sections); ?>
        <?php if ($activeSlug === 'about' || $activeSlug === 'programs'): ?><div class="editorial-cta"><div><span class="eyebrow eyebrow-light"><i></i> Next step</span><h2>Build a stronger rural enterprise with ATA.</h2></div><a class="button button-light" href="/contact">Talk to the team ↗</a></div><?php endif; ?>
      </div></section>
    <?php endif; ?>
    <section class="bottom-cta"><div class="wrap bottom-cta-inner"><div><span class="eyebrow eyebrow-light"><i></i> Let's grow together</span><h2>Have a farm, idea or partnership in mind?</h2><p>Connect with ATA and find a practical next step.</p></div><a class="button button-light" href="/contact">Contact ATA <span aria-hidden="true">↗</span></a></div></section>
  <?php endif; ?>
  </main>
  <footer class="site-footer"><div class="wrap footer-grid"><div class="footer-about"><a class="site-brand footer-brand" href="/"><img src="/<?= e($logo) ?>" alt="<?= e($brand) ?>"></a><p><?= e(site_setting('footer_text', 'Working alongside farmers, young people and rural enterprises to grow opportunity through agriculture and tourism.')) ?></p><div class="footer-social"><a href="https://www.linkedin.com/in/agro-tourism-association-9172a9232/" rel="noopener">LinkedIn ↗</a><a href="https://twitter.com/AgroTourism7" rel="noopener">X / Twitter ↗</a></div></div><div><h3>Explore</h3><a href="/about">About ATA</a><a href="/programs">Our programmes</a><a href="/projects">Projects</a><a href="/resources">Resources</a></div><div><h3>Get involved</h3><a href="/contract-farming">Farmers</a><a href="/internship-apprenticeship">Students</a><a href="/business-incubation">Rural enterprises</a><a href="/contact">Partners</a></div><div><h3>Contact</h3><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $phone)) ?>"><?= e($phone) ?></a><span><?= nl2br(e(site_setting('address', 'Kireka, Kampala, Uganda'))) ?></span></div></div><div class="wrap footer-bottom"><span>© <?= date('Y') ?> <?= e($brand) ?></span><a href="/admin/login">Site administration</a></div></footer>
</body>
</html>
