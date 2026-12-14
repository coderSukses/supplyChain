<?php
require_once __DIR__ . '/includes/layout.php';
if (user()) redirect('dashboard.php');
$err = '';
if (is_post()) {
    csrf_check();
    $un = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($un === '' || $pw === '') {
        $err = 'Username dan password wajib diisi.';
    } else {
        $s = db()->prepare('SELECT * FROM user WHERE username=?');
        $s->execute([$un]);
        $u = $s->fetch();
        if ($u && password_verify($pw, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id_user' => (int)$u['id_user'], 'username' => $u['username'], 'nama' => $u['nama'], 'role' => $u['role']];
            log_aktivitas('Login');
            redirect('dashboard.php');
        }
        $err = 'Username atau password salah.';
    }
}
render_header('Login');
?>
<div class="card login">
  <div class="logo">SR</div>
  <h1>Masuk ke <?= e(APP_NAME) ?></h1>
  <?php if ($err): ?><div class="alert error"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="field"><label>Username</label><input name="username" autofocus value="<?= e($_POST['username'] ?? '') ?>"></div>
    <div class="field"><label>Password</label><input type="password" name="password"></div>
    <button class="btn" style="width:100%">Login</button>
  </form>
  <div class="demo"><b>Akun contoh:</b><br>kitchen / kitchen123<br>gudang / gudang123<br>pengadaan / pengadaan123</div>
</div>
<?php render_footer();
