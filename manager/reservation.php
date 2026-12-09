<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_start_safe();
require_login();
$page_title = 'Reservations';

$action = clean($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);
$error  = '';



// ════════════════════════════════════════════════════════════
// POST: NEW / EDIT RESERVATION
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'reservation') {
    csrf_verify();
    $post_id    = (int)($_POST['id']               ?? 0);
    $plot_id    = (int)($_POST['plot_id']          ?? 0);
    $res_date   = clean($_POST['reservation_date'] ?? '');
    $total      = (float)($_POST['total_amount']   ?? 0);
    $notes      = clean($_POST['notes']            ?? '');
    $cl_name    = clean($_POST['client_name']      ?? '');
    $cl_contact = clean($_POST['client_contact']   ?? '');
    $cl_email   = clean($_POST['client_email']     ?? '');
    $cl_address = clean($_POST['client_address']   ?? '');

    if (!$cl_name || !$plot_id || !$res_date || $total <= 0) {
        $error = 'Client name, plot, date, and total amount are required.';
    } else {
        if ($post_id) {
            $res = db_fetch_one('SELECT * FROM reservations WHERE id=?', [$post_id]);
            if ($res) {
                db_query(
                    'UPDATE clients SET full_name=?,contact_number=?,email=?,address=? WHERE id=?',
                    [$cl_name, $cl_contact, $cl_email, $cl_address, $res['client_id']]
                );
                db_query(
                    'UPDATE reservations SET plot_id=?,reservation_date=?,total_amount=?,notes=? WHERE id=?',
                    [$plot_id, $res_date, $total, $notes, $post_id]
                );
                audit_log('update_reservation', 'reservations', 'Updated reservation #' . $post_id);
                redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $post_id, 'success', 'Reservation updated.');
            }
        } else {
            $plot = db_fetch_one('SELECT * FROM plots WHERE id=? AND status="available"', [$plot_id]);
            if (!$plot) {
                $error = 'Selected plot is not available.';
            } else {
                // Find or create client by name + contact
                $client = db_fetch_one(
                    'SELECT id FROM clients WHERE full_name=? AND contact_number=? LIMIT 1',
                    [$cl_name, $cl_contact]
                );
                if ($client) {
                    $client_id = $client['id'];
                    db_query('UPDATE clients SET email=?,address=? WHERE id=?', [$cl_email, $cl_address, $client_id]);
                } else {
                    db_query(
                        'INSERT INTO clients (full_name,contact_number,email,address) VALUES (?,?,?,?)',
                        [$cl_name, $cl_contact, $cl_email, $cl_address]
                    );
                    $client_id = db_last_id();
                }
                $res_no = generate_reservation_no();
                db_query(
                    'INSERT INTO reservations (reservation_no,client_id,plot_id,reserved_by,reservation_date,total_amount,amount_paid,status,notes)
                     VALUES (?,?,?,?,?,?,0,"pending_payment",?)',
                    [$res_no, $client_id, $plot_id, $_SESSION['user_id'], $res_date, $total, $notes]
                );
                $new_id = db_last_id();
                db_query('UPDATE plots SET status="reserved" WHERE id=?', [$plot_id]);
                audit_log('add_reservation', 'reservations', 'New reservation ' . $res_no);
                redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $new_id, 'success', 'Reservation created: ' . $res_no);
            }
        }
    }
}



// ════════════════════════════════════════════════════════════
// POST: ADD PAYMENT
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'payment') {
    csrf_verify();
    $res_id   = (int)($_POST['reservation_id'] ?? 0);
    $pay_date = clean($_POST['payment_date']   ?? '');
    $amount   = (float)($_POST['amount']       ?? 0);
    $or_no    = clean($_POST['or_number']      ?? '');
    $pay_note = clean($_POST['pay_notes']      ?? '');

    if (!$res_id || !$pay_date || $amount <= 0) {
        redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $res_id, 'error', 'Date and amount are required.');
    }
    $res = db_fetch_one('SELECT * FROM reservations WHERE id=?', [$res_id]);
    if (!$res) redirect(BASE_URL . '/manager/reservations.php', 'error', 'Reservation not found.');

    $db = db();
    $db->begin_transaction();
    try {
        db_query(
            'INSERT INTO payments (reservation_id,payment_date,amount,or_number,recorded_by,notes) VALUES (?,?,?,?,?,?)',
            [$res_id, $pay_date, $amount, $or_no, $_SESSION['user_id'], $pay_note]
        );
        $new_paid   = $res['amount_paid'] + $amount;
        $new_status = ($res['status'] === 'pending_payment') ? 'active' : $res['status'];
        db_query('UPDATE reservations SET amount_paid=?,status=? WHERE id=?', [$new_paid, $new_status, $res_id]);
        $db->commit();
        audit_log('add_payment', 'payments', 'Payment of ' . peso($amount) . ' on reservation #' . $res_id);
        redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $res_id, 'success', 'Payment of ' . peso($amount) . ' recorded.');
    } catch (Throwable $e) {
        $db->rollback();
        redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $res_id, 'error', 'Payment save failed: ' . $e->getMessage());
    }
}


// ════════════════════════════════════════════════════════════
// POST: RECORD BURIAL
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'burial') {
    csrf_verify();
    $res_id      = (int)($_POST['reservation_id'] ?? 0);
    $dec_name    = clean($_POST['deceased_name']  ?? '');
    $death_date  = clean($_POST['death_date']     ?? '');
    $burial_date = clean($_POST['burial_date']    ?? '');
    $permit_no   = clean($_POST['permit_no']      ?? '');
    $svc_notes   = clean($_POST['service_notes']  ?? '');

    if (!$res_id || !$dec_name || !$death_date || !$burial_date) {
        redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $res_id, 'error', 'Deceased name, death date, and burial date are required.');
    }
    $res = db_fetch_one('SELECT * FROM reservations WHERE id=?', [$res_id]);
    if (!$res) redirect(BASE_URL . '/manager/reservations.php', 'error', 'Reservation not found.');

    $db = db();
    $db->begin_transaction();
    try {
        db_query(
            'INSERT INTO burials (reservation_id,plot_id,deceased_name,death_date,burial_date,permit_no,service_notes,recorded_by)
             VALUES (?,?,?,?,?,?,?,?)',
            [$res_id, $res['plot_id'], $dec_name, $death_date, $burial_date, $permit_no, $svc_notes, $_SESSION['user_id']]
        );
        db_query('UPDATE plots SET status="occupied" WHERE id=?',         [$res['plot_id']]);
        db_query('UPDATE reservations SET status="completed" WHERE id=?', [$res_id]);
        $db->commit();
        audit_log('add_burial', 'burials', 'Burial recorded for ' . $dec_name . ' on reservation #' . $res_id);
        redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $res_id, 'success', 'Burial recorded. Plot marked Occupied.');
    } catch (Throwable $e) {
        $db->rollback();
        redirect(BASE_URL . '/manager/reservations.php?action=view&id=' . $res_id, 'error', 'Burial save failed: ' . $e->getMessage());
    }
}



// ════════════════════════════════════════════════════════════
// POST: CANCEL
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'cancel') {
    csrf_verify();
    $res_id = (int)($_POST['reservation_id'] ?? 0);
    $res = db_fetch_one('SELECT * FROM reservations WHERE id=?', [$res_id]);
    if ($res && !in_array($res['status'], ['cancelled', 'completed'])) {
        db_query('UPDATE reservations SET status="cancelled" WHERE id=?', [$res_id]);
        db_query('UPDATE plots SET status="available" WHERE id=?', [$res['plot_id']]);
        audit_log('cancel_reservation', 'reservations', 'Cancelled reservation #' . $res_id);
        redirect(BASE_URL . '/manager/reservations.php', 'success', 'Reservation cancelled.');
    }
    redirect(BASE_URL . '/manager/reservations.php', 'error', 'Cannot cancel this reservation.');
}



// ════════════════════════════════════════════════════════════
// LOAD DATA for VIEW / EDIT
// ════════════════════════════════════════════════════════════
$view_res      = null;
$payments_list = [];
$burial_record = null;

if ($action === 'view' && $id) {
    $view_res = db_fetch_one('
        SELECT r.*, c.full_name AS client_name, c.contact_number, c.email, c.address AS client_address,
               p.plot_code,
               u.full_name AS reserved_by_name
        FROM   reservations r
        JOIN   clients c ON c.id = r.client_id
        JOIN   plots   p ON p.id = r.plot_id
        JOIN   users   u ON u.id = r.reserved_by
        WHERE  r.id = ?', [$id]);

    if ($view_res) {
        $payments_list = db_fetch_all('
            SELECT pay.*, u.full_name AS recorded_by_name
            FROM   payments pay
            JOIN   users u ON u.id = pay.recorded_by
            WHERE  pay.reservation_id = ?
            ORDER  BY pay.payment_date DESC', [$id]);

        $burial_record = db_fetch_one('SELECT * FROM burials WHERE reservation_id=? LIMIT 1', [$id]);
    }
}

$edit_res  = null;
$edit_plot = null;
if ($action === 'edit' && $id) {
    $edit_res = db_fetch_one('
        SELECT r.*, c.full_name AS client_name, c.contact_number, c.email, c.address AS client_address
        FROM   reservations r
        JOIN   clients c ON c.id = r.client_id
        WHERE  r.id = ?', [$id]);
    if ($edit_res) {
    $edit_plot = db_fetch_one('SELECT id,plot_code FROM plots WHERE id=?', [$edit_res['plot_id']]);
    }
}


// Available plots — no price column
$plots_list = db_fetch_all('SELECT id,plot_code FROM plots WHERE status="available" ORDER BY plot_code');
if ($action === 'edit' && $edit_plot) {
    $exists = array_filter($plots_list, fn($p) => $p['id'] == $edit_plot['id']);
    if (!$exists) array_unshift($plots_list, $edit_plot);
}

// List filters
$f_status = clean($_GET['status'] ?? '');
$f_q      = clean($_GET['q']      ?? '');
$where    = '1=1';
$params   = [];
if ($f_status) { $where .= ' AND r.status=?'; $params[] = $f_status; }
if ($f_q) {
    $like = '%' . $f_q . '%';
    $where .= ' AND (c.full_name LIKE ? OR r.reservation_no LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}

$list = db_fetch_all("
    SELECT r.id, r.reservation_no, r.reservation_date, r.status, r.total_amount, r.balance,
           c.full_name AS client_name, p.plot_code
    FROM   reservations r
    JOIN   clients c ON c.id = r.client_id
    JOIN   plots   p ON p.id = r.plot_id
    WHERE  {$where}
    ORDER  BY r.created_at DESC", $params);

require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h2>Reservations</h2><p>Plot reservations, payments, and burials.</p></div>
  <a href="?action=new" class="btn btn-primary">+ New Reservation</a>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

    

<?php if ($action === 'view' && $view_res): ?>
<!-- ══════════════════════════════════════════
     VIEW
════════════════════════════════════════════ -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
<div>

  <!-- Summary -->
  <div class="card mb-2">
    <div class="card-header">
      <h3>Reservation <?= h($view_res['reservation_no']) ?></h3>
      <div style="display:flex;align-items:center;gap:8px;">
        <?= reservation_status_badge($view_res['status']) ?>
        <?php if (!in_array($view_res['status'], ['cancelled','completed'])): ?>
          <a href="?action=edit&id=<?= $id ?>" class="btn btn-sm btn-secondary">Edit</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="card-body">
      <div class="form-grid">
        <div>
          <label>Client</label>
          <p><strong><?= h($view_res['client_name']) ?></strong></p>
          <p class="text-muted">
            <?= h($view_res['contact_number']) ?>
            <?php if ($view_res['email']): ?> &middot; <?= h($view_res['email']) ?><?php endif; ?>
          </p>
          <?php if ($view_res['client_address']): ?>
            <p class="text-muted"><?= h($view_res['client_address']) ?></p>
          <?php endif; ?>
        </div>
        <div>
          <label>Plot</label>
          <p><strong><?= h($view_res['plot_code']) ?></strong></p>
        </div>
        <div><label>Reservation Date</label><p><?= fmt_date($view_res['reservation_date']) ?></p></div>
        <div><label>Reserved By</label><p><?= h($view_res['reserved_by_name']) ?></p></div>
        <div><label>Total Amount</label><p><strong><?= peso($view_res['total_amount']) ?></strong></p></div>
        <div><label>Amount Paid</label><p style="color:#16a34a;"><?= peso($view_res['amount_paid']) ?></p></div>
        <div>
          <label>Balance</label>
          <p style="font-weight:700;color:<?= $view_res['balance'] > 0 ? '#dc2626' : '#16a34a' ?>;">
            <?= peso($view_res['balance']) ?>
          </p>
        </div>
        <?php if ($view_res['notes']): ?>
          <div class="full"><label>Notes</label><p><?= h($view_res['notes']) ?></p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  

  <!-- Payment history + inline Add Payment -->
  <div class="card mb-2">
    <div class="card-header"><h3>Payments</h3></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Date</th><th>Amount</th><th>OR No.</th><th>Notes</th><th>By</th></tr>
        </thead>
        <tbody>
          <?php if (!$payments_list): ?>
            <tr><td colspan="5" class="text-muted" style="text-align:center;padding:14px;">No payments yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($payments_list as $pay): ?>
          <tr>
            <td class="nowrap"><?= fmt_date($pay['payment_date']) ?></td>
            <td class="nowrap"><strong><?= peso($pay['amount']) ?></strong></td>
            <td><?= h($pay['or_number'] ?: '—') ?></td>
            <td><?= h($pay['notes']     ?: '—') ?></td>
            <td><?= h($pay['recorded_by_name']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (!in_array($view_res['status'], ['cancelled','completed'])): ?>
    <div style="padding:16px 20px;border-top:1px solid var(--border);background:#fafafa;">
      <p style="font-size:13px;font-weight:600;color:var(--brand-dark);margin-bottom:12px;">Add Payment</p>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="_form" value="payment">
        <input type="hidden" name="reservation_id" value="<?= $id ?>">
        <div class="form-grid">
          <div class="form-group">
            <label>Date *</label>
            <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-group">
            <label>Amount (₱) *</label>
            <input type="number" name="amount" step="0.01" min="0.01" required placeholder="0.00">
          </div>
          <div class="form-group">
            <label>OR Number</label>
            <input type="text" name="or_number" placeholder="Official receipt no.">
          </div>
          <div class="form-group">
            <label>Notes</label>
            <input type="text" name="pay_notes" placeholder="Optional">
          </div>
        </div>
        <div class="form-actions" style="margin-top:12px;padding-top:12px;">
          <button type="submit" class="btn btn-primary">Save Payment</button>
        </div>
      </form>
    </div>
    <?php endif; ?>
  </div>

  

  <!-- Burial record or Record Burial form -->
  <?php if ($burial_record): ?>
  <div class="card">
    <div class="card-header"><h3>✝ Burial Record</h3></div>
    <div class="card-body">
      <div class="form-grid">
        <div><label>Deceased</label><p><strong><?= h($burial_record['deceased_name']) ?></strong></p></div>
        <div><label>Death Date</label><p><?= fmt_date($burial_record['death_date']) ?></p></div>
        <div><label>Burial Date</label><p><?= fmt_date($burial_record['burial_date']) ?></p></div>
        <div><label>Permit No.</label><p><?= h($burial_record['permit_no'] ?: '—') ?></p></div>
        <?php if ($burial_record['service_notes']): ?>
          <div class="full"><label>Service Notes</label><p><?= h($burial_record['service_notes']) ?></p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php elseif (in_array($view_res['status'], ['active','pending_payment'])): ?>
  <div class="card">
    <div class="card-header"><h3>✝ Record Burial</h3></div>
    <div class="card-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="_form" value="burial">
        <input type="hidden" name="reservation_id" value="<?= $id ?>">
        <div class="form-grid">
          <div class="form-group">
            <label>Deceased Full Name *</label>
            <input type="text" name="deceased_name" required>
          </div>
          <div class="form-group">
            <label>Death Date *</label>
            <input type="date" name="death_date" required>
          </div>
          <div class="form-group">
            <label>Burial Date *</label>
            <input type="date" name="burial_date" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-group">
            <label>Burial Permit No.</label>
            <input type="text" name="permit_no" placeholder="BP-2024-XXXX">
          </div>
          <div class="form-group full">
            <label>Service Notes</label>
            <textarea name="service_notes"></textarea>
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Save Burial Record</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

</div><!-- left column -->



<!-- Right: quick actions -->
<div>
  <div class="card">
    <div class="card-header"><h3>Actions</h3></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
      <?php if (!in_array($view_res['status'], ['cancelled','completed'])): ?>
        <a href="?action=edit&id=<?= $id ?>" class="btn btn-secondary">✏ Edit Reservation</a>
        <form method="post" onsubmit="return confirm('Cancel this reservation and free the plot?')">
          <?= csrf_field() ?>
          <input type="hidden" name="_form" value="cancel">
          <input type="hidden" name="reservation_id" value="<?= $id ?>">
          <button type="submit" class="btn btn-danger" style="width:100%;">✕ Cancel Reservation</button>
        </form>
      <?php else: ?>
        <p class="text-muted" style="font-size:12px;">Status: <?= reservation_status_badge($view_res['status']) ?></p>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/manager/reservations.php" class="btn btn-secondary">← Back to list</a>
    </div>
  </div>
</div>

</div><!-- grid -->



<?php elseif ($action === 'new' || $action === 'edit'): ?>
<!-- ══════════════════════════════════════════
     NEW / EDIT FORM
════════════════════════════════════════════ -->
<?php $r = $edit_res ?? []; ?>
<div class="card">
  <div class="card-header"><h3><?= $action === 'edit' ? 'Edit Reservation' : 'New Reservation' ?></h3></div>
  <div class="card-body">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="_form" value="reservation">
      <input type="hidden" name="id" value="<?= h($r['id'] ?? 0) ?>">

      <p style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:10px;">Client Details</p>
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="client_name" value="<?= h($r['client_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Contact Number</label>
          <input type="text" name="client_contact" value="<?= h($r['contact_number'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="client_email" value="<?= h($r['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Address</label>
          <input type="text" name="client_address" value="<?= h($r['client_address'] ?? '') ?>">
        </div>
      </div>

      <p style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin:18px 0 10px;">Reservation Details</p>
      <div class="form-grid">
        <div class="form-group">
          <label>Plot *</label>
          <select name="plot_id" required>
            <option value="">— Select Available Plot —</option>
            <?php foreach ($plots_list as $p): ?>
              <option value="<?= $p['id'] ?>"
                      <?= ($r['plot_id'] ?? 0) == $p['id'] ? 'selected' : '' ?>>
                <?= h($p['plot_code']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Reservation Date *</label>
          <input type="date" name="reservation_date" value="<?= h($r['reservation_date'] ?? date('Y-m-d')) ?>" required>
        </div>
        <div class="form-group">
          <label>Total Amount (₱) *</label>
          <input type="number" name="total_amount" value="<?= h($r['total_amount'] ?? '') ?>" step="0.01" min="0.01" required placeholder="Enter agreed amount">
        </div>
        <div class="form-group full">
          <label>Notes</label>
          <textarea name="notes"><?= h($r['notes'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save Reservation</button>
        <a href="<?= BASE_URL ?>/manager/reservations.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>



<?php else: ?>
<!-- ══════════════════════════════════════════
     LIST
════════════════════════════════════════════ -->
<form method="get" class="filter-bar">
  <div class="form-group">
    <label>Search</label>
    <input type="text" name="q" value="<?= h($f_q) ?>" placeholder="Res. no. or client name…">
  </div>
  <div class="form-group">
    <label>Status</label>
    <select name="status">
      <option value="">All</option>
      <?php foreach (['pending_payment','active','completed','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $f_status === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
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
  <div class="card-header"><h3>All Reservations (<?= count($list) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Res. No.</th><th>Client</th><th>Plot</th><th>Date</th><th>Total</th><th>Balance</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$list): ?>
          <tr><td colspan="8" class="text-muted" style="text-align:center;padding:20px;">No reservations found.</td></tr>
        <?php endif; ?>
        <?php foreach ($list as $r): ?>
        <tr>
          <td class="nowrap"><a href="?action=view&id=<?= $r['id'] ?>"><?= h($r['reservation_no']) ?></a></td>
          <td><?= h($r['client_name']) ?></td>
          <td class="nowrap"><?= h($r['plot_code']) ?></td>
          <td class="nowrap"><?= fmt_date($r['reservation_date']) ?></td>
          <td class="nowrap"><?= peso($r['total_amount']) ?></td>
          <td class="nowrap">
            <?= $r['balance'] > 0
              ? '<span style="color:#dc2626;">' . peso($r['balance']) . '</span>'
              : '<span style="color:#16a34a;">Paid</span>' ?>
          </td>
          <td><?= reservation_status_badge($r['status']) ?></td>
          <td><a href="?action=view&id=<?= $r['id'] ?>" class="btn btn-xs btn-secondary">View</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>