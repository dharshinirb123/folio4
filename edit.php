<?php
require 'config.php'; require 'render.php';
$uid = require_login();
$id = (int)($_GET['id'] ?? 0);
$b = $id ? own_bio($id) : null;
$d = $b ?: [];
$d['education'] = json_decode($d['education'] ?? '', true) ?: [[]];
$d['projects'] = json_decode($d['projects'] ?? '', true) ?: [[]];
$s = clean_style(json_decode($d['style'] ?? '', true) ?: []);
$errors = [];
$fields = ['title','full_name','dob','gender','phone','email','address','objective','skills','achievements','hobbies','other_info'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST) exit('Upload too large.');
    check_csrf();
    foreach ($fields as $f) $d[$f] = trim((string)($_POST[$f] ?? ''));
    $d['education'] = array_values((array)($_POST['education'] ?? []));
    $d['projects'] = array_values((array)($_POST['projects'] ?? []));
    $s = clean_style($_POST['style'] ?? []);
    // Server-side validation
    if ($d['title'] === '' || mb_strlen($d['title']) > 80) $errors[] = 'Title is required (max 80).';
    if (!preg_match("/^[\p{L} .'-]{2,80}$/u", $d['full_name'])) $errors[] = 'Enter a valid name.';
    $dt = DateTime::createFromFormat('Y-m-d', $d['dob']);
    if (!$dt || $dt->format('Y-m-d') !== $d['dob'] || $d['dob'] >= date('Y-m-d')) $errors[] = 'Enter a valid date of birth.';
    if (!in_array($d['gender'], ['Male','Female','Other'], true)) $errors[] = 'Select gender.';
    if (!preg_match('/^\+?\d{10,14}$/', $d['phone'])) $errors[] = 'Phone must be 10-14 digits.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (trim($d['education'][0]['degree'] ?? '') === '') $errors[] = 'Add at least one qualification.';

    $photo = $b['photo'] ?? null;
    $err = $_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg'=>'jpg','image/png'=>'png'];
        $mime = $err === UPLOAD_ERR_OK ? mime_content_type($_FILES['photo']['tmp_name']) : '';
        if (!isset($types[$mime]) || $_FILES['photo']['size'] > 2*1024*1024) $errors[] = 'Photo must be JPG/PNG under 2 MB.';
        elseif (!$errors) {
            $photo = bin2hex(random_bytes(12)).'.'.$types[$mime];
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__.'/uploads/'.$photo)) $errors[] = 'Could not save photo.';
        }
    }
    if (!$errors) {
        $vals = array_map(fn($f) => $d[$f], $fields);
        array_push($vals, json_encode($d['education']), json_encode($d['projects']), json_encode($s), $photo);
        $cols = array_merge($fields, ['education','projects','style','photo']);
        if ($id) {
            q('UPDATE biodata SET '.implode('=?,', $cols).'=? WHERE id=? AND user_id=?', array_merge($vals, [$id, $uid]));
        } else {
            q('INSERT INTO biodata('.implode(',', $cols).',user_id) VALUES('.str_repeat('?,', count($cols)).'?)', array_merge($vals, [$uid]));
            $id = $db->insert_id;
        }
        header("Location: view.php?id=$id"); exit;
    }
}
function input($n, $label, $type = 'text', $attr = '') { global $d;
    echo "<label>$label<input type=\"$type\" name=\"$n\" value=\"".e($d[$n] ?? '')."\" $attr></label>"; }
function area($n, $label) { global $d; echo "<label>$label<textarea name=\"$n\" rows=\"3\">".e($d[$n] ?? '')."</textarea></label>"; }
function select($n, $label, $opts, $cur) {
    echo "<label>$label<select name=\"$n\">";
    foreach ($opts as $v => $t) echo '<option value="'.e($v).'"'.((string)$v === (string)$cur ? ' selected' : '').'>'.e($t).'</option>';
    echo '</select></label>';
}
page_top($id ? 'Edit' : 'Create'); ?>
<div class="meter"><div id="bar"></div></div><p class="muted">Profile strength: <span id="pct">0</span>%</p>
<?php foreach ($errors as $x) echo '<p class="msg bad">'.e($x).'</p>'; ?>
<div class="studio">
<form id="bio" method="post" enctype="multipart/form-data" class="card validate" novalidate>
<?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?: '' ?>">
<h3>Personal</h3>
<?php input('title','Bio-data title','text','required'); input('full_name','Full name','text','required');
input('dob','Date of birth','date','required');
select('gender','Gender',[''=>'Select','Male'=>'Male','Female'=>'Female','Other'=>'Other'], $d['gender'] ?? '');
input('phone','Phone','tel','required'); input('email','Email','email','required'); area('address','Address'); ?>
<label>Photo (JPG/PNG, max 2 MB)<input type="file" name="photo" id="photo" accept="image/jpeg,image/png"></label>
<img id="thumb" <?= !empty($b['photo']) ? "src=\"photo.php?id=$id\"" : 'hidden' ?> alt="Photo preview">
<h3>Career &amp; education</h3><?php area('objective','Career objective');
foreach (['education'=>['degree'=>'Course','school'=>'Institution','year'=>'Year','score'=>'CGPA / %'], 'projects'=>['name'=>'Project title','about'=>'Description']] as $group => $keys): ?>
<div class="repeat" data-group="<?= $group ?>"><b><?= ucfirst($group) ?></b>
<?php foreach ($d[$group] as $i => $r): ?><div class="item">
<?php foreach ($keys as $k => $ph) echo "<input name=\"{$group}[$i][$k]\" placeholder=\"$ph\" value=\"".e($r[$k] ?? '').'">'; ?>
<button type="button" class="link remove">Remove</button></div><?php endforeach; ?>
<button type="button" class="link add">+ Add</button></div>
<?php endforeach; ?>
<details><summary>CGPA to percentage (VTU: (CGPA − 0.75) × 10)</summary><input id="cgpa" type="number" step="0.01" min="0" max="10" placeholder="CGPA"> <b id="percent"></b></details>
<?php area('skills','Technical skills'); area('achievements','Achievements'); area('hobbies','Hobbies'); area('other_info','Other information'); ?>
<h3>Style</h3>
<?php select('style[layout]','Layout',LAYOUTS,$s['layout']); select('style[font]','Font',array_combine(FONTS,FONTS),$s['font']);
select('style[size]','Font size',array_combine(range(11,18),range(11,18)),$s['size']);
select('style[head]','Heading style',HEADS,$s['head']);
select('style[align]','Text alignment',['left'=>'Left','center'=>'Center','justify'=>'Justify'],$s['align']);
foreach (['color'=>'Font colour','bg'=>'Background','accent'=>'Heading colour'] as $k=>$l) echo "<label>$l<input type=\"color\" name=\"style[$k]\" value=\"{$s[$k]}\"></label>"; ?>
<button>Save Bio-data</button></form>
<div class="preview"><b>Live preview</b><div id="preview"></div></div></div>
<?php page_end();
