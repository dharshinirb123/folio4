<?php
require 'config.php';
if (!empty($_SESSION['uid'])) { header('Location: dashboard.php'); exit; }
$err = ''; $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email.';
    elseif (($_POST['mode'] ?? '') === 'register') {
        $name = trim($_POST['name'] ?? '');
        if (!preg_match("/^[\p{L} .'-]{2,80}$/u", $name)) $err = 'Enter a valid name.';
        elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $pass)) $err = 'Password needs 8+ characters with a letter and a number.';
        elseif (row('SELECT id FROM users WHERE email=?', [$email])) $err = 'Email already registered.';
        else {
            q('INSERT INTO users(name,email,password) VALUES(?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $ok = 'Account created. Please log in.';
        }
    } else {
        $u = row('SELECT * FROM users WHERE email=?', [$email]);
        if ($u && password_verify($pass, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $u['id'];
            $_SESSION['prev_login'] = $u['last_login'];
            q('UPDATE users SET last_login=NOW() WHERE id=?', [$u['id']]);
            header('Location: dashboard.php'); exit;
        }
        $err = 'Wrong email or password.';
    }
}
$total = row('SELECT COUNT(*) c FROM users')['c'];
page_top('Welcome'); ?>
<section class="hero"><h1>Your story, typeset beautifully.</h1>
<p>Create, style and download your Bio-data as a PDF. <b><?= $total ?></b> registered users.</p></section>
<?php if ($err) echo '<p class="msg bad">'.e($err).'</p>'; if ($ok) echo '<p class="msg">'.e($ok).'</p>'; ?>
<div class="grid2">
<?php foreach (['login' => 'Log in', 'register' => 'Register'] as $mode => $label): ?>
<form method="post" class="card validate" novalidate><h2><?= $label ?></h2><?= csrf_field() ?>
<input type="hidden" name="mode" value="<?= $mode ?>">
<?php if ($mode === 'register'): ?><label>Name<input name="name" required></label><?php endif; ?>
<label>Email<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" required <?= $mode === 'register' ? 'data-strong="1"' : '' ?>></label>
<button><?= $label ?></button></form>
<?php endforeach; ?></div>
<?php page_end();
