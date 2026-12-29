<?php
require_once __DIR__ . '/feature_support.php';

// Accept only actual uploaded JPEG/PNG/WebP images; never use the client filename.
function hostelUploadImage(array $files, string $field): array {
    $file = $files[$field] ?? [];
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Choose an image (JPEG, PNG or WebP, maximum 2 MB).');
    }
    $size = filesize($file['tmp_name']);
    if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('The image must be no larger than 2 MB.');
    }
    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) throw new InvalidArgumentException('Could not read the uploaded image.');
    return hostelValidateImage($bytes);
}

function hostelValidateImage(string $bytes): array {
    if ($bytes === '' || strlen($bytes) > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('The image must be no larger than 2 MB.');
    }
    $info = @getimagesizefromstring($bytes);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    if (!$info || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ||
        ($info['mime'] ?? '') !== $mime || $info[0] < 1 || $info[1] < 1 ||
        $info[0] > 6000 || $info[1] > 6000 || $info[0] * $info[1] > 20000000) {
        throw new InvalidArgumentException('Upload a valid JPEG, PNG or WebP image within 6000 × 6000 pixels and 20 megapixels.');
    }
    return ['mime' => $mime, 'bytes' => $bytes];
}

function hostelStoreImage(PDO $db, string $sql, array $params, array $image): void {
    $image = hostelValidateImage($image['bytes'] ?? '');
    $stmt = $db->prepare($sql);
    $index = 1;
    foreach ($params as $value) {
        $stmt->bindValue($index++, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue($index++, $image['mime'], PDO::PARAM_STR);
    $stmt->bindValue($index, $image['bytes'], PDO::PARAM_LOB);
    $stmt->execute();
}

function hostelSendImage(array $image): void {
    if (!in_array($image['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
        http_response_code(404);
        return;
    }
    header('Content-Type: ' . $image['mime']);
    header('Content-Disposition: inline');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    if (is_resource($image['image_data'])) fpassthru($image['image_data']);
    else echo $image['image_data'];
}

function hostelDateTime($value): string {
    if (!is_string($value)) throw new InvalidArgumentException('Choose a valid date and time.');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
        throw new InvalidArgumentException('Choose a valid date and time.');
    }
    return $date->format('Y-m-d H:i:s');
}

function hostelLabel(string $status): string {
    return ucfirst(str_replace('_', ' ', $status));
}

function hostelRenderError(Throwable $e): void {
    if ($e instanceof InvalidArgumentException) {
        http_response_code(404);
        renderFeature('error', ['message' => $e->getMessage()]);
    } else {
        error_log($e->getMessage());
        http_response_code(500);
        renderFeature('error', ['message' => 'This feature could not load. Check the database configuration and run scripts/migrate.php followed by scripts/migrate_9_16_17.php.']);
    }
}

function hostelSaveError(Throwable $e): void {
    if ($e instanceof InvalidArgumentException) flash('error', $e->getMessage());
    else {
        error_log($e->getMessage());
        flash('error', 'Unable to save. Check the database setup and try again.');
    }
}
