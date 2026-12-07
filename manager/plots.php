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