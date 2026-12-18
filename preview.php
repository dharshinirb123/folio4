<?php
require 'config.php'; require 'render.php';
require_login(); check_csrf();
$photo = '';
if (!empty($_POST['id'])) { $b = own_bio($_POST['id']); if ($b['photo']) $photo = 'photo.php?id='.$b['id']; }
echo render_bio($_POST, $_POST['style'] ?? [], $photo);
