<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_start_safe();
require_login();
$page_title = 'Plots';

$action = clean($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);
$error  = '';



// ── Save (add or edit) ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['_delete_plot'])) {
    csrf_verify();
    $post_id = (int)($_POST['id'] ?? 0);
    $data = [
        'plot_code' => clean($_POST['plot_code'] ?? ''),
        'capacity'  => max(1, (int)($_POST['capacity'] ?? 1)),
        'status'    => clean($_POST['status'] ?? 'available'),
        'notes'     => clean($_POST['notes']   ?? ''),
    ];

    if (!$data['plot_code']) {
        $error = 'Plot code is required.';
    } else {
        if ($post_id) {
            db_query(
                'UPDATE plots SET plot_code=?,capacity=?,status=?,notes=? WHERE id=?',
                [$data['plot_code'], $data['capacity'], $data['status'], $data['notes'], $post_id]
            );
            audit_log('update_plot', 'plots', 'Updated plot #' . $post_id);
            redirect(BASE_URL . '/manager/plots.php', 'success', 'Plot updated.');
        } else {
            db_query(
                'INSERT INTO plots (plot_code,capacity,status,notes) VALUES (?,?,?,?)',
                [$data['plot_code'], $data['capacity'], $data['status'], $data['notes']]
            );
            audit_log('add_plot', 'plots', 'Added plot ' . $data['plot_code']);
            redirect(BASE_URL . '/manager/plots.php', 'success', 'Plot added.');
        }
    }
}



// ── Delete (admin only, POST + CSRF) ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_delete_plot']) && is_admin()) {
    csrf_verify();
    $del_id = (int)($_POST['_delete_plot']);
    db_query('DELETE FROM plots WHERE id=?', [$del_id]);
    audit_log('delete_plot', 'plots', 'Deleted plot #' . $del_id);
    redirect(BASE_URL . '/manager/plots.php', 'success', 'Plot deleted.');
}



// ── Fetch for edit ───────────────────────────────────────────
$edit_plot = null;
if ($action === 'edit' && $id) {
    $edit_plot = db_fetch_one('SELECT * FROM plots WHERE id=?', [$id]);
}

// ── Status filter ────────────────────────────────────────────
$f_status = clean($_GET['status'] ?? '');
$where    = '1=1';
$params   = [];
if ($f_status) { $where .= ' AND status=?'; $params[] = $f_status; }

$plots = db_fetch_all("SELECT * FROM plots WHERE {$where} ORDER BY plot_code", $params);

require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h2>Plots</h2><p>Manage cemetery plot inventory.</p></div>
  <a href="?action=new" class="btn btn-primary">+ Add Plot</a>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

    

<?php if ($action === 'new' || $action === 'edit'): ?>
<div class="card mb-2">
  <div class="card-header"><h3><?= $action === 'edit' ? 'Edit Plot' : 'Add New Plot' ?></h3></div>
  <div class="card-body">
    <?php $p = $edit_plot ?? []; ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= h($p['id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Plot Code *</label>
          <input type="text" name="plot_code" value="<?= h($p['plot_code'] ?? '') ?>" required placeholder="e.g. GL-A-001">
        </div>
        <div class="form-group">
          <label>Capacity</label>
          <input type="number" name="capacity" value="<?= h($p['capacity'] ?? 1) ?>" min="1">
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status">
            <?php foreach (['available','reserved','occupied','maintenance'] as $s): ?>
              <option value="<?= $s ?>" <?= ($p['status'] ?? 'available') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group full">
          <label>Notes</label>
          <textarea name="notes"><?= h($p['notes'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save Plot</button>
        <a href="<?= BASE_URL ?>/manager/plots.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>



<!-- Filter bar -->
<form method="get" class="filter-bar">
  <div class="form-group">
    <label>Status</label>
    <select name="status">
      <option value="">All</option>
      <?php foreach (['available','reserved','occupied','maintenance'] as $s): ?>
        <option value="<?= $s ?>" <?= $f_status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group" style="justify-content:flex-end;">
    <label>&nbsp;</label>
    <div style="display:flex;gap:6px;">
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <a href="?" class="btn btn-secondary btn-sm">Clear</a>
    </div>
  </div>
</form>



<div class="card">
  <div class="card-header"><h3>Plot Inventory (<?= count($plots) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Plot Code</th><th>Capacity</th><th>Status</th><th>Notes</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$plots): ?>
          <tr><td colspan="5" class="text-muted" style="text-align:center;padding:20px;">No plots found.</td></tr>
        <?php endif; ?>
        <?php foreach ($plots as $p): ?>
        <tr>
          <td><strong><?= h($p['plot_code']) ?></strong></td>
          <td><?= h($p['capacity']) ?></td>
          <td><?= plot_status_badge($p['status']) ?></td>
          <td class="text-muted"><?= h($p['notes'] ?: '—') ?></td>
          <td class="nowrap">
            <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-xs btn-secondary">Edit</a>
            <?php if (is_admin()): ?>
            <form method="post" style="display:inline;"
                  onsubmit="return confirm('Delete plot <?= h(addslashes($p['plot_code'])) ?>? This cannot be undone.')">
              <?= csrf_field() ?>
              <input type="hidden" name="_delete_plot" value="<?= $p['id'] ?>">
              <button type="submit" class="btn btn-xs btn-danger">Del</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>