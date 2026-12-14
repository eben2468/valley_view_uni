<?php
include 'header.php';
include 'sidebar.php';
require_once('../includes/db_connect.php');

require_once('../includes/admin_roles.php');

$success_msg = "";
$error_msg = "";

$roles      = vvu_admin_roles();
$rolesReady = vvu_admin_roles_ready($pdo);
vvu_require_csrf();

/** Number of full administrators other than $exceptId. */
function vvu_other_full_admins(PDO $pdo, $exceptId)
{
    if (!vvu_admin_roles_ready($pdo)) { return 1; }
    $st = $pdo->prepare("SELECT COUNT(*) FROM admin_users WHERE role = 'admin' AND id <> ?");
    $st->execute([(int) $exceptId]);
    return (int) $st->fetchColumn();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Prevent deleting the currently logged-in user
    if ($id == $_SESSION['admin_id']) {
        $error_msg = "You cannot delete your own account while logged in.";
    } elseif (!vvu_csrf_valid($_GET['token'] ?? null)) {
        $error_msg = "That delete link has expired. Reload the page and try again.";
    } elseif (vvu_admin_role($pdo, $id) === 'admin' && vvu_other_full_admins($pdo, $id) === 0) {
        $error_msg = "This is the last Administrator account, so it cannot be deleted.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM admin_users WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success_msg = "Account deleted successfully.";
        } else {
            $error_msg = "Failed to delete account.";
        }
    }
}

// Handle Add New User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = isset($roles[$_POST['role'] ?? '']) ? $_POST['role'] : 'admin';

    if ($password !== $confirm_password) {
        $error_msg = "Passwords do not match.";
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error_msg = "Username already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            if ($rolesReady) {
                $stmt = $pdo->prepare("INSERT INTO admin_users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
                $ok = $stmt->execute([$username, $hashed_password, $full_name, $email, $role]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO admin_users (username, password, full_name, email) VALUES (?, ?, ?, ?)");
                $ok = $stmt->execute([$username, $hashed_password, $full_name, $email]);
            }
            if ($ok) {
                $success_msg = "New account created successfully.";
            } else {
                $error_msg = "Failed to create account.";
            }
        }
    }
}

// Handle Update User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_user'])) {
    $user_id = (int)$_POST['user_id'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $new_password = $_POST['new_password'];
    $role = isset($roles[$_POST['role'] ?? '']) ? $_POST['role'] : null;

    try {
        if ($role !== null && $rolesReady) {
            $current = vvu_admin_role($pdo, $user_id);
            if ($current === 'admin' && $role !== 'admin' && vvu_other_full_admins($pdo, $user_id) === 0) {
                throw new RuntimeException('This is the last Administrator account, so its role cannot be changed.');
            }
            if ($user_id == $_SESSION['admin_id'] && $role !== 'admin') {
                throw new RuntimeException('You cannot remove your own Administrator access. Ask another Administrator to do it.');
            }
            $pdo->prepare("UPDATE admin_users SET role = ? WHERE id = ?")->execute([$role, $user_id]);
        }
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admin_users SET full_name = ?, email = ?, username = ?, password = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $username, $hashed_password, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE admin_users SET full_name = ?, email = ?, username = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $username, $user_id]);
        }
        $success_msg = "User account updated successfully.";
    } catch (Exception $e) {
        $error_msg = "Failed to update user: " . $e->getMessage();
    }
}

// Fetch all users
$users = $pdo->query("SELECT * FROM admin_users ORDER BY id DESC")->fetchAll();
foreach ($users as &$u) { unset($u['password']); }   // never send hashes to the page
unset($u);
?>

<style>
    .manage-users-container {
        padding: 30px;
        position: relative;
    }
    
    /* Ensure Top Navbar is visible and high-priority */
    .top-header {
        background: #ffffff !important;
        position: sticky !important;
        top: 0 !important;
        z-index: 1050 !important; /* Higher than sidebar (1001) and modal (1000) */
        box-shadow: 0 2px 10px rgba(0,0,0,0.05) !important;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }
    .page-header h1 {
        font-size: 1.8rem;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
    }
    .btn-add-user {
        background: linear-gradient(135deg, #2547a8, #2547a8);
        color: #fff;
        padding: 12px 24px;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    .btn-add-user:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(37, 71, 168, 0.2);
    }
    
    .users-card {
        background: #fff;
        border-radius:14px;
        border:1px solid #e5e9f2;
        box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        overflow: hidden;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .users-table {
        width: 100%;
        border-collapse: collapse;
    }

    .users-table th {
        background: #f8fafc;
        padding: 16px 24px;
        text-align: left;
        font-weight: 700;
        color: #64748b;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid #f1f5f9;
    }

    .users-table td {
        padding: 16px 24px;
        border-bottom: 1px solid #f8fafc;
        color: #334155;
        font-size: 0.95rem;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background:#eef2ff;color:#1e3a8a;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        text-transform: uppercase;
    }

    .badge-research {
        background:#eef2ff;color:#1e3a8a;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .badge-admin {
        background:#eef2ff;color:#1e3a8a;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .action-btns {
        display: flex;
        gap: 8px;
    }

    .btn-action {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.2s;
    }

    .btn-edit { background: #f1f5f9; color: #475569; }
    .btn-edit:hover { background: #e2e8f0; color: #1e293b; }
    .btn-delete { background: #fef2f2; color: #ef4444; }
    .btn-delete:hover { background: #fee2e2; color: #dc2626; }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(4px);
    }

    .modal-content {
        background-color: #fff;
        margin: 5% auto;
        padding: 30px;
        border-radius:14px;
        width: 500px;
        max-width: 90%;
        box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .modal-header h2 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 600;
        color: #1e293b;
    }

    .close {
        font-size: 28px;
        font-weight: bold;
        color: #94a3b8;
        cursor: pointer;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 700;
        color: #475569;
        font-size: 0.9rem;
    }

    .form-control {
        width: 100%;
        padding: 12px 16px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
    }

    .form-control:focus {
        outline: none;
        border-color: #2547a8;
        box-shadow: 0 0 0 4px rgba(37, 71, 168, 0.1);
    }

    .alert {
        padding: 16px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-weight: 600;
    }
    .alert-success { background:#eef2ff;color:#1e3a8a; border: 1px solid #d1fae5; }
    .alert-error { background: #fef2f2; color: #ef4444; border: 1px solid #fee2e2; }
</style>

<main class="main-content">
    <div class="manage-users-container">
        
        <?php if ($success_msg): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
            <div class="alert alert-error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <div class="page-header">
            <div>
                <h1><i class="fas fa-user-shield me-2"></i> Admin Accounts</h1>
                <p class="text-muted">Manage people who have access to this administrative portal.</p>
            </div>
            <button class="btn-add-user" onclick="openModal()">
                <i class="fas fa-plus"></i>
                Create New Account
            </button>
        </div>

        <div class="users-card">
            <div class="table-responsive">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar" style="background:#eef2ff;color:#1e3a8a;">
                                        <?php echo strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                        <div style="font-size: 0.8rem; color: #64748b;"><?php echo htmlspecialchars($user['phone'] ?? 'No phone'); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><code style="background: #f1f5f9; padding: 4px 8px; border-radius: 6px; color: #2547a8;"><?php echo htmlspecialchars($user['username']); ?></code></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php $ur = $user['role'] ?? 'admin'; ?>
                                <span class="<?php echo $ur === 'research' ? 'badge-research' : 'badge-admin'; ?>"><?php echo htmlspecialchars($roles[$ur] ?? $ur); ?></span></td>
                            <td style="color: #94a3b8; font-size: 0.85rem;">
                                <?php $vvuLast = $user['last_login_at'] ?? $user['last_login'] ?? null; echo $vvuLast ? date('M d, Y', strtotime($vvuLast)) : 'Never'; ?>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-action btn-edit" title="Edit User" 
                                            onclick="openEditModal(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($user['id'] != $_SESSION['admin_id']): ?>
                                    <a href="?delete=<?php echo $user['id']; ?>&amp;token=<?php echo urlencode(vvu_csrf_token()); ?>" class="btn-action btn-delete" title="Delete User" onclick="return confirm('Are you sure you want to delete this account?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Create New Admin</h2>
            <span class="close" onclick="closeModal('addUserModal')">&times;</span>
        </div>
        <form method="POST" action="">
            <?php echo vvu_csrf_field(); ?>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="Enter full name" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" placeholder="Choose a username" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="Enter email address" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Create a strong password" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
            </div>
            <div class="form-group">
                <label>Access</label>
                <select name="role" class="form-select">
                    <?php foreach ($roles as $rk => $rl): ?>
                        <option value="<?php echo $rk; ?>"><?php echo $rl; ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color:#64748b;display:block;margin-top:6px">Research Office: signs in at /research/login and can only review profile claims and manage researchers, publications and their data. Page design and content stay with administrators.</small>
            </div>
            <div style="margin-top: 30px;">
                <button type="submit" name="add_user" class="btn-add-user" style="width: 100%; justify-content: center;">
                    Create Account
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Admin Account</h2>
            <span class="close" onclick="closeModal('editUserModal')">&times;</span>
        </div>
        <form method="POST" action="">
            <?php echo vvu_csrf_field(); ?>
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" id="edit_username" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" id="edit_email" class="form-control" required>
            </div>
            <div class="form-group">
                <label>New Password (leave blank to keep current)</label>
                <input type="password" name="new_password" class="form-control" placeholder="Enter new password">
            </div>
            <div class="form-group">
                <label>Access</label>
                <select name="role" id="edit_role" class="form-select">
                    <?php foreach ($roles as $rk => $rl): ?>
                        <option value="<?php echo $rk; ?>"><?php echo $rl; ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color:#64748b;display:block;margin-top:6px">Research Office: signs in at /research/login and can only review profile claims and manage researchers, publications and their data. Page design and content stay with administrators.</small>
            </div>
            <div style="margin-top: 30px;">
                <button type="submit" name="edit_user" class="btn-add-user" style="width: 100%; justify-content: center; background: #1e3a8a;">
                    Update Account
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('addUserModal').style.display = "block";
    }

    function openEditModal(user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_full_name').value = user.full_name;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_email').value = user.email;
        document.getElementById('edit_role').value = user.role || 'admin';
        document.getElementById('editUserModal').style.display = "block";
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = "none";
    }

    // Close modall when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = "none";
        }
    }
</script>

<?php include 'footer.php'; ?>
