<?php
require 'config.php'; require 'render.php';
$b = own_bio($_GET['id'] ?? 0);
$b['education'] = json_decode($b['education'], true);
$b['projects'] = json_decode($b['projects'], true);
page_top($b['title']); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<p class="actions"><button id="pdf" data-name="<?= e($b['full_name']) ?>">Download PDF</button>
<button onclick="window.print()">Print</button> <a href="edit.php?id=<?= $b['id'] ?>">Edit</a></p>
<div class="paper"><?= render_bio($b, json_decode($b['style'], true), $b['photo'] ? 'photo.php?id='.$b['id'] : '') ?></div>
<?php page_end();
