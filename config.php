<?php
// Database settings (XAMPP defaults)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('localhost', 'root', '', 'folio_atelier');
$db->set_charset('utf8mb4');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Prepared statement helper (prevents SQL injection)
function q($sql, $params = []) {
    global $db;
    $s = $db->prepare($sql);
    if ($params) $s->bind_param(str_repeat('s', count($params)), ...$params);
    $s->execute();
    return $s;
}
function row($sql, $p = []) { return q($sql, $p)->get_result()->fetch_assoc(); }

function require_login() {
    if (empty($_SESSION['uid'])) { header('Location: index.php'); exit; }
    return $_SESSION['uid'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) exit('Invalid request. Reload the page.');
}
// Returns a record only if it belongs to the logged-in user
function own_bio($id) {
    $b = row('SELECT * FROM biodata WHERE id=? AND user_id=?', [(int)$id, require_login()]);
    if (!$b) { http_response_code(403); exit('Access denied.'); }
    return $b;
}
function page_top($title) { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · Folio Atelier</title>
<link rel="stylesheet" href="assets/style.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/app.js" defer></script></head><body>
<nav><a class="brand" href="dashboard.php">✒ Folio Atelier</a>
<?php if (!empty($_SESSION['uid'])): ?><span>
<a href="dashboard.php">Dashboard</a><a href="edit.php">New</a>
<form method="post" action="logout.php"><?= csrf_field() ?><button class="link">Logout</button></form></span><?php endif; ?></nav><main>
<?php }
function page_end() { echo '</main></body></html>'; }
