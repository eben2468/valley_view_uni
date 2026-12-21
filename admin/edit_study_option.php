<?php
require_once('../includes/db_connect.php');
require_once __DIR__ . '/../includes/admin_auth.php';
require_once('../includes/upload_helper.php');
require_once('../includes/image_helper.php');
require_once('../includes/homepage_cards.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$action = $_GET['action'] ?? 'edit';
$id = $_GET['id'] ?? null;
$has_picture = vvu_study_install($pdo);

if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM homepage_study_options WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        header("Location: manage_homepage_content.php?tab=study");
        exit();
    } catch (Exception $e) {
        $error = "Error deleting: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $btn1_text = $_POST['btn1_text'];
        $btn1_link = $_POST['btn1_link'];
        $btn1_style = $_POST['btn1_style'];
        $btn2_text = $_POST['btn2_text'];
        $btn2_link = $_POST['btn2_link'];
        $btn2_style = $_POST['btn2_style'];
        $accent_color = $_POST['accent_color'] ?? '#006B3F';
        $display_order = $_POST['display_order'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        // A pasted Google Photos link becomes its image URL; an upload still wins.
        $image_url = vvu_resolve_image_link($_POST['image_url'] ?? '', $link_error);
        $uploaded = handleAdminFileUpload($_FILES['image_file'] ?? null, 'homepage_cards');
        if ($uploaded) {
            if (!preg_match('/\.(jpe?g|png|gif|webp)$/i', $uploaded)) {
                throw new Exception('Please choose a picture (JPG, PNG or WebP).');
            }
            $image_url = $uploaded;
        } elseif (vvu_last_upload_error()) {
            throw new Exception(vvu_take_upload_error() ?: vvu_last_upload_error());
        } elseif ($image_url === null) {
            throw new Exception('Image link: ' . $link_error);
        }
        
        if ($action === 'add') {
            $sql = "INSERT INTO homepage_study_options 
                    (title, description, btn1_text, btn1_link, btn1_style, btn2_text, btn2_link, btn2_style, accent_color, display_order, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $description, $btn1_text, $btn1_link, $btn1_style, $btn2_text, $btn2_link, $btn2_style, $accent_color, $display_order, $is_active]);
        } else {
            $sql = "UPDATE homepage_study_options SET 
                    title=?, description=?, btn1_text=?, btn1_link=?, btn1_style=?, btn2_text=?, btn2_link=?, btn2_style=?, accent_color=?, display_order=?, is_active=? 
                    WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $description, $btn1_text, $btn1_link, $btn1_style, $btn2_text, $btn2_link, $btn2_style, $accent_color, $display_order, $is_active, $id]);
        }

        if ($has_picture) {
            $image_url = mb_substr((string) $image_url, 0, 500);
            $is_cutout = vvu_deck_is_cutout($image_url) ? 1 : 0;
            $fit = vvu_discover_fit(['is_cutout' => $is_cutout] + $_POST);
            $text = vvu_study_text_fit($_POST);
            $pdo->prepare("UPDATE homepage_study_options SET image_url = ?, style = ?, is_cutout = ?, image_zoom = ?, image_x = ?, image_y = ?, text_x = ?, text_width = ? WHERE id = ?")
                ->execute([$image_url, vvu_deck_posted_style(null), $is_cutout, $fit['zoom'], $fit['x'], $fit['y'], $text['x'], $text['width'], $action === 'add' ? $pdo->lastInsertId() : $id]);
        }
        
        header("Location: manage_homepage_content.php?tab=study");
        exit();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$option = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM homepage_study_options WHERE id = ?");
    $stmt->execute([$id]);
    $option = $stmt->fetch();
}
if (isset($error) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $option = array_merge($option ?: [], $_POST, ['is_active' => isset($_POST['is_active']) ? 1 : 0]);
}

include 'header.php';
include 'sidebar.php';
?>

        <main class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><?php echo $action === 'add' ? 'Add New' : 'Edit'; ?> Study Option Card</h4>
                <a href="manage_homepage_content.php?tab=study" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Cancel
                </a>
            </div>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <div class="card-body">
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Title *</label>
                                        <input type="text" name="title" class="form-control" 
                                               value="<?php echo htmlspecialchars($option['title'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description *</label>
                                    <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($option['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <?php if ($has_picture): $item = $option; ?>
                                <hr class="my-4">
                                <h6>Picture</h6>
                                <div class="mb-3">
                                    <label class="form-label">Upload a picture</label>
                                    <input type="file" name="image_file" class="form-control" accept="image/*" data-crop="1/1">
                                    <small class="text-muted">A picture with the background removed (PNG or WebP) stands free on the card; choose &ldquo;Keep original&rdquo; for those. An ordinary photo gets a slanted edge.</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Or an image link (Google Photos link or image address)</label>
                                    <input type="text" name="image_url" class="form-control" value="<?php echo htmlspecialchars($option['image_url'] ?? ''); ?>">
                                    <small class="text-muted">Empty this box to show the card without a picture.</small>
                                </div>
                                <?php $fit_text = true; include __DIR__ . '/includes/picture_fit.php'; ?>
                                <style>
                                /* The preview in the shape of the Choose Your Path card */
                                .cf-stage { padding-top: 32px; }
                                .cf-card { max-width: 577px; height: 248px; border-radius: 22px; }
                                .is-photo > .cf-clip { width: 40%; border-radius: 0 22px 22px 0; clip-path: polygon(20% 0, 100% 0, 100% 100%, 0 100%); }
                                .is-cut > .cf-clip { clip-path: inset(-160px 0 0 0 round 0 0 22px 22px); }
                                .is-cut > .cf-clip img { right: 0; width: 44%; height: calc(100% + 26px); }
                                .cf-words { flex-direction: column-reverse; width: 61%; padding-left: 34px; }
                                .cf-words div { max-width: 306px; font-size: 14.5px; line-height: 1.6; }
                                .cf-words .cf-title { max-width: none; margin: 0 0 12px; font-size: 24px; }
                                </style>
                                <?php $picker_value = $option['style'] ?? ''; $picker_auto = true; include __DIR__ . '/includes/card_colour_picker.php'; ?>
                                <?php endif; ?>

                                <hr class="my-4">
                                <h6>Button 1 (Outline)</h6>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Button 1 Text</label>
                                        <input type="text" name="btn1_text" class="form-control" 
                                               value="<?php echo htmlspecialchars($option['btn1_text'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Button 1 Link</label>
                                        <input type="text" name="btn1_link" class="form-control" 
                                               value="<?php echo htmlspecialchars($option['btn1_link'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Button 1 Style</label>
                                    <select name="btn1_style" class="form-select">
                                        <option value="outline" <?php echo ($option['btn1_style'] ?? 'outline') == 'outline' ? 'selected' : ''; ?>>Outline</option>
                                        <option value="filled" <?php echo ($option['btn1_style'] ?? 'outline') == 'filled' ? 'selected' : ''; ?>>Filled</option>
                                    </select>
                                </div>

                                <hr class="my-4">
                                <h6>Button 2 (Filled)</h6>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Button 2 Text</label>
                                        <input type="text" name="btn2_text" class="form-control" 
                                               value="<?php echo htmlspecialchars($option['btn2_text'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Button 2 Link</label>
                                        <input type="text" name="btn2_link" class="form-control" 
                                               value="<?php echo htmlspecialchars($option['btn2_link'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Button 2 Style</label>
                                    <select name="btn2_style" class="form-select">
                                        <option value="filled" <?php echo ($option['btn2_style'] ?? 'filled') == 'filled' ? 'selected' : ''; ?>>Filled</option>
                                        <option value="outline" <?php echo ($option['btn2_style'] ?? 'filled') == 'outline' ? 'selected' : ''; ?>>Outline</option>
                                    </select>
                                </div>
                                
                                <hr class="my-4">
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Display Order</label>
                                        <input type="number" name="display_order" class="form-control" 
                                               value="<?php echo htmlspecialchars($option['display_order'] ?? '0'); ?>" required>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-center pt-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_active" 
                                                   <?php echo ($option['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">Card Visible on Homepage</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg px-5">
                                        <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Add Card' : 'Save Changes'; ?>
                                    </button>
                                    <?php if ($action === 'edit' && $id): ?>
                                    <button type="button" class="btn btn-outline-danger ms-auto" 
                                            onclick="if(confirm('Delete this study option?')) window.location.href='edit_study_option.php?delete=<?php echo $id; ?>'">
                                        <i class="fas fa-trash"></i> Delete Card
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

<?php include 'footer.php'; ?>
