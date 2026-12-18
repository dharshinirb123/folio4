<?php
// One renderer used by live preview, view page and PDF, so all three match
const FONTS = ['Georgia','Arial','Verdana','Times New Roman','Trebuchet MS','Courier New'];
const LAYOUTS = ['classic' => 'Classic', 'sidebar' => 'Sidebar', 'banner' => 'Banner'];
const HEADS = ['underline' => 'Underline', 'filled' => 'Filled', 'bar' => 'Side bar'];

// Whitelist every style value
function clean_style($s) {
    $pick = fn($v, $list, $d) => in_array($v, $list, true) ? $v : $d;
    $color = fn($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string)$v) ? $v : $d;
    return [
        'font' => $pick($s['font'] ?? '', FONTS, 'Georgia'),
        'size' => max(11, min(18, (int)($s['size'] ?? 14))),
        'color' => $color($s['color'] ?? '', '#222222'),
        'bg' => $color($s['bg'] ?? '', '#ffffff'),
        'accent' => $color($s['accent'] ?? '', '#0f5e59'),
        'align' => $pick($s['align'] ?? '', ['left','center','justify'], 'left'),
        'head' => $pick($s['head'] ?? '', array_keys(HEADS), 'underline'),
        'layout' => $pick($s['layout'] ?? '', array_keys(LAYOUTS), 'classic'),
    ];
}
function render_bio($d, $s, $photo) {
    $s = clean_style($s);
    $sec = function($t, $body) { return $body === '' ? '' : "<section><h3>$t</h3>$body</section>"; };
    $text = fn($k) => nl2br(e(trim($d[$k] ?? '')));
    $edu = '';
    foreach ((array)($d['education'] ?? []) as $r)
        if (trim($r['degree'] ?? '') !== '')
            $edu .= '<tr><td>'.e($r['degree']).'</td><td>'.e($r['school'] ?? '').'</td><td>'.e($r['year'] ?? '').'</td><td>'.e($r['score'] ?? '').'</td></tr>';
    if ($edu) $edu = "<table><tr><th>Course</th><th>Institution</th><th>Year</th><th>Score</th></tr>$edu</table>";
    $pro = '';
    foreach ((array)($d['projects'] ?? []) as $r)
        if (trim($r['name'] ?? '') !== '') $pro .= '<p><b>'.e($r['name']).'</b><br>'.nl2br(e($r['about'] ?? '')).'</p>';
    $personal = '';
    foreach (['dob'=>'Date of birth','gender'=>'Gender','phone'=>'Phone','email'=>'Email','address'=>'Address'] as $k => $l)
        if (trim($d[$k] ?? '') !== '') $personal .= "<p><b>$l:</b> ".$text($k).'</p>';
    $img = $photo ? '<img class="photo" src="'.e($photo).'" alt="Photo">' : '';
    $head = '<header><div><h1>'.e($d['full_name'] ?? '').'</h1></div>'.$img.'</header>';
    $side = $sec('Personal Details', $personal).$sec('Skills', $text('skills')).$sec('Hobbies', $text('hobbies'));
    $main = $sec('Career Objective', $text('objective')).$sec('Education', $edu).$sec('Projects', $pro)
          . $sec('Achievements', $text('achievements')).$sec('Other Information', $text('other_info'));
    $body = $s['layout'] === 'sidebar' ? "<aside>$side</aside><div>$main</div>" : "<div>$side$main</div>";
    $css = "font-family:'{$s['font']}';font-size:{$s['size']}px;color:{$s['color']};background:{$s['bg']};text-align:{$s['align']};--a:{$s['accent']}";
    return "<article class=\"sheet {$s['layout']} h-{$s['head']}\" style=\"$css\">$head<div class=\"body\">$body</div></article>";
}
