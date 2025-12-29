<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_login();

$u = current_user();
$userId = (int) ($u['id'] ?? 0);
if (!$userId) redirect(base_url('login.php'));

$msg = '';
$err = '';

/* =========================
   ACTUALIZAR PERFIL (Mis datos)
========================= */
if (is_post() && ($_POST['action'] ?? '') === 'update_profile') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'CSRF inválido';
  } else {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($name === '') {
      $err = 'El nombre no puede estar vacío.';
    } else {
      try {
        $up = db()->prepare("UPDATE users SET name=?, phone=? WHERE id=? LIMIT 1");
        $up->execute([$name, $phone, $userId]);
      } catch (Throwable $e) {
        $up = db()->prepare("UPDATE users SET name=? WHERE id=? LIMIT 1");
        $up->execute([$name, $userId]);
      }

      $_SESSION['user']['name'] = $name;
      $_SESSION['user']['phone'] = $phone;

      $msg = 'Perfil actualizado correctamente.';
    }
  }
}

/* =========================
   CAMBIAR CONTRASEÑA
========================= */
if (is_post() && ($_POST['action'] ?? '') === 'change_password') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'CSRF inválido';
  } else {
    $current = (string) ($_POST['current_password'] ?? '');
    $new1 = (string) ($_POST['new_password'] ?? '');
    $new2 = (string) ($_POST['new_password_confirm'] ?? '');

    if ($current === '' || $new1 === '' || $new2 === '') {
      $err = 'Completá todos los campos de contraseña.';
    } elseif ($new1 !== $new2) {
      $err = 'La nueva contraseña no coincide.';
    } elseif (strlen($new1) < 8) {
      $err = 'La nueva contraseña debe tener mínimo 8 caracteres.';
    } else {
      $st = db()->prepare("SELECT password_hash FROM users WHERE id=? LIMIT 1");
      $st->execute([$userId]);
      $row = $st->fetch(PDO::FETCH_ASSOC);

      if (!$row || empty($row['password_hash']) || !password_verify($current, $row['password_hash'])) {
        $err = 'Tu contraseña actual no es correcta.';
      } else {
        $newHash = password_hash($new1, PASSWORD_DEFAULT);
        db()->prepare("UPDATE users SET password_hash=? WHERE id=? LIMIT 1")->execute([$newHash, $userId]);
        $msg = 'Contraseña actualizada.';
      }
    }
  }
}

/* =========================
   CANCELAR RESERVA (solo pending)
========================= */
if (is_post() && ($_POST['action'] ?? '') === 'cancel_booking') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'CSRF inválido.';
  } else {
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    $st = db()->prepare("
      SELECT id
      FROM bookings
      WHERE id=? AND renter_id=? AND status='pending'
      LIMIT 1
    ");
    $st->execute([$bookingId, $userId]);

    if (!$st->fetch()) {
      $err = 'No se puede cancelar esta reserva.';
    } else {
      db()->prepare("
        UPDATE bookings
        SET status='cancelled'
        WHERE id=?
      ")->execute([$bookingId]);

      $msg = 'Reserva cancelada correctamente.';
      header('Location: ' . base_url('profile.php?tab=reservas'));
      exit;
    }
  }
}

/* =========================
   CAMBIAR ESTADO ANUNCIO (active <-> paused)
========================= */
if (is_post() && ($_POST['action'] ?? '') === 'toggle_listing_status') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'CSRF inválido.';
  } else {
    $listingId = (int) ($_POST['listing_id'] ?? 0);

    $st = db()->prepare("SELECT status FROM listings WHERE id=? AND user_id=? LIMIT 1");
    $st->execute([$listingId, $userId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      $err = 'No se encontró el anuncio.';
    } else {
      $current = (string)($row['status'] ?? 'active');

      if ($current === 'deleted') {
        $err = 'No podés cambiar el estado de un anuncio eliminado.';
      } else {
        $newStatus = ($current === 'active') ? 'paused' : 'active';
        db()->prepare("UPDATE listings SET status=? WHERE id=? AND user_id=? LIMIT 1")
          ->execute([$newStatus, $listingId, $userId]);

        $msg = 'Estado del anuncio actualizado.';
        header('Location: ' . base_url('profile.php?tab=anuncios'));
        exit;
      }
    }
  }
}

/* =========================
   ELIMINAR ANUNCIO (soft delete -> status=deleted)
========================= */
if (is_post() && ($_POST['action'] ?? '') === 'delete_listing') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'CSRF inválido.';
  } else {
    $listingId = (int) ($_POST['listing_id'] ?? 0);

    $st = db()->prepare("SELECT id FROM listings WHERE id=? AND user_id=? LIMIT 1");
    $st->execute([$listingId, $userId]);

    if (!$st->fetch()) {
      $err = 'No se puede eliminar este anuncio.';
    } else {
      db()->prepare("UPDATE listings SET status='deleted' WHERE id=? AND user_id=? LIMIT 1")
        ->execute([$listingId, $userId]);

      $msg = 'Anuncio eliminado.';
      header('Location: ' . base_url('profile.php?tab=anuncios'));
      exit;
    }
  }
}

/* =========================
   MIS ANUNCIOS
   (Ocultamos deleted para que no moleste en la lista)
========================= */
$stListings = db()->prepare("
  SELECT id, title, price_per_day, status
  FROM listings
  WHERE user_id=? AND status <> 'deleted'
  ORDER BY id DESC
");
$stListings->execute([$userId]);
$myListings = $stListings->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   MIS RESERVAS
========================= */
$stBookings = db()->prepare("
  SELECT
    b.id,
    b.listing_id,
    b.start_date,
    b.end_date,
    b.days,
    b.total_amount,
    b.status,
    l.title AS listing_title
  FROM bookings b
  JOIN listings l ON l.id = b.listing_id
  WHERE b.renter_id = ?
  ORDER BY b.created_at DESC
");
$stBookings->execute([$userId]);
$myBookings = $stBookings->fetchAll(PDO::FETCH_ASSOC);

$tab = $_GET['tab'] ?? 'reservas';
$tab = in_array($tab, ['reservas', 'anuncios', 'datos'], true) ? $tab : 'reservas';

$u = current_user();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Mi cuenta — Footy</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .wrap { max-width: 1100px; margin: 24px auto; padding: 16px }
    .hello { margin: 0 0 14px; font-size: 28px }
    .tabs { display:flex; gap:10px; flex-wrap:wrap; margin:10px 0 16px }
    .tabbtn{
      border:1px solid #111; background:#fff; color:#111;
      padding:10px 14px; border-radius:8px; cursor:pointer;
      font-weight:600; font-family:Poppins,system-ui,-apple-system,sans-serif; font-size:medium;
    }
    .tabbtn.active{ background:#111; color:#fff }
    .panel{ display:none }
    .panel.active{ display:block }
    .card{ border:1px solid #ddd; border-radius:14px; padding:16px; background:#fff }
    .table-wrap{ overflow:auto }
    table{ width:100%; border-collapse:collapse }
    th,td{ padding:10px; border-bottom:1px solid #eee; text-align:left; white-space:nowrap }
    th{ font-weight:700 }
    .muted{ color:#666; font-size:14px }
    .alert{ padding:10px; border-radius:10px; border:1px solid #ddd; background:#fff; margin:10px 0 }
    .alert.ok{ background:#e6ffed; border-color:#a6f3a6 }
    .alert.err{ background:#ffecec; border-color:#f5aca6 }
    .row{ display:flex; gap:12px; flex-wrap:wrap }
    .row>*{ flex:1 1 240px }
    label{ display:block; font-weight:700; margin:10px 0 6px }
    input{ width:100%; padding:10px; border:1px solid #ccc; border-radius:8px }

    .btn{
      display:inline-block; padding:10px 14px; border-radius:8px;
      background:#111; color:#fff; text-decoration:none; border:0; cursor:pointer;
      font-family:Poppins,system-ui,-apple-system,sans-serif; font-size:medium;
    }
    .btn.ghost{ background:#fff; color:#111; border:1px solid #111 }
    .btn.small{ padding:8px 10px; font-size:13px }
    .btn.danger{ background:#b11a1a; color:#fff }
    .btn.danger:hover{ filter:brightness(0.95) }

    .badge{ display:inline-block; padding:4px 8px; border-radius:999px; font-size:12px; background:#111; color:#fff }
    .badge.paused{ background:#c07a00 }
    .badge.deleted{ background:#b11a1a }
    .badge.cancelled{ background:#999 }

    .actions-inline{ display:flex; gap:8px; flex-wrap:wrap; align-items:center }
  </style>
</head>

<body>
  <?php include __DIR__ . '/partials_nav2.php'; ?>

  <main class="wrap">
    <h1 class="hello">Hola, <?= sanitize($u['name'] ?? '') ?></h1>

    <?php if ($msg): ?><div class="alert ok">✅ <?= sanitize($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert err">⚠️ <?= sanitize($err) ?></div><?php endif; ?>

    <div class="tabs" role="tablist">
      <button class="tabbtn <?= $tab === 'reservas' ? 'active' : '' ?>" type="button" data-tab="reservas">Mis reservas</button>
      <button class="tabbtn <?= $tab === 'anuncios' ? 'active' : '' ?>" type="button" data-tab="anuncios">Mis anuncios</button>
      <button class="tabbtn <?= $tab === 'datos' ? 'active' : '' ?>" type="button" data-tab="datos">Mis datos</button>
    </div>

    <!-- ===================== Mis reservas ===================== -->
    <section class="panel <?= $tab === 'reservas' ? 'active' : '' ?>" id="tab-reservas">
      <div class="card">
        <h2 style="margin-top:0">Mis reservas</h2>

        <?php if (!$myBookings): ?>
          <p class="muted">No tenés reservas todavía.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Objeto</th>
                  <th>Desde</th>
                  <th>Hasta</th>
                  <th>Días</th>
                  <th>Total</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($myBookings as $b): ?>
                  <tr>
                    <td>
                      <a href="<?= base_url('listing.php?id=' . (int) $b['listing_id']) ?>">
                        <?= sanitize($b['listing_title'] ?? ('Anuncio #' . (int) $b['listing_id'])) ?>
                      </a>
                    </td>
                    <td><?= sanitize($b['start_date'] ?? '') ?></td>
                    <td><?= sanitize($b['end_date'] ?? '') ?></td>
                    <td><?= (int) ($b['days'] ?? 0) ?></td>
                    <td>€<?= number_format((float) ($b['total_amount'] ?? 0), 2) ?></td>
                    <td>
                      <span class="badge <?= ($b['status'] ?? '') === 'cancelled' ? 'cancelled' : '' ?>">
                        <?= sanitize($b['status'] ?? '') ?>
                      </span>
                    </td>
                    <td>
                      <?php if (($b['status'] ?? '') === 'pending'): ?>
                        <div class="actions-inline">
                          <a class="btn small ghost" href="<?= base_url('booking-edit.php?id=' . (int) $b['id']) ?>">Modificar</a>

                          <form method="post" action="<?= base_url('profile.php?tab=reservas') ?>"
                                onsubmit="return confirm('¿Cancelar esta reserva?')" style="margin:0">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="cancel_booking">
                            <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                            <button class="btn small danger" type="submit">Cancelar</button>
                          </form>
                        </div>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===================== Mis anuncios ===================== -->
    <section class="panel <?= $tab === 'anuncios' ? 'active' : '' ?>" id="tab-anuncios">
      <div class="card">
        <h2 style="margin-top:0">Mis anuncios</h2>

        <?php if (!$myListings): ?>
          <p class="muted">No tenés anuncios todavía.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Título</th>
                  <th>Precio</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($myListings as $l): ?>
                  <?php
                    $status = (string) ($l['status'] ?? 'active');
                    $badgeClass = $status === 'paused' ? 'paused' : '';
                  ?>
                  <tr>
                    <td>
                      <a href="<?= base_url('listing.php?id=' . (int) $l['id']) ?>">
                        <?= sanitize($l['title'] ?? '') ?>
                      </a>
                    </td>
                    <td>€<?= number_format((float) ($l['price_per_day'] ?? 0), 2) ?>/día</td>
                    <td><span class="badge <?= $badgeClass ?>"><?= sanitize($status) ?></span></td>

                    <td>
                      <div class="actions-inline">
                        <a class="btn small ghost" href="<?= base_url('my-listing-edit.php?id=' . (int) $l['id']) ?>">Editar</a>
                        <a class="btn small ghost" href="<?= base_url('my-listing-images.php?listing_id=' . (int) $l['id']) ?>">Imágenes</a>
                        <a class="btn small ghost" href="<?= base_url('listing.php?id=' . (int) $l['id']) ?>">Ver</a>

                        <!-- CAMBIAR ESTADO -->
                        <form method="post" action="<?= base_url('profile.php?tab=anuncios') ?>" style="margin:0">
                          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                          <input type="hidden" name="action" value="toggle_listing_status">
                          <input type="hidden" name="listing_id" value="<?= (int) $l['id'] ?>">
                          <button class="btn small ghost" type="submit">
                            <?= $status === 'active' ? 'Pausar' : 'Activar' ?>
                          </button>
                        </form>

                        <!-- ELIMINAR con confirmación inline -->
                        <button class="btn small danger js-ask-delete" type="button" data-id="<?= (int) $l['id'] ?>">
                          Eliminar
                        </button>

                        <span class="js-confirm-box" id="confirm-<?= (int) $l['id'] ?>" style="display:none;gap:6px;align-items:center">
                          <span class="muted">¿Seguro?</span>

                          <form method="post" action="<?= base_url('profile.php?tab=anuncios') ?>" style="margin:0">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="delete_listing">
                            <input type="hidden" name="listing_id" value="<?= (int) $l['id'] ?>">
                            <button class="btn small danger" type="submit">Sí</button>
                          </form>

                          <button class="btn small ghost js-cancel-delete" type="button" data-id="<?= (int) $l['id'] ?>">No</button>
                        </span>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===================== Mis datos ===================== -->
    <section class="panel <?= $tab === 'datos' ? 'active' : '' ?>" id="tab-datos">
      <div class="card">
        <h2 style="margin-top:0">Mis datos</h2>

        <form method="post" action="<?= base_url('profile.php?tab=datos') ?>">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="update_profile">

          <div class="row">
            <div>
              <label>Nombre</label>
              <input name="name" value="<?= sanitize($u['name'] ?? '') ?>" required>
            </div>
            <div>
              <label>Teléfono</label>
              <input name="phone" value="<?= sanitize($u['phone'] ?? '') ?>" placeholder="Opcional">
            </div>
          </div>

          <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn" type="submit">Guardar cambios</button>
            <a class="btn ghost" href="<?= base_url('profile.php') ?>">Cancelar</a>
          </div>
        </form>

        <hr style="margin:18px 0;border:none;border-top:1px solid #eee">

        <h3 style="margin:0 0 6px">Cambiar contraseña</h3>
        <p class="muted" style="margin-top:0">Opcional. Mínimo 8 caracteres.</p>

        <form method="post" action="<?= base_url('profile.php?tab=datos') ?>">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="change_password">

          <div class="row">
            <div>
              <label>Contraseña actual</label>
              <input type="password" name="current_password" required>
            </div>
            <div>
              <label>Nueva contraseña</label>
              <input type="password" name="new_password" required>
            </div>
            <div>
              <label>Confirmar nueva contraseña</label>
              <input type="password" name="new_password_confirm" required>
            </div>
          </div>

          <div style="margin-top:12px">
            <button class="btn" type="submit">Actualizar contraseña</button>
          </div>
        </form>
      </div>
    </section>
  </main>

  <script>
    const btns = document.querySelectorAll('.tabbtn');
    const panels = {
      reservas: document.getElementById('tab-reservas'),
      anuncios: document.getElementById('tab-anuncios'),
      datos: document.getElementById('tab-datos')
    };

    function openTab(name) {
      btns.forEach(b => {
        const active = b.dataset.tab === name;
        b.classList.toggle('active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });

      Object.entries(panels).forEach(([k, p]) => {
        p.classList.toggle('active', k === name);
      });

      const url = new URL(window.location.href);
      url.searchParams.set('tab', name);
      window.history.replaceState({}, '', url.toString());
    }

    btns.forEach(b => b.addEventListener('click', () => openTab(b.dataset.tab)));

    const url = new URL(window.location.href);
    const tab = url.searchParams.get('tab');
    if (tab && panels[tab]) openTab(tab);

    // Confirmación inline para eliminar anuncio
    document.querySelectorAll('.js-ask-delete').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        btn.style.display = 'none';
        const box = document.getElementById('confirm-' + id);
        if (box) box.style.display = 'inline-flex';
      });
    });

    document.querySelectorAll('.js-cancel-delete').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        const box = document.getElementById('confirm-' + id);
        if (box) box.style.display = 'none';
        const ask = document.querySelector('.js-ask-delete[data-id="' + id + '"]');
        if (ask) ask.style.display = 'inline-block';
      });
    });
  </script>
</body>
</html>
