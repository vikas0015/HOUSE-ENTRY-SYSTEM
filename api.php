<?php
// JSON feed used by the TV screens. Phone numbers are NOT exposed here.
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$floor = (int)($_GET['floor'] ?? 0);       // 0 = all floors
$limit = min(30, max(1, (int)($_GET['limit'] ?? 12)));
$after = isset($_GET['after']) ? max(0, (int)$_GET['after']) : null;

$sql = "SELECT id, name, floor, purpose, photo, entered_at FROM visitors WHERE public_consent = 1";
$args = [];
if ($after !== null) { $sql .= " AND id > ?"; $args[] = $after; }
if ($floor >= 1 && $floor <= TOTAL_FLOORS) { $sql .= " AND floor = ?"; $args[] = $floor; }
$sql .= ($after === null ? " ORDER BY id DESC" : " ORDER BY id ASC") . " LIMIT " . $limit;

$st = db()->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

$out = [];
foreach ($rows as $r) {
    $t = strtotime($r['entered_at']);
    $out[] = [
        'id'      => (int)$r['id'],
        'name'    => $r['name'],
        'floor'   => (int)$r['floor'],
        'purpose' => $r['purpose'],
        'photo'   => 'uploads/' . $r['photo'],
        'time'    => date('h:i A', $t),
        'date'    => date('d M', $t),
    ];
}
$latestId = $out ? ($after === null ? $out[0]['id'] : $out[count($out) - 1]['id']) : 0;
echo json_encode(['latest_id' => $latestId, 'entries' => $out]);
