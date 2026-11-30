<?php

$items = landing_items();
$fileLimit = (string) ini_get('upload_max_filesize');
$requestLimit = (string) ini_get('post_max_size');
$limitsOk = ini_bytes($fileLimit) >= LANDING_MAX_BYTES && ini_bytes($requestLimit) >= LANDING_MAX_BYTES;
?>
<div class="panel">
    <h2>Upload limits</h2>
    <p class="muted">
        Each photo or video can be up to <b>50 MB</b>.
        Server limit per file: <b><?= e($fileLimit) ?></b> · per upload: <b><?= e($requestLimit) ?></b>.
    </p>
    <?php if (!$limitsOk): ?>
        <p class="err">The server limit is still too low. Set upload_max_filesize = 64M and post_max_size = 256M in php.ini, then restart Apache.</p>
    <?php endif; ?>
</div>

<form method="post" action="?t=landing" enctype="multipart/form-data" class="panel form-card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="landing_upload">
    <h2>Landing media</h2>
    <p class="muted">Upload photos or videos for the customer landing screen. They play as a slideshow and fill the whole frame. Videos play with their sound after the customer taps the screen. Photos stay for 6 seconds.</p>
    <label>Photos or videos (JPG, PNG, WebP, MP4, or WebM, up to 50 MB each)
        <input type="file" name="media[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple required>
    </label>
    <button class="btn">Upload</button>
</form>

<div class="panel">
    <h2>Slideshow (<?= count($items) ?> of <?= LANDING_MAX_ITEMS ?>)</h2>
    <?php if (!$items): ?>
        <p class="muted">No media yet. The landing shows the default brand card.</p>
    <?php endif; ?>
    <div class="landing-grid">
        <?php foreach ($items as $n => $item): $src = url('uploads/landing/' . basename($item['file'])); ?>
            <div class="media-card">
                <?php if ($item['type'] === 'video'): ?>
                    <video src="<?= e($src) ?>" muted playsinline controls preload="metadata"></video>
                <?php else: ?>
                    <img src="<?= e($src) ?>" alt="">
                <?php endif; ?>
                <div class="media-meta">
                    <span><?= $n + 1 ?>. <?= e(ucfirst((string) $item['type'])) ?></span>
                    <span class="pill <?= $item['active'] ? 'paid' : 'void' ?>"><?= $item['active'] ? 'Showing' : 'Hidden' ?></span>
                </div>
                <div class="inline">
                    <form method="post" action="?t=landing">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="landing_toggle">
                        <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                        <button class="btn sm ghost"><?= $item['active'] ? 'Hide' : 'Show' ?></button>
                    </form>
                    <form method="post" action="?t=landing">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="landing_delete">
                        <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                        <button class="btn sm bad" data-confirm="Delete this media?">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>