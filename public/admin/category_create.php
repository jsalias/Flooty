<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$TABLE = 'categories';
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
    $st = db()->prepare("INSERT INTO {$TABLE} (name, slug) VALUES (?,?)");
    $st->execute([$name, $slug]);
    redirect('categories.php');
  }
}
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="UTF-8"><title>Nueva categoría</title>
<link rel="stylesheet" href="assets/admin.css">
</head><body>
<?php include __DIR__ . '/partials_admin_nav.php'; ?>
<main class="container">
  <h2>Nueva categoría</h2>
  <?php if($msg): ?><p style="color:red"><?= $msg ?></p><?php endif; ?>

  <form method="post">
    <label>Nombre *</label><br>
    <input name="name" required><br><br>

    <label>Slug (opcional)</label><br>
    <input name="slug" placeholder="auto si se deja vacío"><br><br>

    <button >Guardar</button>
  </form>
</main>
</body></html>
