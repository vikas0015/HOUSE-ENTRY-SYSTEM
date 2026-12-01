<?php
require __DIR__ . '/config.php';

if (isset($_GET['logout'])) { unset($_SESSION['admin']); header('Location: admin.php'); exit; }

if (isset($_POST['password'])) {
    if (hash_equals(ADMIN_PASSWORD, (string)$_POST['password'])) { $_SESSION['admin'] = true; header('Location: admin.php'); exit; }
    $loginError = 'Wrong password';
}
if (empty($_SESSION['admin'])): ?>
<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title>
<style>body{font-family:system-ui,Arial;background:#0f172a;display:flex;justify-content:center;align-items:center;height:100vh;margin:0}
form{background:#1e293b;padding:28px;border-radius:14px;color:#fff;width:290px}input,button{width:100%;padding:12px;margin-top:12px;font-size:16px;border-radius:8px;border:0;box-sizing:border-box}
button{background:#6366f1;color:#fff;cursor:pointer}.e{color:#fca5a5;margin-top:8px}</style></head>
<body><form method="post"><h2 style="margin:0">Admin Login</h2>
<input type="password" name="password" placeholder="Password" autofocus>
<?php if (!empty($loginError)) echo '<div class="e">' . h($loginError) . '</div>'; ?>
<button>Login</button></form></body></html>
<?php exit; endif;

// ---- delete entry ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id']) && csrf_ok($_POST['csrf'] ?? '')) {
    $id = (int)$_POST['delete_id'];
    $st = db()->prepare("SELECT photo FROM visitors WHERE id=?"); $st->execute([$id]);
    if ($r = $st->fetch()) {
        @unlink(UPLOAD_DIR . basename($r['photo']));
        db()->prepare("DELETE FROM visitors WHERE id=?")->execute([$id]);
    }
    header('Location: admin.php'); exit;
}

// ---- filters ----
$from  = $_GET['from']  ?? date('Y-m-d');
$to    = $_GET['to']    ?? date('Y-m-d');
$floor = (int)($_GET['floor'] ?? 0);
$q     = trim($_GET['q'] ?? '');

$where = ["date(entered_at) BETWEEN ? AND ?"]; $args = [$from, $to];
if ($floor) { $where[] = "floor = ?"; $args[] = $floor; }
if ($q !== '') { $where[] = "(name LIKE ? OR phone LIKE ?)"; $args[] = "%$q%"; $args[] = "%$q%"; }
$sql = "SELECT * FROM visitors WHERE " . implode(' AND ', $where) . " ORDER BY id DESC";
$st = db()->prepare($sql); $st->execute($args); $rows = $st->fetchAll();

// ---- CSV export ----
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="entries_' . $from . '_to_' . $to . '.csv"');
    $o = fopen('php://output', 'w');
    fputcsv($o, ['ID', 'Name', 'Phone', 'Floor', 'Purpose', 'Public Consent', 'Entered At']);
    foreach ($rows as $r) fputcsv($o, [$r['id'], $r['name'], $r['phone'], $r['floor'], $r['purpose'],
                                    $r['public_consent'] ? 'Yes' : 'No', $r['entered_at']]);
    exit;
}
$qs = http_build_query(['from' => $from, 'to' => $to, 'floor' => $floor, 'q' => $q]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entry Log</title>
<style>
  body{font-family:system-ui,Arial,sans-serif;margin:0;background:#f1f5f9;color:#0f172a}
  header{background:#0f172a;color:#fff;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
  header a{color:#a5b4fc;margin-left:14px;text-decoration:none}
  .wrap{padding:16px;max-width:1100px;margin:auto}
  form.f{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
  form.f input,form.f select,form.f button,.csv{padding:9px 12px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;background:#fff}
  form.f button{background:#6366f1;color:#fff;border:0;cursor:pointer}
  .csv{background:#16a34a;color:#fff;text-decoration:none;border:0}
  table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden}
  th,td{padding:10px;text-align:left;border-bottom:1px solid #e2e8f0;font-size:14px}
  th{background:#e2e8f0}
  td img{width:54px;height:54px;object-fit:cover;border-radius:50%;cursor:zoom-in}
  .del{background:#ef4444;color:#fff;border:0;padding:6px 10px;border-radius:6px;cursor:pointer}
  #zoom{display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:5;justify-content:center;align-items:center}
  #zoom img{max-width:90%;max-height:90%;border-radius:12px}
  .tbl{overflow-x:auto}
</style>
</head>
<body>
<header>
  <b>📋 Entry Log</b>
  <span><a href="qr.php" target="_blank">QR Code</a>
  <?php for ($i = 1; $i <= TOTAL_FLOORS; $i++): ?><a href="tv.php?floor=<?= $i ?>" target="_blank">TV <?= $i ?></a><?php endfor; ?>
  <a href="?logout=1">Logout</a></span>
</header>
<div class="wrap">
  <form class="f" method="get">
    <input type="date" name="from" value="<?= h($from) ?>">
    <input type="date" name="to" value="<?= h($to) ?>">
    <select name="floor"><option value="0">All floors</option>
      <?php for ($i = 1; $i <= TOTAL_FLOORS; $i++) echo '<option value="' . $i . '"' . ($floor === $i ? ' selected' : '') . '>Floor ' . $i . '</option>'; ?>
    </select>
    <input type="text" name="q" placeholder="Search name / phone" value="<?= h($q) ?>">
    <button>Filter</button>
    <a class="csv" href="?<?= h($qs) ?>&export=1">⬇ CSV</a>
  </form>

  <p><b><?= count($rows) ?></b> entries</p>
  <div class="tbl"><table>
    <tr><th>Photo</th><th>Name</th><th>Phone</th><th>Floor</th><th>Purpose</th><th>Public</th><th>Date &amp; Time</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><img src="uploads/<?= h($r['photo']) ?>" onclick="zoom(this.src)" alt=""></td>
      <td><?= h($r['name']) ?></td>
      <td><?= h($r['phone']) ?></td>
      <td><?= (int)$r['floor'] ?></td>
      <td><?= h($r['purpose']) ?></td>
      <td><?= !empty($r['public_consent']) ? 'Yes' : 'No' ?></td>
      <td><?= h(date('d M Y, h:i A', strtotime($r['entered_at']))) ?></td>
      <td><form method="post" onsubmit="return confirm('Delete this entry?')">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
        <button class="del">Delete</button></form></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" style="text-align:center;color:#64748b">No entries for this filter.</td></tr><?php endif; ?>
  </table></div>
</div>
<div id="zoom" onclick="this.style.display='none'"><img id="zi" alt=""></div>
<script>function zoom(s){document.getElementById('zi').src=s;document.getElementById('zoom').style.display='flex';}</script>
</body>
</html>
