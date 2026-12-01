<?php
// Open this page in your browser: it tells you exactly what to fix. DELETE it after setup.
$user = function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid())['name'] : get_current_user();
$dir  = __DIR__;
require __DIR__ . '/config.php';
try { db(); $dbres = [true, 'Connected to database ' . DB_NAME . ' - table ready']; }
catch (Exception $e) { $dbres = [false, $e->getMessage() . ' -> create the database "' . DB_NAME . '" in phpMyAdmin and check DB_USER/DB_PASS in config.php']; }
function ok($b){ return $b ? '<b style="color:green">OK</b>' : '<b style="color:red">PROBLEM</b>'; }
$items = [
  'PHP version (need 7.4+)'      => [version_compare(PHP_VERSION, '7.4', '>='), PHP_VERSION],
  'MySQL extension (pdo_mysql)'  => [extension_loaded('pdo_mysql'), 'install: sudo apt install php-mysql'],
  'Database connection'          => $dbres,
  'GD extension (image resize)'  => [extension_loaded('gd'), 'install: sudo apt install php-gd'],
  'Folder "uploads" writable'    => [is_writable("$dir/uploads"), "$dir/uploads"],
];
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Setup check</title>
<style>body{font-family:Arial;max-width:760px;margin:30px auto;padding:0 14px}td{padding:8px;border-bottom:1px solid #ddd}
pre{background:#111;color:#0f0;padding:14px;border-radius:8px;overflow:auto}</style></head><body>
<h2>Setup check</h2>
<p>PHP is running as user: <b><?= htmlspecialchars($user) ?></b></p>
<table>
<?php $bad = false; foreach ($items as $k => $v): if (!$v[0]) $bad = true; ?>
<tr><td><?= $k ?></td><td><?= ok($v[0]) ?></td><td><?= htmlspecialchars($v[1]) ?></td></tr>
<?php endforeach; ?>
</table>
<?php if (!is_writable("$dir/uploads")): ?>
<h3>Run this on your server to fix the folder permissions:</h3>
<pre>cd "<?= htmlspecialchars($dir) ?>"
sudo chown -R <?= htmlspecialchars($user) ?>:<?= htmlspecialchars($user) ?> uploads
sudo chmod -R 775 uploads</pre>
<p>No SSH access? In your hosting file manager / FTP client, set the permission of the <b>uploads</b> and <b>data</b> folders to <b>775</b> (or 777 if 775 does not work).</p>
<?php elseif (!$bad): ?>
<h3 style="color:green">Everything is fine. Delete check.php and start using the system.</h3>
<?php endif; ?>
</body></html>
