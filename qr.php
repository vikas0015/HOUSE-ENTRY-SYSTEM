<?php
require __DIR__ . '/config.php';
$url = trim($_GET['url'] ?? '') ?: base_url() . 'index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrance QR Code</title>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>
  body{font-family:system-ui,Arial,sans-serif;text-align:center;margin:0;padding:30px;background:#fff;color:#111}
  h1{font-size:34px;margin:0 0 6px}
  p{color:#555}
  #qr{display:inline-block;padding:18px;border:3px solid #111;border-radius:16px;margin:20px 0}
  form{margin-top:20px}
  input{width:min(520px,90%);padding:10px;font-size:15px}
  button{padding:10px 18px;font-size:15px;cursor:pointer}
  @media print{form,.noprint{display:none}}
</style>
</head>
<body>
  <h1>Welcome! 👋</h1>
  <p>Scan this QR code with your phone camera to register your entry</p>
  <div id="qr"></div>
  <p style="word-break:break-all"><?= h($url) ?></p>
  <p class="noprint"><button onclick="window.print()">🖨️ Print</button></p>

  <form method="get" class="noprint">
    <p>If the address above is <b>localhost</b>, phones can't open it. Enter your server's LAN IP or domain:</p>
    <input name="url" value="<?= h($url) ?>">
    <button>Update QR</button>
  </form>
<script>
  new QRCode(document.getElementById('qr'), {text: <?= json_encode($url) ?>, width: 300, height: 300, correctLevel: QRCode.CorrectLevel.M});
</script>
</body>
</html>
