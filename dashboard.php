<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_safe();
$page_title = 'Dashboard';

// ── Stats ────────────────────────────────────────────────────
$plot_stats = db_fetch_one('
    SELECT
        SUM(status = "available")  AS available,
        SUM(status = "reserved")   AS reserved,
        SUM(status = "occupied")   AS occupied
    FROM plots
');

$recent_reservations = db_fetch_all('
    SELECT r.id, r.reservation_no, r.reservation_date, r.status, r.total_amount, r.balance,
           c.full_name AS client_name, p.plot_code
    FROM   reservations r
    JOIN   clients c ON c.id = r.client_id
    JOIN   plots   p ON p.id = r.plot_id
    ORDER  BY r.created_at DESC
    LIMIT  10
');

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h2>Dashboard</h2>
    <p>Welcome back, <?= h($user['full_name']) ?> (<?= ucfirst(h($user['role'])) ?>)</p>
  </div>
  <a href="<?= BASE_URL ?>/manager/reservations.php?action=new" class="btn btn-primary">+ New Reservation</a>
</div>

<!-- 3 stat cards -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
  <div class="stat-card green">
    <div class="stat-label">Available</div>
    <div class="stat-value"><?= h($plot_stats['available']) ?></div>
    <div class="stat-sub">Plots ready to reserve</div>
  </div>
  <div class="stat-card accent">
    <div class="stat-label">Reserved</div>
    <div class="stat-value"><?= h($plot_stats['reserved']) ?></div>
    <div class="stat-sub">Awaiting payment / burial</div>
  </div>
  <div class="stat-card red">
    <div class="stat-label">Occupied</div>
    <div class="stat-value"><?= h($plot_stats['occupied']) ?></div>
    <div class="stat-sub">Interment recorded</div>
  </div>
</div>

<!-- Recent Reservations -->
<div class="card">
  <div class="card-header">
    <h3>Recent Reservations</h3>
    <a href="<?= BASE_URL ?>/manager/reservations.php" class="btn btn-sm btn-secondary">View all</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Res. No.</th><th>Client</th><th>Plot</th><th>Date</th><th>Total</th><th>Balance</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$recent_reservations): ?>
          <tr><td colspan="7" class="text-muted" style="text-align:center;padding:20px;">No reservations yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($recent_reservations as $r): ?>
        <tr>
          <td class="nowrap">
            <a href="<?= BASE_URL ?>/manager/reservations.php?action=view&id=<?= $r['id'] ?>">
              <?= h($r['reservation_no']) ?>
            </a>
          </td>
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
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>