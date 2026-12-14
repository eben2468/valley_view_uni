<?php
/**
 * Admin sidebar. The items come from admin/includes/admin_nav.php, filtered
 * by the signed-in admin's role (includes/admin_roles.php), so a Research
 * Office account sees only the research pages. Styled by admin-theme.css.
 * #sidebar and .sidebar are kept: footer.php's menu toggle targets them.
 */
require_once __DIR__ . '/../includes/admin_roles.php';
require_once __DIR__ . '/includes/admin_nav.php';

$vvuSelf    = basename($_SERVER['PHP_SELF']);
$vvuPending = vvu_research_pending_claims($pdo);
[, $vvuCurrent] = vvu_admin_nav_current($vvuSelf);
?>
        <aside class="sidebar vx-side" id="sidebar" aria-label="Admin menu">
            <a class="vx-brand" href="<?php echo htmlspecialchars(vvu_admin_home($pdo)); ?>">
                <img src="../favicon-32.png" alt="" width="32" height="32">
                <span>
                    <strong>Valley View University</strong>
                    <small>Admin Console</small>
                </span>
            </a>

            <nav class="sidebar-nav vx-nav">
                <?php foreach (vvu_admin_nav_for($pdo) as $group => $items): ?>
                    <div class="vx-group">
                        <p class="vx-group__label"><?php echo htmlspecialchars($group); ?></p>
                        <ul>
                            <?php foreach ($items as $item):
                                $isActive = $vvuCurrent && $vvuCurrent['file'] === $item['file'];
                                $badge = ($item['badge'] ?? '') === 'claims' ? $vvuPending : 0;
                            ?>
                                <li class="<?php echo $isActive ? 'active' : ''; ?>">
                                    <a href="<?php echo htmlspecialchars($item['file']); ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>>
                                        <i class="fas <?php echo htmlspecialchars($item['icon']); ?>" aria-hidden="true"></i>
                                        <span><?php echo htmlspecialchars($item['label']); ?></span>
                                        <?php if ($badge): ?>
                                            <em class="vx-count" title="Waiting for review"><?php echo (int) $badge; ?></em>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </nav>

            <div class="vx-side__foot">
                <a href="../" target="_blank" rel="noopener"><i class="fas fa-globe" aria-hidden="true"></i><span>View website</span></a>
                <a href="logout.php"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Sign out</span></a>
            </div>
        </aside>
