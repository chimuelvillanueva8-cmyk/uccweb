<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php helper('form'); ?>
<div class="panel form-panel">
    <div class="form-intro"><span class="admin-eyebrow">PUBLIC WEBSITE</span><h2>Make the website your own.</h2><p>These details are displayed publicly. Content is escaped before rendering.</p></div>
    <form method="post" action="<?= church_path('admin/settings') ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <?php foreach ($fields as $key => $label): $multiline = in_array($key, ['intro','service_times','address','footer_text'], true); ?>
            <div class="col-12 <?= $multiline ? '' : 'col-md-6' ?>">
                <label class="form-label" for="<?= esc($key) ?>"><?= esc($label) ?><?= $key === 'site_title' ? '<span class="required-star"> *</span>' : '' ?></label>
                <?php if ($multiline): ?>
                    <textarea class="form-control" name="<?= esc($key) ?>" id="<?= esc($key) ?>" rows="<?= $key === 'intro' ? 4 : 2 ?>"><?= esc(old($key, $values[$key] ?? '')) ?></textarea>
                <?php else: ?>
                    <input class="form-control" name="<?= esc($key) ?>" id="<?= esc($key) ?>" value="<?= esc(old($key, $values[$key] ?? '')) ?>" <?= $key === 'contact_email' ? 'type="email"' : 'type="text"' ?> <?= $key === 'site_title' ? 'required maxlength="180"' : '' ?>>
                <?php endif ?>
            </div>
            <?php endforeach ?>
        </div>
        <div class="form-actions"><button class="btn btn-admin" type="submit"><i class="bi bi-check2 me-2"></i>Save website settings</button></div>
    </form>
</div>
<?= $this->endSection() ?>
