<?php

/**
 * Guarda múltiples uploads desde un <input name="images[]">
 * Devuelve un array con los nombres de archivo guardados (NO la URL).
 *
 * Requisitos:
 * - config.php debe tener app.uploads_dir (ruta física)
 * - la carpeta debe existir o se creará
 */
function save_uploads(array $images): array {
  $config = require __DIR__ . '/../config/config.php';

  $uploadsDir = rtrim((string)($config['app']['uploads_dir'] ?? ''), '/\\');
  if ($uploadsDir === '') {
    error_log("save_uploads: falta config app.uploads_dir");
    return [];
  }

  if (!is_dir($uploadsDir)) {
    if (!@mkdir($uploadsDir, 0775, true)) {
      error_log("save_uploads: no se pudo crear uploadsDir: " . $uploadsDir);
      return [];
    }
  }

  if (!is_writable($uploadsDir)) {
    error_log("save_uploads: uploadsDir NO es escribible: " . $uploadsDir);
    return [];
  }

  $allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
  ];

  $maxSize = 5 * 1024 * 1024; // 5MB
  $saved = [];

  // Normalizar (por si llega como single file)
  $names = $images['name'] ?? [];
  $tmps  = $images['tmp_name'] ?? [];
  $errs  = $images['error'] ?? [];
  $sizes = $images['size'] ?? [];

  if (!is_array($tmps)) {
    // Caso rarísimo: 1 solo archivo sin []
    $names = [$names];
    $tmps  = [$tmps];
    $errs  = [$errs];
    $sizes = [$sizes];
  }

  $count = min(5, count($tmps)); // máx 5

  for ($i = 0; $i < $count; $i++) {
    $tmp  = (string)($tmps[$i] ?? '');
    $err  = (int)($errs[$i] ?? UPLOAD_ERR_NO_FILE);
    $size = (int)($sizes[$i] ?? 0);

    if ($err !== UPLOAD_ERR_OK) {
      // Log útil para debug (si querés verlo en logs)
      // error_log("save_uploads: upload error=$err en index=$i");
      continue;
    }

    if ($tmp === '' || !is_uploaded_file($tmp)) {
      // error_log("save_uploads: tmp inválido o no subido (index=$i) tmp=$tmp");
      continue;
    }

    if ($size <= 0 || $size > $maxSize) {
      // error_log("save_uploads: size inválido index=$i size=$size");
      continue;
    }

    $mime = @mime_content_type($tmp);
    if (!$mime || !isset($allowed[$mime])) {
      // error_log("save_uploads: mime no permitido index=$i mime=$mime");
      continue;
    }

    $ext = $allowed[$mime];

    // Nombre único
    $filename = 'img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

    if (@move_uploaded_file($tmp, $dest)) {
      $saved[] = $filename;
    } else {
      error_log("save_uploads: move_uploaded_file falló (dest=$dest)");
    }
  }

  return $saved;
}
