<?php
require 'config.php';
$uid = require_login(); $msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['delete'])) {
        $b = own_bio($_POST['delete']);
        q('DELETE FROM biodata WHERE id=? AND user_id=?', [$b['id'], $uid]);
        // remove the photo only if no copy still uses it
        if ($b['photo'] && !row('SELECT id FROM biodata WHERE photo=?', [$b['photo']])) @unlink(__DIR__.'/uploads/'.$b['photo']);
        $msg = 'Deleted.';
    } elseif (isset($_POST['copy'])) {
        $b = own_bio($_POST['copy']);
        $cols = 'user_id,full_name,dob,gender,phone,email,address,objective,education,skills,projects,achievements,hobbies,other_info,photo,style';
        q("INSERT INTO biodata(title,$cols) SELECT CONCAT(LEFT(title,70),' (copy)'),$cols FROM biodata WHERE id=?", [$b['id']]);
        $msg = 'Duplicated.';
    } else {
        $u = row('SELECT password FROM users WHERE id=?', [$uid]);
        $new = $_POST['password'] ?? '';
        if (!password_verify($_POST['old'] ?? '', $u['password'])) $msg = 'Current password is wrong.';
        elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $new)) $msg = 'New password needs 8+ characters with a letter and a number.';
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $uid]); $msg = 'Password changed.'; }
    }
}
$u = row('SELECT * FROM users WHERE id=?', [$uid]);
$list = q('SELECT id,title,updated_at FROM biodata WHERE user_id=? ORDER BY updated_at DESC', [$uid])->get_result();
$total = row('SELECT COUNT(*) c FROM users')['c'];
page_top('Dashboard'); ?>
<h1>Hello, <?= e($u['name']) ?></h1>
<p class="muted">Last login: <?= e($_SESSION['prev_login'] ?? 'First visit') ?> · Registered users: <?= $total ?></p>
<?php if ($msg) echo '<p class="msg">'.e($msg).'</p>'; ?>
<p><a class="btn" href="edit.php">+ Create Bio-data</a></p>
<?php while ($b = $list->fetch_assoc()): ?>
<div class="card row"><div><b><?= e($b['title']) ?></b><br><small>Updated <?= e($b['updated_at']) ?></small></div>
<form method="post"><?= csrf_field() ?><a href="view.php?id=<?= $b['id'] ?>">View / PDF</a>
<a href="edit.php?id=<?= $b['id'] ?>">Edit</a>
<button class="link" name="copy" value="<?= $b['id'] ?>">Duplicate</button>
<button class="link confirm" name="delete" value="<?= $b['id'] ?>">Delete</button></form></div>
<?php endwhile; ?>
<form method="post" class="card validate narrow" novalidate><h3>Change password</h3><?= csrf_field() ?>
<label>Current<input type="password" name="old" required></label>
<label>New<input type="password" name="password" data-strong="1" required></label><button>Update</button></form>
<?php page_end();
