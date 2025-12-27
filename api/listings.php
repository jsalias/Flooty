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
 * Obtiene un listing (sin columna images) + dueño y listado de imágenes desde listing_images.
 * Devuelve 'images' como arreglo de paths para compatibilidad en vistas.
 */
function get_listing(int $id): ?array {
  $stmt = db()->prepare('
    SELECT l.*, u.name AS owner_name, u.avatar AS owner_avatar
    FROM listings l
    JOIN users u ON u.id = l.user_id
    WHERE l.id = ? AND l.status <> "deleted"
    LIMIT 1
  ');
  $stmt->execute([$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) return null;

  // Traer imágenes desde listing_images
  $imgs = db()->prepare("SELECT path, is_cover FROM listing_images WHERE listing_id = ? ORDER BY is_cover DESC, id ASC");
  $imgs->execute([$id]);
  $row['images'] = $imgs->fetchAll(PDO::FETCH_ASSOC); // cada elemento: ['path'=>..., 'is_cover'=>0/1]

  return $row;
}

/**
 * Busca listings activos. Devuelve cover_path por LEFT JOIN a listing_images.
 * Firma: ($q, $cat, $city) para ser compatible con tu uso actual.
 */
function search_listings(?string $q, ?int $cat, ?string $city): array {
  $where  = ['l.status = "active"'];
  $params = [];

  if ($q) {
    // Si no tenés FULLTEXT, cambiamos a LIKE sobre título+desc
    $where[] = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
  }

  if ($cat) {
    $where[] = 'l.category_id = ?';
    $params[] = $cat;
  }

  if ($city) {
    $where[] = 'l.city LIKE ?';
    $params[] = "%{$city}%";
  }

  // Portada por JOIN (is_cover=1)
  $sql = "
    SELECT
      l.id, l.user_id, l.title, l.description, l.price_per_day, l.city, l.status, l.lat, l.lng, l.created_at,
      cov.path AS cover_path
    FROM listings l
    LEFT JOIN (
      SELECT listing_id, path
      FROM listing_images
      WHERE is_cover = 1
      GROUP BY listing_id
    ) AS cov ON cov.listing_id = l.id
    " . (count($where) ? "WHERE ".implode(' AND ', $where) : '') . "
    ORDER BY l.id DESC
    LIMIT 50
  ";

  $st = db()->prepare($sql);
  $st->execute($params);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);

  return $rows;
}

/**
 * Listado de mis anuncios (usuario logueado).
 */
function my_listings(int $uid): array {
  $st = db()->prepare('SELECT id, title, status, price_per_day FROM listings WHERE user_id = ? ORDER BY id DESC');
  $st->execute([$uid]);
  return $st->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Cambiar estado (activo/pausado/eliminado) verificando ownership.
 */
function update_listing_status(int $id, string $status): void {
  $allowed = ['active', 'paused', 'deleted'];
  if (!in_array($status, $allowed, true)) return;

  $st = db()->prepare('UPDATE listings SET status = ? WHERE id = ? AND user_id = ?');
  $st->execute([$status, $id, current_user()['id']]);
}
