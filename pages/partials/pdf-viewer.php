<?php
defined('APP_ROOT') || exit;
/** @var string $pdf relative path; @var string $label */
$pdfUrl = asset($pdf);
$exists = is_file(APP_ROOT . '/' . $pdf);
?>
<?php if ($exists): ?>
    <div class="pdf-viewer">
        <iframe src="<?= e($pdfUrl) ?>" title="<?= e($label) ?>" loading="lazy"></iframe>
    </div>
    <p class="btn-row">
        <a class="btn btn-primary" href="<?= e($pdfUrl) ?>" target="_blank" rel="noopener"><i class="far fa-file-pdf" aria-hidden="true"></i> Open PDF</a>
        <a class="btn btn-outline" href="<?= e($pdfUrl) ?>" download><i class="fas fa-download" aria-hidden="true"></i> Download</a>
    </p>
<?php else: ?>
    <p class="empty-state">This document is currently unavailable.</p>
<?php endif; ?>
