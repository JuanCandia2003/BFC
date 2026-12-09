<?php
$filename = $filename ?? null; $alt = (string)($alt ?? 'Imagen');
$size = max(24, (int)($size ?? 56)); $url = upload_image_url($filename);
?>
<span class="media-thumb" style="width:<?= $size ?>px;height:<?= $size ?>px" role="img" aria-label="<?= e($alt) ?>">
<?php if ($url !== ''): ?><img src="<?= e($url) ?>" alt="<?= e($alt) ?>" loading="lazy">
<?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg><?php endif; ?>
</span>
