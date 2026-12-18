<?php
require 'config.php';
$b = own_bio($_GET['id'] ?? 0);
$f = __DIR__.'/uploads/'.basename((string)$b['photo']);
if (!$b['photo'] || !is_file($f)) { http_response_code(404); exit; }
header('Content-Type: '.mime_content_type($f));
readfile($f);
