<?php
/**
 * Import Staff & Faculty profile form responses (Google Forms export).
 *
 * 1. Upload the responses file (.xlsx or .csv).
 * 2. Each response is matched to a directory profile (email first, then name)
 *    and shown with the details it would change.
 * 3. Ticked details are saved; a Google Drive photo is fetched when the file
 *    is shared as "Anyone with the link".
 */
require_once('../includes/db_connect.php');
require_once('../includes/upload_helper.php');
require_once('../includes/directory_helper.php');
require_once __DIR__ . '/../includes/admin_auth.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$page_title   = "Import Profile Forms";
$current_page = 'manage_directory.php';
$accent       = '#1e3a8a';
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$STAFF_TIERS = [
    'senior_member' => 'Non-Teaching Senior Members',
    'senior_staff'  => 'Senior Staff',
    'junior_staff'  => 'Junior Staff',
];

/* Form question => directory field. Checked in this order; each column is used once. */
$COLUMN_RULES = [
    'name'         => ['full name', 'name'],
    'title'        => ['professional title', 'title'],
    'job_title'    => ['position', 'designation'],
    'department'   => ['department', 'faculty / school', 'school'],
    'email'        => ['email'],
    'education'    => ['qualification', 'education'],
    'bio'          => ['biography', 'bio'],
    'expertise'    => ['expertise', 'specialisation', 'specialization'],
    'experience'   => ['experience'],
    'awards'       => ['award', 'certification', 'membership'],
    'links'        => ['link'],
    'category'     => ['staff category', 'category'],
    'research'     => ['research interest'],
    'publications' => ['publication'],
    'phone'        => ['phone', 'telephone', 'mobile'],
    'office'       => ['office'],
    'photo'        => ['image', 'photo', 'picture'],
];

/* Labels for the directory fields a response can change. */
$FIELD_LABELS = [
    'name' => 'Full name', 'title' => 'Title', 'job_title' => 'Position', 'department' => 'Department',
    'email' => 'Email', 'phone' => 'Phone', 'office_location' => 'Office', 'education' => 'Education',
    'bio' => 'Biography', 'research_interests' => 'Research interests', 'publications' => 'Publications',
    'image_url' => 'Photo',
];

/* ---------- Reading the file ---------- */

function vvu_imp_read_xlsx(string $path): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('This server cannot open .xlsx files. In Google Sheets choose File → Download → CSV and upload that instead.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('The file could not be opened. Make sure it is an Excel (.xlsx) file.');
    }
    $strings = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $doc = simplexml_load_string($xml);
        foreach ($doc->si as $si) {
            $t = isset($si->t) ? (string) $si->t : '';
            foreach ($si->r as $r) { $t .= (string) $r->t; }
            $strings[] = $t;
        }
    }
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheet === false) {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/[^/]+\.xml$#', $n)) { $sheet = $zip->getFromName($n); break; }
        }
    }
    $zip->close();
    if (!$sheet) {
        throw new RuntimeException('No sheet was found in the file.');
    }
    $doc = simplexml_load_string($sheet);
    $rows = [];
    foreach ($doc->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $c) {
            $col = preg_replace('/\d+/', '', (string) $c['r']);
            $idx = 0;
            foreach (str_split($col) as $ch) { $idx = $idx * 26 + (ord($ch) - 64); }
            $type = (string) $c['t'];
            if ($type === 's')             { $v = $strings[(int) $c->v] ?? ''; }
            elseif ($type === 'inlineStr') { $v = (string) $c->is->t; }
            else                           { $v = (string) $c->v; }
            $cells[$idx - 1] = $v;
        }
        if ($cells) {
            $max = max(array_keys($cells));
            $line = [];
            for ($i = 0; $i <= $max; $i++) { $line[] = $cells[$i] ?? ''; }
            $rows[] = $line;
        }
    }
    return $rows;
}

function vvu_imp_read_csv(string $path): array
{
    $rows = [];
    if (($fh = fopen($path, 'r')) === false) {
        throw new RuntimeException('The file could not be opened.');
    }
    while (($line = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
        $rows[] = $line;
    }
    fclose($fh);
    if ($rows && isset($rows[0][0])) {
        $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
    }
    return $rows;
}

/** Turns the sheet into one clean record per person (the latest answer wins). */
function vvu_imp_records(array $rows, array $rules): array
{
    if (count($rows) < 2) {
        throw new RuntimeException('The file has no responses in it.');
    }
    $headers = array_map(fn($h) => mb_strtolower(trim((string) $h)), $rows[0]);
    $map = [];
    $used = [];
    foreach ($rules as $field => $words) {
        foreach ($words as $w) {
            foreach ($headers as $i => $h) {
                if (!isset($used[$i]) && $h !== '' && str_contains($h, $w)) {
                    $map[$field] = $i; $used[$i] = true; break 2;
                }
            }
        }
    }
    if (!isset($map['name'])) {
        throw new RuntimeException('No "Full Name" column was found. Is this the profile form responses file?');
    }
    $people = [];
    foreach (array_slice($rows, 1) as $row) {
        $rec = [];
        foreach ($map as $field => $i) {
            $rec[$field] = trim(str_replace("\r", '', (string) ($row[$i] ?? '')));
        }
        if (($rec['name'] ?? '') === '') { continue; }
        $key = ($rec['email'] ?? '') !== '' ? mb_strtolower($rec['email']) : implode(' ', vvu_dir_name_keys($rec['name']));
        unset($people[$key]);               // keep the newest answer, in sheet order
        $people[$key] = $rec;
    }
    return array_values($people);
}

/* ---------- Turning answers into directory values ---------- */

function vvu_imp_html(string $text): string
{
    $text = trim($text);
    if ($text === '') { return ''; }
    $out = [];
    foreach (preg_split("/\n\s*\n/", $text) as $para) {
        $safe = htmlspecialchars(trim($para), ENT_QUOTES, 'UTF-8');
        $safe = preg_replace('#(https?://[^\s<]+)#i', '<a href="$1" target="_blank" rel="noopener">$1</a>', $safe);
        $out[] = '<p>' . nl2br($safe, false) . '</p>';
    }
    return implode('', $out);
}

function vvu_imp_values(array $rec): array
{
    $v = [];
    foreach (['name', 'title', 'job_title', 'department', 'email', 'phone'] as $f) {
        if (($rec[$f] ?? '') !== '') { $v[$f] = preg_replace('/\s+/', ' ', $rec[$f]); }
    }
    if (($rec['office'] ?? '') !== '') { $v['office_location'] = $rec['office']; }
    if (isset($v['title'])) { $v['title'] = mb_substr($v['title'], 0, 50); }
    if (isset($v['email'])) { $v['email'] = mb_strtolower($v['email']); }

    $bio = vvu_imp_html($rec['bio'] ?? '');
    $extra = [
        'expertise'  => 'Areas of expertise',
        'experience' => 'Previous experience',
        'awards'     => 'Awards, certifications &amp; memberships',
        'links'      => 'Professional links',
    ];
    foreach ($extra as $f => $label) {
        $txt = trim($rec[$f] ?? '');
        if ($txt === '') { continue; }
        $body = vvu_imp_html($txt);
        $bio .= preg_replace('#^<p>#', '<p><strong>' . $label . ':</strong><br>', $body, 1);
    }
    if ($bio !== '') { $v['bio'] = $bio; }

    foreach (['education' => 'education', 'research' => 'research_interests', 'publications' => 'publications'] as $f => $col) {
        if (($rec[$f] ?? '') !== '') { $v[$col] = vvu_imp_html($rec[$f]); }
    }
    if (($rec['photo'] ?? '') !== '') { $v['image_url'] = trim(explode(',', $rec['photo'])[0]); }
    return $v;
}

/** Profiles that are probably this person, best first: [id => score]. */
function vvu_imp_matches(array $rec, array $people): array
{
    $email = mb_strtolower($rec['email'] ?? '');
    [$full, $short] = vvu_dir_name_keys($rec['name']);
    $words = $full === '' ? [] : explode(' ', $full);
    $sorted = $words; sort($sorted);
    $out = [];
    foreach ($people as $p) {
        $score = 0;
        if ($email !== '' && mb_strtolower((string) $p['email']) === $email) { $score = 100; }
        [$pf, $ps] = vvu_dir_name_keys($p['name']);
        $pw = $pf === '' ? [] : explode(' ', $pf);
        $psorted = $pw; sort($psorted);
        if ($pf !== '' && $pf === $full)                 { $score = max($score, 95); }
        elseif ($pw && $psorted === $sorted)             { $score = max($score, 90); }
        elseif ($ps !== '' && $ps === $short)            { $score = max($score, 80); }
        elseif (count($pw) >= 2 && count($words) >= 2) {
            $small = count($pw) <= count($words) ? $pw : $words;
            $big   = count($pw) <= count($words) ? $words : $pw;
            if (!array_diff($small, $big)) { $score = max($score, 65); }
        }
        if ($score) { $out[(int) $p['id']] = $score; }
    }
    arsort($out);
    return array_slice($out, 0, 4, true);
}

/** Downloads a Google Drive (or direct) image link into uploads/directory. */
function vvu_imp_fetch_photo(string $url): array
{
    $id = '';
    if (preg_match('#[?&]id=([\w-]{10,})#', $url, $m) || preg_match('#/d/([\w-]{10,})#', $url, $m)) { $id = $m[1]; }
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if ($id === '' || !preg_match('/(^|\.)google\.com$/', $host)) {
        return [null, 'The photo link is not a Google Drive link.'];
    }
    $src = 'https://drive.usercontent.google.com/download?id=' . rawurlencode($id) . '&export=download&confirm=t';
    $bytes = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($src);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
                                CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'Mozilla/5.0 (VVU website import)']);
        $bytes = curl_exec($ch);
        curl_close($ch);
    } else {
        $bytes = @file_get_contents($src, false, stream_context_create(['http' => ['timeout' => 40]]));
    }
    if (!$bytes || strlen($bytes) > 15 * 1024 * 1024) {
        return [null, 'The photo could not be downloaded.'];
    }
    $tmp = tempnam(sys_get_temp_dir(), 'vvuimg');
    file_put_contents($tmp, $bytes);
    $mime = vvu_detect_mime($tmp, '');
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if (!$ext) {
        @unlink($tmp);
        return [null, 'The photo is private on Google Drive. Share the form\'s upload folder as "Anyone with the link", or upload the photo by hand.'];
    }
    $dir = dirname(__DIR__) . '/uploads/directory/';
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    $name = 'dir_' . time() . '_' . uniqid() . '.' . $ext;
    if (!@rename($tmp, $dir . $name) && !@copy($tmp, $dir . $name)) {
        @unlink($tmp);
        return [null, 'The photo could not be saved. Check that uploads/ is writable.'];
    }
    @unlink($tmp);
    @chmod($dir . $name, 0644);
    return ['uploads/directory/' . $name, null];
}

$plain = static fn ($v) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], ' ', (string) $v)), ENT_QUOTES, 'UTF-8')));

/* ---------- Requests ---------- */

$error   = '';
$results = null;
$step    = 'upload';
$records = $_SESSION['vvu_dir_import'] ?? null;

$people = $pdo->query("SELECT * FROM directory ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$byId = [];
foreach ($people as $p) { $byId[(int) $p['id']] = $p; }
$faculty_groups = $pdo->query("SELECT DISTINCT faculty_group FROM directory WHERE type='faculty' AND faculty_group <> '' ORDER BY faculty_group")->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    vvu_require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'preview') {
        $f = $_FILES['responses'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            $error = $f && $f['error'] !== UPLOAD_ERR_NO_FILE ? vvu_upload_error_message($f['error']) : 'Choose the responses file first.';
        } else {
            try {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                $rows = $ext === 'csv' ? vvu_imp_read_csv($f['tmp_name']) : vvu_imp_read_xlsx($f['tmp_name']);
                $records = vvu_imp_records($rows, $COLUMN_RULES);
                $_SESSION['vvu_dir_import'] = $records;
                $step = 'review';
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }
    } elseif ($action === 'apply' && is_array($records)) {
        $results = [];
        foreach ($records as $i => $rec) {
            $choice = $_POST['match'][$i] ?? 'skip';
            $chosen = array_flip((array) ($_POST['fields'][$i] ?? []));
            $values = array_intersect_key(vvu_imp_values($rec), $chosen);
            if ($choice === 'skip' || !$values) {
                $results[] = ['name' => $rec['name'], 'status' => 'skipped', 'note' => $choice === 'skip' ? 'Skipped' : 'Nothing ticked'];
                continue;
            }
            $note = '';
            if (isset($values['image_url'])) {
                [$saved, $why] = vvu_imp_fetch_photo($values['image_url']);
                if ($saved) { $values['image_url'] = $saved; }
                else { unset($values['image_url']); $note = $why; }
            }
            try {
                if ($choice === 'new') {
                    $tier = $_POST['tier'][$i] ?? 'faculty';
                    $type = isset($STAFF_TIERS[$tier]) ? 'staff' : 'faculty';
                    $group = $type === 'staff' ? $STAFF_TIERS[$tier] : (string) ($_POST['group'][$i] ?? '');
                    $values += ['name' => $rec['name']];
                    $sort = (int) $pdo->query("SELECT COALESCE(MAX(sort_order),0)+10 FROM directory WHERE type=" . $pdo->quote($type))->fetchColumn();
                    $row = $values + ['type' => $type, 'staff_category' => $type === 'staff' ? $tier : null,
                                      'faculty_group' => $group, 'employment_status' => 'Full-time',
                                      'sort_order' => $sort, 'is_active' => 1];
                    $cols = array_keys($row);
                    $pdo->prepare('INSERT INTO directory (' . implode(',', $cols) . ') VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')')
                        ->execute(array_values($row));
                    $results[] = ['name' => $values['name'], 'status' => 'added', 'id' => (int) $pdo->lastInsertId(), 'note' => $note];
                } else {
                    $id = (int) $choice;
                    if (!isset($byId[$id])) { throw new RuntimeException('Profile not found'); }
                    $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($values)));
                    $pdo->prepare("UPDATE directory SET $sets WHERE id = ?")->execute([...array_values($values), $id]);
                    $results[] = ['name' => $values['name'] ?? $byId[$id]['name'], 'status' => 'updated', 'id' => $id,
                                  'note' => $note, 'count' => count($values)];
                }
            } catch (Throwable $ex) {
                error_log('VVU directory import failed: ' . $ex->getMessage());
                $msg = ($ex instanceof PDOException && (int) $ex->getCode() === 23000)
                    ? 'A profile with this exact name already exists. Choose it as the match instead.'
                    : 'Could not be saved.';
                $results[] = ['name' => $rec['name'], 'status' => 'failed', 'note' => $msg];
            }
        }
        unset($_SESSION['vvu_dir_import']);
        $records = null;
        $step = 'done';
    } elseif ($action === 'restart') {
        unset($_SESSION['vvu_dir_import']);
        $records = null;
    }
} elseif (isset($_GET['review']) && is_array($records)) {
    $step = 'review';
}

include 'header.php';
include 'sidebar.php';
?>
<style>
.imp-card{background:#fff;border:1px solid #e5e9f2;border-radius:14px;padding:24px;margin-bottom:20px;box-shadow:0 4px 18px rgba(15,23,42,.04)}
.imp-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:16px}
.imp-name{margin:0;font-size:1.2rem;font-weight:600;color:#0f172a}
.imp-sub{margin:4px 0 0;color:#64748b;font-size:.88rem}
.imp-pill{display:inline-block;padding:4px 12px;border-radius:999px;font-size:.75rem;font-weight:600}
.imp-pill.ok{background:#ecfdf5;color:#047857}.imp-pill.maybe{background:#fffbeb;color:#b45309}.imp-pill.none{background:#eef2fb;color:#1e3a8a}
.imp-select{padding:10px 12px;border:2px solid #e2e8f0;border-radius:10px;font-size:.9rem;min-width:300px;max-width:100%;background:#fff}
.imp-table{width:100%;border-collapse:collapse;font-size:.88rem}
.imp-table th{text-align:left;color:#64748b;font-weight:600;padding:8px 10px;border-bottom:1px solid #e5e9f2;font-size:.78rem;text-transform:uppercase;letter-spacing:.04em}
.imp-table td{padding:10px;border-bottom:1px solid #f1f5f9;vertical-align:top;color:#1e293b}
.imp-table td.now{color:#94a3b8;max-width:280px}
.imp-table td.new{max-width:420px}
.imp-table .clip{max-height:96px;overflow:auto;display:block}
.imp-same{color:#94a3b8;font-size:.8rem}
.imp-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:12px;border:0;font-weight:600;cursor:pointer;text-decoration:none;font-size:.92rem}
.imp-btn.pri{background:#1e3a8a;color:#fff}.imp-btn.sec{background:#eef2fb;color:#1e3a8a}
.imp-new{display:none;gap:10px;flex-wrap:wrap;margin-top:10px}
.imp-steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin:6px 0 20px}
.imp-step{background:#f8fafc;border-radius:12px;padding:16px;font-size:.88rem;color:#334155}
.imp-step b{display:block;color:#1e3a8a;margin-bottom:4px}
.imp-res td{padding:10px;border-bottom:1px solid #f1f5f9}
</style>

<main class="main-content">
<div class="content-wrapper">
    <div class="page-header"><div class="page-header-content">
        <h1><i class="fas fa-file-import"></i> Import Profile Forms</h1>
        <p class="page-description">Update the Staff &amp; Faculty directory from the profile form responses.</p>
    </div></div>

    <div style="background:linear-gradient(135deg,<?php echo $accent;?>cc,<?php echo $accent;?>);padding:26px 30px;border-radius:14px;color:#fff;margin-bottom:26px;">
        <a href="manage_directory.php" style="color:rgba(255,255,255,.85);text-decoration:none;font-size:.85rem;font-weight:600;display:inline-flex;align-items:center;gap:6px;margin-bottom:8px;"><i class="fas fa-chevron-left"></i> Back to Directory</a>
        <h2 style="margin:0;font-size:1.7rem;font-weight:600;">Faculty &amp; Staff Profile responses</h2>
    </div>

    <?php if ($error): ?>
    <div style="margin-bottom:20px;border-radius:12px;padding:15px 18px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-weight:600;">
        <i class="fas fa-triangle-exclamation"></i> <?php echo $e($error); ?>
    </div>
    <?php endif; ?>

<?php if ($step === 'upload'): ?>
    <div class="imp-card">
        <div class="imp-steps">
            <div class="imp-step"><b>1. Download the responses</b>In Google Forms open Responses → the Sheets icon, then File → Download → Excel (.xlsx) or CSV.</div>
            <div class="imp-step"><b>2. Upload it here</b>Each response is matched to the right person by email or name.</div>
            <div class="imp-step"><b>3. Check and save</b>You see every change first and untick anything you don't want.</div>
        </div>
        <form method="POST" enctype="multipart/form-data" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
            <?php echo vvu_csrf_field(); ?>
            <input type="hidden" name="action" value="preview">
            <input type="file" name="responses" accept=".xlsx,.csv" required style="padding:10px;border:2px dashed #cbd5e1;border-radius:12px;background:#f8fafc;">
            <button class="imp-btn pri" type="submit"><i class="fas fa-magnifying-glass"></i> Read responses</button>
        </form>
        <p style="margin:16px 0 0;color:#64748b;font-size:.85rem;">
            Photos: for photos to come in automatically, open the form's upload folder in Google Drive and share it as <b>"Anyone with the link can view"</b>. Otherwise upload those photos by hand.
        </p>
    </div>

<?php elseif ($step === 'review'): ?>
    <form method="POST">
        <?php echo vvu_csrf_field(); ?>
        <input type="hidden" name="action" value="apply">
        <p style="color:#475569;margin:0 0 18px;"><b><?php echo count($records); ?></b> response<?php echo count($records) === 1 ? '' : 's'; ?> found. Check who each one belongs to and which details to save.</p>

        <?php foreach ($records as $i => $rec):
            $values  = vvu_imp_values($rec);
            $matches = vvu_imp_matches($rec, $people);
            $bestId  = $matches ? array_key_first($matches) : null;
            $best    = $bestId ? $byId[$bestId] : null;
            $score   = $bestId ? $matches[$bestId] : 0;
            $cat     = mb_strtolower($rec['category'] ?? '');
            $guessTier = preg_match('/academic|faculty|lectur|teaching/', $cat) && !str_contains($cat, 'non') ? 'faculty'
                       : (str_contains($cat, 'junior') ? 'junior_staff' : (str_contains($cat, 'senior staff') ? 'senior_staff' : 'senior_member'));
        ?>
        <div class="imp-card" data-imp-row>
            <div class="imp-head">
                <div>
                    <h3 class="imp-name"><?php echo $e(trim(($rec['title'] ?? '') . ' ' . $rec['name'])); ?></h3>
                    <p class="imp-sub"><?php echo $e(implode(' · ', array_filter([$rec['job_title'] ?? '', $rec['email'] ?? '', $rec['category'] ?? '']))); ?></p>
                </div>
                <?php if ($score >= 80): ?><span class="imp-pill ok">Matched</span>
                <?php elseif ($score): ?><span class="imp-pill maybe">Possible match: please check</span>
                <?php else: ?><span class="imp-pill none">Not in the directory yet</span><?php endif; ?>
            </div>

            <label style="display:block;font-size:.82rem;font-weight:600;color:#475569;margin-bottom:6px;">Save to</label>
            <select name="match[<?php echo $i; ?>]" class="imp-select" data-imp-match>
                <?php if ($matches): ?>
                <optgroup label="Suggested">
                    <?php foreach ($matches as $pid => $sc): $p = $byId[$pid]; ?>
                    <option value="<?php echo $pid; ?>" <?php echo $pid === $bestId ? 'selected' : ''; ?>><?php echo $e($p['name'] . ' (' . ($p['job_title'] ?: $p['type']) . ')'); ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>
                <optgroup label="Other choices">
                    <option value="new" <?php echo $bestId ? '' : 'selected'; ?>>Add as a new profile</option>
                    <option value="skip">Skip this response</option>
                </optgroup>
                <optgroup label="Everyone in the directory">
                    <?php foreach ($people as $p): if (isset($matches[(int) $p['id']])) continue; ?>
                    <option value="<?php echo (int) $p['id']; ?>"><?php echo $e($p['name'] . ' (' . ($p['job_title'] ?: $p['type']) . ')'); ?></option>
                    <?php endforeach; ?>
                </optgroup>
            </select>

            <div class="imp-new" data-imp-new>
                <select name="tier[<?php echo $i; ?>]" class="imp-select" style="min-width:220px">
                    <option value="faculty" <?php echo $guessTier === 'faculty' ? 'selected' : ''; ?>>Faculty (teaching)</option>
                    <?php foreach ($STAFF_TIERS as $k => $label): ?>
                    <option value="<?php echo $k; ?>" <?php echo $guessTier === $k ? 'selected' : ''; ?>>Staff: <?php echo $e($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="group[<?php echo $i; ?>]" class="imp-select" style="min-width:260px" title="Faculty group (for teaching staff)">
                    <?php foreach ($faculty_groups as $g): ?>
                    <option value="<?php echo $e($g); ?>"><?php echo $e($g); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <table class="imp-table" style="margin-top:16px">
                <thead><tr><th style="width:36px"></th><th>Detail</th><th>Now<?php echo $best ? '' : ''; ?></th><th>From the form</th></tr></thead>
                <tbody>
                <?php foreach ($values as $col => $new):
                    $now = $best[$col] ?? '';
                    $same = $col === 'image_url' ? false : ($plain($now) === $plain($new));
                ?>
                <tr>
                    <td><input type="checkbox" name="fields[<?php echo $i; ?>][]" value="<?php echo $col; ?>" <?php echo $same ? '' : 'checked'; ?>></td>
                    <td style="font-weight:600;white-space:nowrap"><?php echo $e($FIELD_LABELS[$col] ?? $col); ?></td>
                    <td class="now"><span class="clip"><?php
                        if ($col === 'image_url') { echo $now ? 'Has a photo' : 'No photo'; }
                        else { echo $now !== '' && $now !== null ? $e($plain($now)) : '<em>empty</em>'; } ?></span></td>
                    <td class="new"><span class="clip"><?php
                        if ($col === 'image_url') { echo '<a href="' . $e($new) . '" target="_blank" rel="noopener">Photo link</a>'; }
                        else { echo $col === 'bio' || in_array($col, ['education', 'research_interests', 'publications'], true) ? strip_tags($new, '<p><br><strong><a>') : $e($new); }
                        if ($same) { echo ' <span class="imp-same">(no change)</span>'; } ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($best): ?><p class="imp-sub" style="margin-top:10px">"Now" shows <?php echo $e($best['name']); ?>'s current details.</p><?php endif; ?>
        </div>
        <?php endforeach; ?>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:40px;">
            <button type="submit" class="imp-btn pri"><i class="fas fa-check"></i> Save ticked details</button>
            <button type="submit" class="imp-btn sec" name="action" value="restart" formnovalidate><i class="fas fa-rotate-left"></i> Start again</button>
        </div>
    </form>
    <script>
    document.querySelectorAll('[data-imp-row]').forEach(function (row) {
        var sel = row.querySelector('[data-imp-match]'), box = row.querySelector('[data-imp-new]');
        function sync() { box.style.display = sel.value === 'new' ? 'flex' : 'none'; }
        sel.addEventListener('change', sync); sync();
    });
    </script>

<?php else: /* done */ ?>
    <div class="imp-card">
        <h3 class="imp-name" style="margin-bottom:14px">Import finished</h3>
        <table class="imp-table imp-res">
            <thead><tr><th>Person</th><th>Result</th><th>Note</th></tr></thead>
            <tbody>
            <?php foreach ($results as $r): ?>
            <tr>
                <td style="font-weight:600"><?php echo $e($r['name']); ?></td>
                <td><?php
                    if ($r['status'] === 'updated') { echo '<span class="imp-pill ok">Updated</span>'; }
                    elseif ($r['status'] === 'added') { echo '<span class="imp-pill ok">Added</span>'; }
                    elseif ($r['status'] === 'failed') { echo '<span class="imp-pill maybe" style="background:#fef2f2;color:#b91c1c">Not saved</span>'; }
                    else { echo '<span class="imp-pill none">Skipped</span>'; } ?></td>
                <td style="color:#475569"><?php echo $e($r['note'] ?: ''); ?>
                    <?php if (!empty($r['id'])): ?> <a href="edit_directory.php?id=<?php echo (int) $r['id']; ?>">Edit</a> · <a href="../profile.php?id=<?php echo (int) $r['id']; ?>" target="_blank">View</a><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap">
            <a class="imp-btn pri" href="import_directory_forms.php"><i class="fas fa-file-import"></i> Import another file</a>
            <a class="imp-btn sec" href="manage_directory.php">Back to Directory</a>
        </div>
    </div>
<?php endif; ?>
</div>
</main>
<?php include 'footer.php'; ?>
