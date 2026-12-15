<?php
/** Add / edit one of the swipeable cards under the homepage banner. */
require_once('../includes/db_connect.php');
require_once __DIR__ . '/../includes/admin_auth.php';
require_once('../includes/upload_helper.php');
require_once('../includes/image_helper.php');
require_once('../includes/homepage_cards.php');

vvu_deck_install($pdo);
$back   = 'manage_homepage_content.php?tab=cards';
$id     = (int) ($_GET['id'] ?? 0);
$error  = '';

$card = ['title' => '', 'button_text' => 'Find out', 'link_url' => '', 'image_url' => '', 'style' => 'white', 'is_cutout' => 0, 'display_order' => 1, 'is_active' => 1];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM homepage_deck_cards WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        header("Location: $back");
        exit();
    }
    $card = $row;
} else {
    $card['display_order'] = 1 + (int) $pdo->query("SELECT COALESCE(MAX(display_order), 0) FROM homepage_deck_cards")->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    vvu_require_csrf();

    if (isset($_POST['delete']) && $id) {
        $pdo->prepare("DELETE FROM homepage_deck_cards WHERE id = ?")->execute([$id]);
        header("Location: $back&deck=deleted");
        exit();
    }

    $old_image = $card['image_url'];
    $text = fn($key, $max) => mb_substr(trim((string) ($_POST[$key] ?? '')), 0, $max);
    $card['title']         = $text('title', 120);
    $card['button_text']   = $text('button_text', 40);
    $card['link_url']      = $text('link_url', 500);
    $card['style']         = vvu_deck_posted_style('white');
    $card['display_order'] = (int) ($_POST['display_order'] ?? 1);
    $card['is_active']     = isset($_POST['is_active']) ? 1 : 0;

    // A pasted Google Photos link becomes its image URL; an upload still wins.
    $image  = vvu_resolve_image_link($_POST['image_url'] ?? '', $link_error);
    $upload = handleAdminFileUpload($_FILES['image_file'] ?? null, 'homepage_cards');
    if ($upload) {
        $image = $upload;
    } elseif (vvu_last_upload_error()) {
        $error = vvu_take_upload_error() ?: vvu_last_upload_error();
    } elseif ($image === null) {
        $error = 'Image link: ' . $link_error;
    }

    if ($error === '' && $upload && !preg_match('/\.(jpe?g|png|gif|webp)$/i', $upload)) {
        $error = 'Please choose a picture (JPG, PNG or WebP).';
    }
    if ($error === '' && ($card['title'] === '' || $card['button_text'] === '')) {
        $error = 'Please fill in the title and the button text.';
    }
    if ($error === '' && preg_match('#^\s*(javascript|data|vbscript):#i', $card['link_url'])) {
        $error = 'That button link is not allowed. Use a page such as fees-structure.php or a full https:// address.';
    }
    if ($error === '' && trim((string) $image) === '') {
        $error = 'Please add a picture.';
    }

    if ($error === '') {
        $card['image_url'] = mb_substr((string) $image, 0, 500);
        if ($card['image_url'] !== $old_image) {
            $card['is_cutout'] = vvu_deck_is_cutout($card['image_url']) ? 1 : 0;
        }
        $values = [];
        foreach (['title', 'button_text', 'link_url', 'image_url', 'style', 'is_cutout', 'display_order', 'is_active'] as $col) {
            $values[] = $card[$col];
        }
        if ($id) {
            $pdo->prepare("UPDATE homepage_deck_cards SET title=?, button_text=?, link_url=?, image_url=?, style=?, is_cutout=?, display_order=?, is_active=? WHERE id=?")->execute([...$values, $id]);
        } else {
            $pdo->prepare("INSERT INTO homepage_deck_cards (title, button_text, link_url, image_url, style, is_cutout, display_order, is_active) VALUES (?,?,?,?,?,?,?,?)")->execute($values);
        }
        header("Location: $back&deck=saved");
        exit();
    }
}

include 'header.php';
include 'sidebar.php';
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<main class="main-content">
    <h4><?= $id ? 'Edit' : 'Add' ?> Banner Card</h4>
    <div class="dashboard-card mt-4"><div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?= $h($error) ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <?= vvu_csrf_field() ?>
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="mb-3"><label class="form-label" for="dc-title">Title *</label>
                        <input type="text" id="dc-title" name="title" class="form-control" maxlength="120" value="<?= $h($card['title']) ?>" required>
                        <small class="text-muted">Two to four words. The second half is shown in a softer colour.</small></div>
                    <div class="mb-3"><label class="form-label" for="dc-btn">Button text *</label>
                        <input type="text" id="dc-btn" name="button_text" class="form-control" maxlength="40" value="<?= $h($card['button_text']) ?>" required></div>
                    <div class="mb-3"><label class="form-label" for="dc-link">Button link</label>
                        <input type="text" id="dc-link" name="link_url" class="form-control" maxlength="500" value="<?= $h($card['link_url']) ?>" placeholder="fees-structure.php or https://…">
                        <small class="text-muted">Leave empty to use the website's main Apply link (the one in the header).</small></div>
                    <div class="mb-3"><label class="form-label" for="dc-order">Position</label>
                        <input type="number" id="dc-order" name="display_order" class="form-control" min="1" style="max-width:120px" value="<?= (int) $card['display_order'] ?>">
                        <small class="text-muted">1 comes first.</small></div>
                    <div class="form-check"><input type="checkbox" class="form-check-input" id="dc-on" name="is_active" <?= $card['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="dc-on">Show this card on the homepage</label></div>
                </div>
                <div class="col-lg-6">
                    <?php $picker_value = $card['style']; include __DIR__ . '/includes/card_colour_picker.php'; ?>
                    <?php if ($card['image_url'] !== ''): ?>
                    <div class="mb-3"><label class="form-label d-block">Current picture</label>
                        <img src="<?= $h(vvu_admin_img_preview($card['image_url'])) ?>" alt="" style="max-width:220px;max-height:160px;background:#e2e8f0;border-radius:8px;"></div>
                    <?php endif; ?>
                    <div class="mb-3"><label class="form-label" for="dc-file">Upload a new picture</label>
                        <input type="file" id="dc-file" name="image_file" class="form-control" accept="image/jpeg,image/png,image/webp" data-crop="1/1">
                        <small class="text-muted">A PNG or WebP with the background removed looks best: choose &ldquo;Keep original&rdquo; when the crop window opens. An ordinary photo also works and fades softly into the card colour.</small></div>
                    <div class="mb-3"><label class="form-label" for="dc-img">Or picture link</label>
                        <input type="text" id="dc-img" name="image_url" class="form-control" value="<?= $h($card['image_url']) ?>">
                        <?php include __DIR__ . '/includes/google_photos_help.php'; ?></div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Save card</button>
                <a href="<?= $back ?>" class="btn btn-secondary">Cancel</a>
                <?php if ($id): ?><button type="submit" name="delete" value="1" formnovalidate class="btn btn-danger ms-auto" onclick="return confirm('Delete this card from the homepage?')">Delete</button><?php endif; ?>
            </div>
        </form>
    </div></div>
</main></div>
<?php include 'footer.php'; ?>
