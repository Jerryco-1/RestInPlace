<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_start_safe();
require_role('admin');
$page_title = 'User Accounts';

$action = clean($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);
$error  = '';



// ── Save (add or edit) ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'user') {
    csrf_verify();
    $post_id   = (int)($_POST['id']        ?? 0);
    $username  = clean($_POST['username']  ?? '');
    $full_name = clean($_POST['full_name'] ?? '');
    $email     = clean($_POST['email']     ?? '');
    $role      = clean($_POST['role']      ?? 'manager');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (!$username || !$full_name) {
        $error = 'Username and full name are required.';
    } elseif ($password && $password !== $password2) {
        $error = 'Passwords do not match.';
    } elseif ($password && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $existing = db_fetch_one('SELECT id FROM users WHERE username=? AND id != ?', [$username, $post_id]);
        if ($existing) {
            $error = 'Username already taken.';
        } elseif ($post_id) {
            if ($password) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                db_query('UPDATE users SET username=?,full_name=?,email=?,role=?,is_active=?,password=? WHERE id=?',
                    [$username,$full_name,$email,$role,$is_active,$hash,$post_id]);
            } else {
                db_query('UPDATE users SET username=?,full_name=?,email=?,role=?,is_active=? WHERE id=?',
                    [$username,$full_name,$email,$role,$is_active,$post_id]);
            }
            audit_log('update_user', 'users', 'Updated user #' . $post_id);
            redirect(BASE_URL . '/admin/users.php', 'success', 'User updated.');
        } else {
            if (!$password) {
                $error = 'Password is required for new users.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                db_query('INSERT INTO users (username,password,full_name,email,role,is_active) VALUES (?,?,?,?,?,?)',
                    [$username,$hash,$full_name,$email,$role,1]);
                audit_log('add_user', 'users', 'Added user ' . $username);
                redirect(BASE_URL . '/admin/users.php', 'success', 'User created.');
            }
        }
    }
}



// ── Toggle active (POST + CSRF) ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'toggle') {
    csrf_verify();
    $tog_id = (int)($_POST['toggle_id'] ?? 0);
    if ($tog_id && $tog_id !== (int)$_SESSION['user_id']) {
        $u = db_fetch_one('SELECT id, is_active, username FROM users WHERE id=?', [$tog_id]);
        if ($u) {
            $new = $u['is_active'] ? 0 : 1;
            db_query('UPDATE users SET is_active=? WHERE id=?', [$new, $tog_id]);
            audit_log('toggle_user', 'users', ($new ? 'Activated' : 'Deactivated') . ' user ' . $u['username']);
            redirect(BASE_URL . '/admin/users.php', 'success', 'User status updated.');
        }
    }
    redirect(BASE_URL . '/admin/users.php', 'error', 'Cannot deactivate yourself.');
}



$edit_user = null;
if ($action === 'edit' && $id) {
    $edit_user = db_fetch_one('SELECT * FROM users WHERE id=?', [$id]);
}

$users = db_fetch_all('SELECT * FROM users ORDER BY role, full_name');

require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h2>User Accounts</h2><p>Manage system users and roles.</p></div>
  <a href="?action=new" class="btn btn-primary">+ Add User</a>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

    

<?php if ($action === 'new' || $action === 'edit'): ?>
<div class="card mb-2">
  <div class="card-header"><h3><?= $action === 'edit' ? 'Edit User' : 'Add New User' ?></h3></div>
  <div class="card-body">
    <?php $u = $edit_user ?? []; ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="_form" value="user">
      <input type="hidden" name="id" value="<?= h($u['id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Username *</label>
          <input type="text" name="username" value="<?= h($u['username'] ?? '') ?>" required autocomplete="off">
        </div>
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="full_name" value="<?= h($u['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" value="<?= h($u['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Role</label>
          <select name="role">
            <option value="manager" <?= ($u['role'] ?? 'manager') === 'manager' ? 'selected' : '' ?>>Manager</option>
            <option value="admin"   <?= ($u['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label>Password <?= $action === 'edit' ? '(leave blank to keep current)' : '*' ?></label>
          <input type="password" name="password" autocomplete="new-password"
                 placeholder="<?= $action === 'edit' ? 'Enter to change…' : 'Min 6 characters' ?>">
        </div>
        <div class="form-group">
          <label>Confirm Password</label>
          <input type="password" name="password2" autocomplete="new-password">
        </div>
        <?php if ($action === 'edit'): ?>
        <div class="form-group">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
            <input type="checkbox" name="is_active" value="1" <?= ($u['is_active'] ?? 1) ? 'checked' : '' ?>>
            Account Active
          </label>
        </div>
        <?php endif; ?>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save User</button>
        <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>