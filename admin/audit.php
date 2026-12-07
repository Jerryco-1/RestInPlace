<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_start_safe();
require_role('admin');
$page_title = 'Audit Log';

$f_user    = clean($_GET['user']   ?? '');
$f_module  = clean($_GET['module'] ?? '');
$f_date    = clean($_GET['date']   ?? '');

$page     = max(1, (int)($_GET['p'] ?? 1));
$per_page = 50;
$offset   = ($page - 1) * $per_page;

$where = '1=1'; $params = [];
if ($f_user)   { $where .= ' AND username LIKE ?'; $params[] = '%'.$f_user.'%'; }
if ($f_module) { $where .= ' AND module=?'; $params[] = $f_module; }
if ($f_date)   { $where .= ' AND DATE(created_at)=?'; $params[] = $f_date; }

$total_row = db_fetch_one("SELECT COUNT(*) AS cnt FROM audit_log WHERE {$where}", $params);
$total = (int)($total_row['cnt'] ?? 0);
$pages = max(1, (int)ceil($total / $per_page));

$logs = db_fetch_all("SELECT * FROM audit_log WHERE {$where} ORDER BY created_at DESC LIMIT {$per_page} OFFSET {$offset}", $params);

$modules = db_fetch_all('SELECT DISTINCT module FROM audit_log ORDER BY module');

require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h2>Audit Log</h2><p>Full history of all system actions.</p></div>
</div>

<!-- Filter -->
<form method="get" class="filter-bar">
  <div class="form-group">
    <label>Username</label>
    <input type="text" name="user" value="<?= h($f_user) ?>" placeholder="Filter by user…">
  </div>
  <div class="form-group">
    <label>Module</label>
    <select name="module">
      <option value="">All Modules</option>
      <?php foreach ($modules as $m): ?>
        <option value="<?= h($m['module']) ?>" <?= $f_module === $m['module'] ? 'selected' : '' ?>><?= h(ucfirst($m['module'])) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label>Date</label>
    <input type="date" name="date" value="<?= h($f_date) ?>">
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
  <div class="card-header">
    <h3>Log Entries (<?= number_format($total) ?> total)</h3>
    <span class="text-muted">Page <?= $page ?> of <?= $pages ?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Timestamp</th><th>User</th><th>Action</th><th>Module</th><th>Description</th><th>IP</th></tr>
      </thead>
      <tbody>
        <?php if (!$logs): ?>
          <tr><td colspan="6" class="text-muted" style="text-align:center;padding:20px;">No log entries found.</td></tr>
        <?php endif; ?>
        <?php foreach ($logs as $log): ?>
        <tr>
          <td class="nowrap text-muted" style="font-size:12px;"><?= h($log['created_at']) ?></td>
          <td><?= h($log['username']) ?></td>
          <td><code style="font-size:11px;background:#f3f4f6;padding:2px 6px;border-radius:4px;"><?= h($log['action']) ?></code></td>
          <td><?= h($log['module']) ?></td>
          <td><?= h($log['description']) ?></td>
          <td class="text-muted" style="font-size:12px;"><?= h($log['ip_address']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div class="pagination">
  <?php if ($page > 1): ?>
    <a href="?p=<?= $page-1 ?>&user=<?= h($f_user) ?>&module=<?= h($f_module) ?>&date=<?= h($f_date) ?>">← Prev</a>
  <?php endif; ?>
  <?php for ($i = max(1, $page-2); $i <= min($pages, $page+2); $i++): ?>
    <?php if ($i === $page): ?>
      <span class="current"><?= $i ?></span>
    <?php else: ?>
      <a href="?p=<?= $i ?>&user=<?= h($f_user) ?>&module=<?= h($f_module) ?>&date=<?= h($f_date) ?>"><?= $i ?></a>
    <?php endif; ?>
  <?php endfor; ?>
  <?php if ($page < $pages): ?>
    <a href="?p=<?= $page+1 ?>&user=<?= h($f_user) ?>&module=<?= h($f_module) ?>&date=<?= h($f_date) ?>">Next →</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>