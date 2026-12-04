<?php
/**
 * Safe upload handling for cover images and PDFs.
 *
 * - The real file type is detected from the file contents (finfo), never from the
 *   client-supplied name or MIME type.
 * - Files get a random name with an extension chosen by us.
 * - Files are stored under uploads/, where .htaccess disables any script execution.
 */
defined('APP_ROOT') || exit;

const UPLOAD_KINDS = [
    'image' => [
        'dir'   => 'uploads/covers',
        'types' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
        'size'  => 'uploads.max_image_bytes',
        'label' => 'JPG, PNG or WebP image',
    ],
    'pdf' => [
        'dir'   => 'uploads/files',
        'types' => ['application/pdf' => 'pdf'],
        'size'  => 'uploads.max_pdf_bytes',
        'label' => 'PDF document',
    ],
];

/**
 * Validate and store an uploaded file.
 *
 * @return array{0: ?string, 1: ?string} [relative path or null, error message or null].
 *         [null, null] means "no file was uploaded".
 */
function handle_upload(string $field, string $kind): array
{
    if (!isset(UPLOAD_KINDS[$kind])) {
        throw new InvalidArgumentException("Unknown upload kind $kind");
    }
    $spec = UPLOAD_KINDS[$kind];
    $file = $_FILES[$field] ?? null;

    if (!$file || !isset($file['error']) || is_array($file['error'])) {
        return [null, null];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    $maxBytes = (int) config($spec['size']);
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return [null, 'The file is larger than the server allows (max ' . format_bytes(min($maxBytes, ini_bytes('upload_max_filesize'))) . ').'];
        case UPLOAD_ERR_PARTIAL:
            return [null, 'The upload was interrupted. Please try again.'];
        default:
            return [null, 'The server could not receive the file (error code ' . (int) $file['error'] . ').'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return [null, 'Invalid upload.'];
    }
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
        return [null, 'The file must be smaller than ' . format_bytes($maxBytes) . '.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($spec['types'][$mime])) {
        return [null, 'Please upload a ' . $spec['label'] . ' (the selected file looks like "' . $mime . '").'];
    }
    if ($kind === 'image' && @getimagesize($file['tmp_name']) === false) {
        return [null, 'The image file appears to be corrupt.'];
    }
    if ($kind === 'pdf') {
        $fh   = fopen($file['tmp_name'], 'rb');
        $head = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($head !== '%PDF-') {
            return [null, 'The file is not a valid PDF.'];
        }
    }

    $dir = APP_ROOT . '/' . $spec['dir'];
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return [null, 'Upload folder is not writable. Please contact the site administrator.'];
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $spec['types'][$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Could not save the uploaded file.'];
    }
    @chmod($dir . '/' . $name, 0644);
    return [$spec['dir'] . '/' . $name, null];
}

/** Delete a previously uploaded file. Only files inside uploads/ are ever removed. */
function delete_upload(?string $relative): void
{
    if (!$relative || strpos($relative, 'uploads/') !== 0 || strpos($relative, '..') !== false) {
        return;
    }
    $path = APP_ROOT . '/' . $relative;
    if (is_file($path)) {
        @unlink($path);
    }
}

function ini_bytes(string $key): int
{
    $v = trim((string) ini_get($key));
    $n = (int) $v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;
        // no break
        case 'm': $n *= 1024;
        // no break
        case 'k': $n *= 1024;
    }
    return $n > 0 ? $n : PHP_INT_MAX;
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    return round($bytes / 1024) . ' KB';
}
