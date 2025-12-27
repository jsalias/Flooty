<?php
require_once __DIR__ . '/../api/bootstrap.php';

$msg = '';
$ok  = false;

/**
 * Reglas mínimas (backend):
 * - >= 8 chars
 * - 1 mayúscula
 * - 1 minúscula
 * - 1 número
 * - 1 símbolo
 */
function password_errors(string $p): array {
  $errs = [];
  if (mb_strlen($p) < 8) $errs[] = 'La contraseña debe tener mínimo 8 caracteres';
  if (!preg_match('/[A-Z]/', $p)) $errs[] = 'Debe tener al menos 1 mayúscula';
  if (!preg_match('/[a-z]/', $p)) $errs[] = 'Debe tener al menos 1 minúscula';
  if (!preg_match('/\d/', $p))    $errs[] = 'Debe tener al menos 1 número';
  if (!preg_match('/[^A-Za-z0-9]/', $p)) $errs[] = 'Debe tener al menos 1 símbolo (ej: !@#$%)';
  return $errs;
}

if (is_post()) {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $msg = 'CSRF inválido';
  } else {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role  = $_POST['role'] ?? 'user';

    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');

    // Validaciones básicas
    if ($name === '' || $email === '') {
      $msg = 'Completá nombre y email.';
    } elseif ($pass !== $pass2) {
      $msg = 'Las contraseñas no coinciden.';
    } else {
      $perrs = password_errors($pass);
      if ($perrs) {
        $msg = implode('. ', $perrs).'.';
      } else {
        $res = register_user([
          'name'     => $name,
          'email'    => $email,
          'password' => $pass,
          'role'     => $role,
          'phone'    => $phone
        ]);

        if (!empty($res['ok'])) {
          $ok = true;

          /**
           * ✅ Auto-login (si tu register_user devuelve user o user_id)
           * - Caso A: devuelve ['user' => ['id'=>..., 'name'=>..., 'email'=>...]]
           * - Caso B: devuelve ['user_id' => 123]
           * Si no devuelve nada, igual queda “Cuenta creada” y link a login.
           */
          if (!empty($res['user']) && is_array($res['user'])) {
            $_SESSION['user'] = [
              'id'    => (int)($res['user']['id'] ?? 0),
              'name'  => (string)($res['user']['name'] ?? $name),
              'email' => (string)($res['user']['email'] ?? $email),
              'role'  => (string)($res['user']['role'] ?? $role),
            ];
          } elseif (!empty($res['user_id'])) {
            $_SESSION['user'] = [
              'id'    => (int)$res['user_id'],
              'name'  => $name,
              'email' => $email,
              'role'  => $role,
            ];
          }

          // Si quedó logueado, redirigimos donde venía (o home)
          if (!empty($_SESSION['user']['id'])) {
            $go = $_SESSION['redirect_after_login'] ?? base_url('index.php');
            unset($_SESSION['redirect_after_login']);
            redirect($go);
          }
        } else {
          $msg = !empty($res['errors']) ? implode('. ', $res['errors']) : 'No se pudo crear la cuenta.';
        }
      }
    }
  }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Registro — Footy</title>
<link rel="stylesheet" href="assets/css/style.css">

<style>
  .password-wrap{position:relative}
  .password-wrap input{padding-right:46px}
  .toggle-pass{
    position:absolute; right:10px; top:50%; transform:translateY(-50%);
    cursor:pointer; font-size:18px; color:#555; user-select:none;
  }
  .hint{font-size:13px; color:#666; margin:6px 0 0}
  .inline-error{
    display:none;
    margin:10px 0;
    background:#ffecec;
    border:1px solid #f5aca6;
    padding:10px;
    border-radius:8px;
  }
  .strength{
    margin-top:10px;
    padding:10px;
    border:1px solid #ddd;
    border-radius:10px;
    background:#fff;
  }
  .bar{
    height:10px;
    border-radius:999px;
    background:#eee;
    overflow:hidden;
  }
  .bar > div{
    height:100%;
    width:0%;
    background:#111; /* un solo color, simple */
    transition:width .2s ease;
  }
  .strength-meta{
    display:flex;
    justify-content:space-between;
    gap:10px;
    margin-top:6px;
    font-size:13px;
    color:#444;
  }
  .rules{
    margin-top:8px;
    font-size:13px;
    color:#555;
    display:grid;
    gap:4px;
  }
  .rule-ok{opacity:1}
  .rule-bad{opacity:.65}
</style>
</head>

<body>
<?php include __DIR__.'/partials_nav.php'; ?>

<main class="container" style="max-width:560px">
  <h2>Crear cuenta</h2>

  <?php if($msg): ?>
    <p class="alert error"><?= sanitize($msg) ?></p>
  <?php endif; ?>

  <?php if($ok && empty($_SESSION['user']['id'])): ?>
    <p class="alert">
      Cuenta creada. Ya podés <a href="<?= base_url('login.php') ?>">iniciar sesión</a>.
    </p>
  <?php endif; ?>

  <?php if(!$ok): ?>
  <div id="inlineError" class="inline-error"></div>

  <form method="post" id="registerForm" novalidate>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

    <div class="form-row">
      <div>
        <label class="label">Nombre</label>
        <input class="input" name="name" required>
      </div>
      <div>
        <label class="label">Teléfono</label>
        <input class="input" name="phone">
      </div>
    </div>

    <label class="label">Email</label>
    <input class="input" type="email" name="email" required>

    <label class="label">Contraseña</label>
    <div class="password-wrap">
      <input class="input" type="password" name="password" id="password" required>
      <span class="toggle-pass" data-target="password" aria-label="Mostrar/ocultar contraseña" title="Mostrar/ocultar">👁️</span>
    </div>

    <div class="strength" aria-live="polite">
      <div class="bar"><div id="strengthBar"></div></div>
      <div class="strength-meta">
        <span>Seguridad:</span>
        <strong id="strengthLabel">—</strong>
      </div>

      <div class="rules">
        <div id="rLen"  class="rule-bad">• Mínimo 8 caracteres</div>
        <div id="rUp"   class="rule-bad">• 1 mayúscula</div>
        <div id="rLow"  class="rule-bad">• 1 minúscula</div>
        <div id="rNum"  class="rule-bad">• 1 número</div>
        <div id="rSym"  class="rule-bad">• 1 símbolo (ej: !@#$%)</div>
      </div>
    </div>

    <label class="label" style="margin-top:10px">Confirmar contraseña</label>
    <div class="password-wrap">
      <input class="input" type="password" name="password_confirm" id="password_confirm" required>
      <span class="toggle-pass" data-target="password_confirm" aria-label="Mostrar/ocultar confirmación" title="Mostrar/ocultar">👁️</span>
    </div>
    <p class="hint" id="matchHint"></p>

    <label class="label">Tipo de cuenta</label>
    <select class="input" name="role">
      <option value="user">Particular</option>
      <option value="business">Empresa de alquiler</option>
    </select>

    <button class="btn" style="margin-top:10px">Registrarme</button>
  </form>
  <?php endif; ?>
</main>

<script>
/* 👁️ Mostrar / ocultar contraseña */
document.querySelectorAll('.toggle-pass').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    input.type = (input.type === 'password') ? 'text' : 'password';
  });
});

/* ===== Validación y medidor de seguridad ===== */
const form = document.getElementById('registerForm');
const p1 = document.getElementById('password');
const p2 = document.getElementById('password_confirm');

const inlineError = document.getElementById('inlineError');
const matchHint = document.getElementById('matchHint');

const strengthBar = document.getElementById('strengthBar');
const strengthLabel = document.getElementById('strengthLabel');

const rLen = document.getElementById('rLen');
const rUp  = document.getElementById('rUp');
const rLow = document.getElementById('rLow');
const rNum = document.getElementById('rNum');
const rSym = document.getElementById('rSym');

function showInlineError(msg){
  inlineError.textContent = msg;
  inlineError.style.display = msg ? 'block' : 'none';
}
function setRule(el, ok){
  el.className = ok ? 'rule-ok' : 'rule-bad';
}

function scorePassword(p){
  const len = p.length >= 8;
  const up  = /[A-Z]/.test(p);
  const low = /[a-z]/.test(p);
  const num = /\d/.test(p);
  const sym = /[^A-Za-z0-9]/.test(p);

  setRule(rLen, len);
  setRule(rUp, up);
  setRule(rLow, low);
  setRule(rNum, num);
  setRule(rSym, sym);

  // Score simple 0..5
  let score = 0;
  if (len) score++;
  if (up) score++;
  if (low) score++;
  if (num) score++;
  if (sym) score++;

  // label
  let label = 'Débil';
  if (score >= 4) label = 'Fuerte';
  else if (score >= 3) label = 'Media';

  // porcentaje
  const pct = Math.round((score / 5) * 100);

  strengthBar.style.width = pct + '%';
  strengthLabel.textContent = label;

  return {score, len, up, low, num, sym};
}

function checkMatch(){
  const a = p1.value;
  const b = p2.value;

  if (!b) { matchHint.textContent = ''; return true; }

  if (a === b){
    matchHint.textContent = '✅ Las contraseñas coinciden';
    matchHint.style.color = '#1b7a2a';
    return true;
  } else {
    matchHint.textContent = '⚠️ Las contraseñas no coinciden';
    matchHint.style.color = '#b11a1a';
    return false;
  }
}

p1.addEventListener('input', () => { scorePassword(p1.value); checkMatch(); showInlineError(''); });
p2.addEventListener('input', () => { checkMatch(); showInlineError(''); });

// Validación al enviar (sin alert)
form?.addEventListener('submit', (e) => {
  showInlineError('');

  const email = form.querySelector('input[name="email"]').value.trim();
  const name  = form.querySelector('input[name="name"]').value.trim();

  if (!name || !email){
    e.preventDefault();
    showInlineError('Completá nombre y email.');
    return;
  }

  const s = scorePassword(p1.value);
  const match = checkMatch();

  if (!match){
    e.preventDefault();
    showInlineError('Las contraseñas no coinciden.');
    return;
  }

  if (s.score < 5){
    e.preventDefault();
    showInlineError('La contraseña no cumple los requisitos (mínimo 8, mayúscula, minúscula, número y símbolo).');
    return;
  }
});

// init
scorePassword(p1.value || '');
</script>
</body>
</html>
