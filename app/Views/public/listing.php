<?= $this->extend('public/layout') ?>
<?= $this->section('content') ?>
<section class="page-hero"><div class="container"><span class="eyebrow light">Universal Church of Christ</span><h1><?= esc($pageTitle) ?></h1><p><?= esc($intro) ?></p></div></section>
<div class="container section-pad"><div class="row g-4">
<?php foreach ($records as $record):
    $isPerson = in_array($table,['pastors','officers'],true);
    $title = $record['title'] ?? $record['full_name'] ?? $record['name'] ?? 'Church gathering';
    $description = $record['excerpt'] ?? $record['description'] ?? $record['bio'] ?? $record['address'] ?? '';
    $image = $record['image_path'] ?? $record['photo_path'] ?? $record['cover_image'] ?? '';
    $href = match ($table) {
        'announcements' => church_path('announcements/'.$record['slug']), 'events' => church_path('events/'.$record['slug']),
        'pastors' => church_path('pastors/'.$record['id']), 'officers' => church_path('officers/'.$record['id']),
        'church_locations' => church_path('locations/'.$record['slug']), default => '#',
    };
?><div class="col-sm-6 col-lg-4"><article class="content-card listing-card"><?php if ($image): ?><a class="card-image" href="<?= esc($href) ?>"><img src="<?= esc(preg_match('~^https://~i',$image) ? $image : church_path(ltrim($image,'/'))) ?>" alt="" loading="lazy"></a><?php else: ?><div class="card-image"><div class="image-placeholder"><i class="bi <?= $isPerson ? 'bi-person' : 'bi-journal-richtext' ?>"></i></div></div><?php endif ?><div class="content-card-body"><?php if (! empty($record['starts_at'])): ?><span class="small-date"><i class="bi bi-calendar3 me-1"></i><?= esc(date('M j, Y · g:i A',strtotime($record['starts_at']))) ?></span><?php elseif (! empty($record['published_at'])): ?><span class="small-date"><?= esc(date('M j, Y',strtotime($record['published_at']))) ?></span><?php elseif (! empty($record['position'])): ?><span class="small-date"><?= esc($record['position']) ?></span><?php endif ?><h2><a href="<?= esc($href) ?>"><?= esc($title) ?></a></h2><p><?= esc(mb_substr(trim(strip_tags($description)),0,170)) ?><?= mb_strlen(trim(strip_tags($description))) > 170 ? '…' : '' ?></p><?php if ($table==='events' && !empty($record['venue'])): ?><div class="card-meta"><i class="bi bi-geo-alt"></i> <?= esc($record['venue']) ?></div><?php endif ?><a class="text-link" href="<?= esc($href) ?>"><?= $table==='church_locations' ? 'Visit this congregation' : 'Read more' ?> <i class="bi bi-arrow-right"></i></a></div></article></div><?php endforeach ?>
<?php if (! $records): ?><div class="col-12"><div class="empty-state"><span class="empty-icon"><i class="bi bi-flower1"></i></span><h2><?= $site->ready ? 'More to come' : 'Website setup in progress' ?></h2><p><?= $site->ready ? 'There is no published content here just yet. Please check back soon.' : 'Connect the TiDB database and run the migrations to publish church content.' ?></p></div></div><?php endif ?>
</div></div>
<?= $this->endSection() ?>
