<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$TABLE = 'categories';
$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('categories.php');

$st = db()->prepare("SELECT * FROM {$TABLE} WHERE id=?");
$st->execute([$id]);
$cat = $st->fetch(PDO::FETCH_ASSOC);
if (!$cat) redirect('categories.php');

$msg = null;

function slugify(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('/[^a-z0-9]+/','-',$s);
  return trim($s,'-') ?: 'categoria';
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
  $name = trim($_POST['name'] ?? '');
  $slug = trim($_POST['slug'] ?? '');
  if (!$name) {
    $msg = "⚠️ El nombre es obligatorio";
  } else {
    if ($slug==='') $slug = slugify($name);
    $st = db()->prepare("UPDATE {$TABLE} SET name=?, slug=? WHERE id=?");
    $st->execute([$name, $slug, $id]);
    redirect('categories.php');
  }
}
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="UTF-8"><title>Editar categoría</title>
<link rel="stylesheet" href="assets/admin.css">
</head><body>
<?php include __DIR__ . '/partials_admin_nav.php'; ?>
<main class="container">
  <h2>Editar categoría (ID <?= $cat['id'] ?>)</h2>
  <?php if($msg): ?><p style="color:red"><?= $msg ?></p><?php endif; ?>

  <form method="post">
    <label>Nombre *</label><br>
    <input name="name" value="<?= htmlspecialchars($cat['name']) ?>" required><br><br>

    <label>Slug</label><br>
    <input name="slug" value="<?= htmlspecialchars($cat['slug']) ?>"><br><br>

    <button>Guardar</button>
  </form>
</main>
</body></html>
