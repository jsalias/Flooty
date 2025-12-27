<?php
function save_uploads(array $fileInput): array {
  $c = require __DIR__ . '/../config/config.php';
  $dir = $c['app']['uploads_path'];
  if (!is_dir($dir)) mkdir($dir, 0775, true);
  $saved = [];
  for ($i=0; $i<count($fileInput['name']); $i++) {
    if ($fileInput['error'][$i] !== UPLOAD_ERR_OK) continue;
    $ext = pathinfo($fileInput['name'][$i], PATHINFO_EXTENSION) ?: 'jpg';
    $name = bin2hex(random_bytes(8)) . '.' . strtolower($ext);
    $dest = $dir . '/' . $name;
    if (move_uploaded_file($fileInput['tmp_name'][$i], $dest)) {
      $saved[] = $name;
    }
  }
  return $saved;
}
