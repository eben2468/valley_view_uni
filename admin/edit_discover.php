<?php
require_once('../includes/db_connect.php');
require_once('../includes/upload_helper.php');
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/image_helper.php';
require_once __DIR__ . '/../includes/homepage_cards.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$action = $_GET['action'] ?? 'edit';
$id = $_GET['id'] ?? null;

// The short description column is added by discover_card_descriptions.sql.
// Until that has been imported, the form hides the field and saves without it.
$has_style = vvu_discover_install($pdo);
$has_description = (bool) $pdo->query("SHOW COLUMNS FROM homepage_discover_cards LIKE 'description'")->fetch();

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM homepage_discover_cards WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: manage_homepage_content.php?tab=discover");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A pasted Google Photos link becomes its image URL; an upload still wins.
    $image_url = vvu_resolve_image_link($_POST['image_url'] ?? '', $link_error);
    
    // Handle file upload
    $uploaded_path = handleAdminFileUpload($_FILES['image_file'], 'discover');
    if ($uploaded_path) {
        $image_url = $uploaded_path;
    }

    if ($image_url === null) {
        $form_error = 'Image link: ' . $link_error;
    } else {
    $data = [$image_url, $_POST['title'], $_POST['link_url'], $_POST['display_order'], isset($_POST['is_active']) ? 1 : 0];
    if ($has_description) {
        $description = mb_substr(trim($_POST['description'] ?? ''), 0, 255);
        $data[] = $description !== '' ? $description : null;
        if ($action === 'add') {
            $pdo->prepare("INSERT INTO homepage_discover_cards (image_url, title, link_url, display_order, is_active, description) VALUES (?, ?, ?, ?, ?, ?)")->execute($data);
        } else {
            $pdo->prepare("UPDATE homepage_discover_cards SET image_url=?, title=?, link_url=?, display_order=?, is_active=?, description=? WHERE id=?")->execute([...$data, $id]);
        }
    } elseif ($action === 'add') {
        $pdo->prepare("INSERT INTO homepage_discover_cards (image_url, title, link_url, display_order, is_active) VALUES (?, ?, ?, ?, ?)")->execute($data);
    } else {
        $pdo->prepare("UPDATE homepage_discover_cards SET image_url=?, title=?, link_url=?, display_order=?, is_active=? WHERE id=?")->execute([...$data, $id]);
    }
    if ($has_style) {
        $is_cutout = vvu_deck_is_cutout((string) $image_url) ? 1 : 0;
        $fit = vvu_discover_fit(['is_cutout' => $is_cutout] + $_POST);
        $pdo->prepare("UPDATE homepage_discover_cards SET style = ?, is_cutout = ?, image_zoom = ?, image_x = ?, image_y = ? WHERE id = ?")->execute([vvu_deck_posted_style(null), $is_cutout, $fit['zoom'], $fit['x'], $fit['y'], $action === 'add' ? $pdo->lastInsertId() : $id]);
    }
    header("Location: manage_homepage_content.php?tab=discover");
    exit();
    }
}

$item = null;
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM homepage_discover_cards WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
if (!empty($form_error)) { $item = array_merge($item ?: [], $_POST); }

include 'header.php';
include 'sidebar.php';
?>
<main class="main-content">
    <h4><?= $action === 'add' ? 'Add' : 'Edit' ?> Discover Card</h4>
    <div class="row mt-4"><div class="col-lg-8"><div class="dashboard-card"><div class="card-body">
        <?php if (!empty($form_error)): ?><div class="alert alert-danger"><i class="fas fa-triangle-exclamation me-1"></i><?= htmlspecialchars($form_error) ?></div><?php endif; ?>
<form method="POST" enctype="multipart/form-data">
            <div class="mb-3"><label>Title *</label><input type="text" name="title" class="form-control" value="<?= htmlspecialchars($item['title'] ?? '') ?>" required></div>
            <?php if ($has_description): ?>
            <div class="mb-3">
                <label>Short Description</label>
                <input type="text" name="description" class="form-control" maxlength="255" value="<?= htmlspecialchars($item['description'] ?? '') ?>" placeholder="e.g. Entry requirements and how to apply">
                <small class="text-muted">Shown in small text above the card title on the homepage. Keep it short (a few words). Leave empty to show nothing.</small>
            </div>
            <?php else: ?>
            <div class="alert alert-warning py-2 small">To add a short description to this card, import <code>discover_card_descriptions.sql</code> into the database first.</div>
            <?php endif; ?>
            <div class="mb-3">
                <label>Image — Google Photos link or image URL</label>
                <input type="text" name="image_url" class="form-control" value="<?= htmlspecialchars($item['image_url'] ?? '') ?>" placeholder="https://photos.app.goo.gl/…  or  https://lh3.googleusercontent.com/…">
                <?php include __DIR__ . '/includes/google_photos_help.php'; ?>
            </div>
            <div class="mb-3">
                <label>Or Upload Image</label>
                <input type="file" name="image_file" class="form-control" accept="image/*" data-crop="3/2">
                <small class="text-muted">Uploading a file will override the link above. A picture with the background removed (PNG or WebP) stands free on the banner; choose &ldquo;Keep original&rdquo; for those. Once a picture is chosen you can change its size and position below.</small>
            </div>
            
            <?php if ($item && $item['image_url']): 
                $preview_url = vvu_admin_img_preview($item['image_url']);
            ?>
            <div class="mb-3">
                <label>Current Image</label><br>
                <img src="<?= htmlspecialchars($preview_url) ?>" alt="Preview" style="max-width: 200px; max-height: 150px;" class="img-thumbnail" onerror="this.style.display='none'">
            </div>
            <?php endif; ?>

            <?php if ($has_style) { include __DIR__ . '/includes/picture_fit.php'; } ?>

            <?php if ($has_style) { $picker_value = $item['style'] ?? ''; $picker_auto = true; include __DIR__ . '/includes/card_colour_picker.php'; } ?>

            <div class="mb-3"><label>Link URL *</label><input type="text" name="link_url" class="form-control" value="<?= htmlspecialchars($item['link_url'] ?? '') ?>" required></div>
            <div class="mb-3"><label>Display Order *</label><input type="number" name="display_order" class="form-control" value="<?= $item['display_order'] ?? 1 ?>" required></div>
            <div class="mb-3"><input type="checkbox" name="is_active" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>> Active</div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            <a href="manage_homepage_content.php?tab=discover" class="btn btn-secondary">Cancel</a>
            <?php if ($id): ?><button type="button" class="btn btn-danger" onclick="if(confirm('Delete?')) location.href='?delete=<?= $id ?>'"><i class="fas fa-trash"></i> Delete</button><?php endif; ?>
        </form>
    </div></div></div></div>
</main></div>
<?php include 'footer.php'; ?>
