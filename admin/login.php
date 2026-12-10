<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect('/admin/');
}

$error = '';
$user = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $user = trim((string) ($_POST['usuario'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');

    if (hash_equals(ADMIN_USER, $user) && hash_equals(ADMIN_PASS, $pass)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $user;
        unset($_SESSION['csrf']);
        redirect('/admin/');
    }

    sleep(1); // frena los intentos por fuerza bruta
    $error = 'Usuario o contraseña incorrectos.';
}

admin_header('Iniciar sesión');
?>
<div class="a-login a-card">
  <img src="/assets/logo.webp" alt="La red para todos" width="1254" height="1254" class="a-login__logo">
  <h1>Acceso al panel</h1>
  <?php if ($error): ?>
    <div class="a-alert a-alert--error" role="alert" id="login-error"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" action="/admin/login.php" novalidate>
    <?= csrf_field() ?>
    <div class="a-field">
      <label for="usuario">Usuario</label>
      <input class="a-input" id="usuario" name="usuario" type="text" autocomplete="username" required value="<?= e($user) ?>"<?= $error ? ' aria-describedby="login-error" aria-invalid="true"' : ' autofocus' ?>>
    </div>
    <div class="a-field">
      <label for="password">Contraseña</label>
      <input class="a-input" id="password" name="password" type="password" autocomplete="current-password" required<?= $error ? ' aria-invalid="true" autofocus' : '' ?>>
    </div>
    <button type="submit" class="a-btn">Entrar</button>
  </form>
</div>
<?php admin_footer();
