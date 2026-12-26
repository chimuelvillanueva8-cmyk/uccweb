<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123c33">
    <title><?= esc($pageTitle ?? 'Home') ?> | <?= esc($settings['site_title'] ?? 'Universal Church of Christ') ?></title>
    <meta name="description" content="<?= esc($settings['tagline'] ?? 'A community of faith, hope, and service.') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?= church_path('assets/church-seal.png') ?>">
    <link rel="apple-touch-icon" href="<?= church_path('assets/church-seal.png') ?>">
    <link href="<?= church_path('assets/site.css') ?>" rel="stylesheet">
</head>
<body>
<?php
$currentPath = trim(service('uri')->getPath(), '/');
$isCurrentSection = static fn (string $section): bool => $section === ''
    ? $currentPath === ''
    : $currentPath === $section || str_starts_with($currentPath, $section . '/');
?>
<header class="site-header">
    <div class="topline"><div class="container d-flex justify-content-between"><span><i class="bi bi-sun me-2"></i>A place to belong, believe, and serve.</span><a href="<?= church_path('admin/login') ?>">Admin portal <i class="bi bi-arrow-up-right ms-1"></i></a></div></div>
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container py-2">
            <a class="navbar-brand d-flex align-items-center gap-3" href="<?= church_path('/') ?>">
                <img class="brand-mark" src="<?= church_path('assets/church-seal.png') ?>" alt="Universal Church of Christ seal"><span class="brand-name"><?= esc($settings['site_title'] ?? 'Universal Church of Christ') ?><small>FAITH · FELLOWSHIP · SERVICE</small></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item"><a class="nav-link" href="<?= church_path('/') ?>" <?= $isCurrentSection('') ? 'aria-current="page"' : '' ?>>Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= church_path('announcements') ?>" <?= $isCurrentSection('announcements') ? 'aria-current="page"' : '' ?>>Announcements</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= church_path('events') ?>" <?= $isCurrentSection('events') ? 'aria-current="page"' : '' ?>>Events</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= church_path('pastors') ?>" <?= $isCurrentSection('pastors') ? 'aria-current="page"' : '' ?>>Our pastors</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= church_path('officers') ?>" <?= $isCurrentSection('officers') ? 'aria-current="page"' : '' ?>>Leadership</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= church_path('gallery') ?>" <?= $isCurrentSection('gallery') ? 'aria-current="page"' : '' ?>>Gallery</a></li>
                    <li class="nav-item"><a class="btn btn-evergreen ms-lg-2<?= $isCurrentSection('locations') ? ' nav-current' : '' ?>" href="<?= church_path('locations') ?>" <?= $isCurrentSection('locations') ? 'aria-current="page"' : '' ?>>Find a church <i class="bi bi-arrow-right ms-2"></i></a></li>
                </ul>
            </div>
        </div>
    </nav>
</header>
<main><?= $this->renderSection('content') ?></main>
<footer class="site-footer">
    <div class="container footer-main"><div class="row g-5">
        <div class="col-lg-5"><a class="footer-brand" href="<?= church_path('/') ?>"><img class="brand-mark" src="<?= church_path('assets/church-seal.png') ?>" alt=""><span><?= esc($settings['site_title'] ?? 'Universal Church of Christ') ?></span></a><p class="mt-3 mb-0 footer-muted"><?= esc($settings['tagline'] ?? '') ?></p></div>
        <div class="col-6 col-lg-2"><h6>Explore</h6><a href="<?= church_path('announcements') ?>">News</a><a href="<?= church_path('events') ?>">Events</a><a href="<?= church_path('gallery') ?>">Gallery</a></div>
        <div class="col-6 col-lg-2"><h6>Our church</h6><a href="<?= church_path('pastors') ?>">Our pastors</a><a href="<?= church_path('officers') ?>">Leadership</a><a href="<?= church_path('locations') ?>">Locations</a></div>
        <div class="col-lg-3"><h6>Connect</h6><?php if (! empty($settings['contact_email'])): ?><a href="mailto:<?= esc($settings['contact_email']) ?>"><?= esc($settings['contact_email']) ?></a><?php endif ?><?php if (! empty($settings['contact_phone'])): ?><a href="tel:<?= esc(preg_replace('/[^+0-9]/','',$settings['contact_phone'])) ?>"><?= esc($settings['contact_phone']) ?></a><?php endif ?><?php if (! empty($settings['address'])): ?><p class="footer-muted mt-2 mb-0"><?= nl2br(esc($settings['address'])) ?></p><?php endif ?></div>
    </div></div>
    <div class="footer-bottom"><div class="container d-flex flex-column flex-md-row justify-content-between gap-2"><span>© <?= date('Y') ?> <?= esc($settings['site_title'] ?? 'Universal Church of Christ') ?>.</span><span><?= esc($settings['footer_text'] ?? 'Growing together in faith and service.') ?></span></div></div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="<?= church_path('assets/site.js') ?>" defer></script>
</body>
</html>
