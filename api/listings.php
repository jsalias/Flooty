<?php
require_once __DIR__ . '/uploads.php';


/**
 * Crea un listing sin columna 'images' y sube fotos a listing_images.
 * La primera imagen queda como portada (is_cover=1).
 */
function create_listing(array $data, array $files): array {
  $user = current_user();
  if (!$user) { return ['ok'=>false, 'error'=>'Debe iniciar sesión']; }

  $category_id   = isset($data['category_id']) && $data['category_id'] !== '' ? (int)$data['category_id'] : null;
  $title         = trim($data['title'] ?? '');
  $description   = trim($data['description'] ?? '');
  $price_per_day = isset($data['price_per_day']) ? (float)$data['price_per_day'] : 0.0;
  $deposit       = isset($data['deposit']) && $data['deposit'] !== '' ? (float)$data['deposit'] : 0.0;
  $city          = trim($data['city'] ?? '');
  $address       = trim($data['address'] ?? '');
  $lat           = ($data['lat'] ?? '') !== '' ? (float)$data['lat'] : null;
  $lng           = ($data['lng'] ?? '') !== '' ? (float)$data['lng'] : null;

  if ($title === '' || $price_per_day <= 0) {
    return ['ok'=>false, 'error'=>'Título y precio por día son obligatorios'];
  }

  $sql = "INSERT INTO listings
            (user_id, category_id, title, description, price_per_day, deposit, city, address, lat, lng, status)
          VALUES
            (?,       ?,           ?,     ?,           ?,            ?,       ?,    ?,       ?,   ?,   'active')";
  $st = db()->prepare($sql);
  $st->execute([
    (int)$user['id'],
    $category_id,
    $title,
    $description,
    $price_per_day,
    $deposit,
    $city !== '' ? $city : null,
    $address !== '' ? $address : null,
    $lat,
    $lng
  ]);

  $listingId = (int)db()->lastInsertId();

  // Guardar imágenes (opcional)
  $paths = [];
  if (!empty($files['images']['name'][0])) {
    $paths = save_uploads($files['images']); // devuelve array de rutas/nombres
  }

  if (!empty($paths)) {
    $ins = db()->prepare("INSERT INTO listing_images (listing_id, path, is_cover) VALUES (?,?,?)");
    foreach ($paths as $i => $p) {
      $ins->execute([$listingId, $p, $i === 0 ? 1 : 0]);
    }
  }

  return ['ok'=>true, 'id'=>$listingId];
}

/**
 * Obtiene un listing + dueño + imágenes desde listing_images.
 *
 * Reglas de visibilidad:
 * - Público (no logueado): SOLO status='active'
 * - Logueado y dueño: active/paused (pero NO deleted)
 * - Logueado pero NO dueño: SOLO active
 */
function get_listing(int $id): ?array {
  $user = current_user();
  $uid  = (int)($user['id'] ?? 0);

  // 1) Traer el listing y dueño
  $stmt = db()->prepare('
    SELECT l.*, u.name AS owner_name, u.avatar AS owner_avatar
    FROM listings l
    JOIN users u ON u.id = l.user_id
    WHERE l.id = ?
    LIMIT 1
  ');
  $stmt->execute([$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) return null;

  $status = (string)($row['status'] ?? '');
  $ownerId = (int)($row['user_id'] ?? 0);

  // 2) Aplicar reglas de visibilidad
  // Nunca mostrar deleted
  if ($status === 'deleted') return null;

  // Si NO es dueño -> solo active
  if ($uid === 0 || $uid !== $ownerId) {
    if ($status !== 'active') return null;
  }
  // Si es dueño -> puede ver active y paused (ya filtramos deleted arriba)

  // 3) Traer imágenes desde listing_images
  $imgs = db()->prepare("
    SELECT path, is_cover
    FROM listing_images
    WHERE listing_id = ?
    ORDER BY is_cover DESC, id ASC
  ");
  $imgs->execute([$id]);
  $row['images'] = $imgs->fetchAll(PDO::FETCH_ASSOC);

  return $row;
}

/**
 * Busca listings activos según filtros: palabra clave, categoría, ciudad y precio máximo.
 */
function search_listings(?string $q, ?int $cat, ?string $city, ?float $max_price = null): array {
  $where  = ['l.status = "active"'];
  $params = [];

  // Filtro por palabra clave (puede venir null o '')
  if ($q !== null && $q !== '') {
    $where[] = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
  }

  // Filtro por categoría
  if ($cat !== null && $cat > 0) {
    $where[] = 'l.category_id = ?';
    $params[] = $cat;
  }

  // Filtro por ciudad (puede venir null o '')
  if ($city !== null && $city !== '') {
    $where[] = 'l.city LIKE ?';
    $params[] = "%{$city}%";
  }

  // Filtro por precio máximo (puede venir null)
  if ($max_price !== null && $max_price > 0) {
    $where[] = 'l.price_per_day <= ?';
    $params[] = $max_price;
  }

  // Siempre hay al menos 1 condición por el status
  $sql = "
    SELECT
      l.id, l.user_id, l.title, l.description, l.price_per_day,
      l.city, l.status, l.created_at,
      cov.path AS cover_path
    FROM listings l
    LEFT JOIN (
      SELECT listing_id, path
      FROM listing_images
      WHERE is_cover = 1
      GROUP BY listing_id
    ) AS cov ON cov.listing_id = l.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY l.id DESC
    LIMIT 500
  ";

  $st = db()->prepare($sql);
  $st->execute($params);
  return $st->fetchAll(PDO::FETCH_ASSOC);
}


/**
 * Listado de mis anuncios (usuario logueado).
 * (Opcional) oculta deleted.
 */
function my_listings(int $uid): array {
  $st = db()->prepare("
    SELECT id, title, status, price_per_day
    FROM listings
    WHERE user_id = ? AND status <> 'deleted'
    ORDER BY id DESC
  ");
  $st->execute([$uid]);
  return $st->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Cambiar estado (activo/pausado/eliminado) verificando ownership.
 */
function update_listing_status(int $id, string $status): void {
  $allowed = ['active', 'paused', 'deleted'];
  if (!in_array($status, $allowed, true)) return;

  $user = current_user();
  $uid = (int)($user['id'] ?? 0);
  if (!$uid) return;

  $st = db()->prepare('UPDATE listings SET status = ? WHERE id = ? AND user_id = ?');
  $st->execute([$status, $id, $uid]);
}
