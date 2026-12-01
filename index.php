<?php
require __DIR__ . '/config.php';

$errors = [];
$old = ['name' => '', 'phone' => '', 'floor' => '', 'purpose' => ''];
$profile = visitor_profile_id();
$old['name'] = $profile['name'];
$old['phone'] = $profile['phone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'The form upload exceeded the server request limit. Photos must be 10 MB or less.';
    }
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $errors[] = 'Your form session expired. Please try again.';
    }
    $old['name']    = trim($_POST['name'] ?? '');
    $old['phone']   = trim($_POST['phone'] ?? '');
    $old['floor']   = (int)($_POST['floor'] ?? 0);
    $old['purpose'] = trim($_POST['purpose'] ?? '');
    $publicConsent = isset($_POST['public_consent']) ? 1 : 0;

    if ($old['name'] === '' || mb_strlen($old['name']) > 80) $errors[] = 'Please enter your name.';
    $digits = preg_replace('/\D+/', '', $old['phone']);
    if (strlen($digits) < 7 || strlen($digits) > 15) $errors[] = 'Please enter a valid phone number.';
    if ($old['floor'] < 1 || $old['floor'] > TOTAL_FLOORS) $errors[] = 'Please choose the floor you are visiting.';
    // photo can come from camera or gallery input
    $file = null;
    foreach (['photo_camera', 'photo_gallery'] as $k) {
        if (!empty($_FILES[$k]['name']) && $_FILES[$k]['error'] !== UPLOAD_ERR_NO_FILE) { $file = $_FILES[$k]; break; }
    }
    if (!$file) {
        $errors[] = 'Please take a photo or choose one from your gallery.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_UPLOAD_BYTES) {
        $errors[] = 'Photo upload failed or is too large (max 10 MB).';
    }

    if (!$errors) {
        $saved = save_photo($file['tmp_name']);
        if (!$saved) {
            $errors[] = 'That file is not a valid image. Please try another photo.';
        } else {
            $now = date('Y-m-d H:i:s');
            $pdo = db();
            $pdo->beginTransaction();
            try {
                update_visitor_profile($profile['id'], $old['name'], $digits);
                $st = $pdo->prepare("INSERT INTO visitors
                    (name, phone, floor, purpose, photo, visitor_profile_id, public_consent, consent_at, entered_at, ip)
                    VALUES (?,?,?,?,?,?,?,?,?,?)");
                $st->execute([$old['name'], $digits, $old['floor'], $old['purpose'], $saved,
                              $profile['id'], $publicConsent, $now, $now, $_SERVER['REMOTE_ADDR'] ?? '']);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                @unlink(UPLOAD_DIR . basename($saved));
                throw $e;
            }
            $_SESSION['welcome'] = $old['name'];
            $_SESSION['welcome_floor'] = $old['floor'];
            header('Location: index.php?done=1');
            exit;
        }
    }
}

$done = isset($_GET['done']) && !empty($_SESSION['welcome']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Visitor Entry</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#0f172a;color:#e2e8f0;min-height:100vh;display:flex;justify-content:center;padding:16px}
  .card{width:100%;max-width:440px;background:#1e293b;border-radius:18px;padding:22px;box-shadow:0 10px 30px rgba(0,0,0,.4)}
  h1{margin:0 0 4px;font-size:22px}
  p.sub{margin:0 0 18px;color:#94a3b8;font-size:14px}
  label{display:block;font-size:13px;color:#94a3b8;margin:14px 0 6px}
  input[type=text],input[type=tel],select{width:100%;padding:13px;border-radius:10px;border:1px solid #334155;background:#0f172a;color:#fff;font-size:16px}
  .floors{display:flex;gap:8px}
  .floors label{flex:1;margin:0}
  .floors input{display:none}
  .floors span{display:block;text-align:center;padding:12px 0;border:1px solid #334155;border-radius:10px;cursor:pointer;color:#e2e8f0;font-size:15px}
  .floors input:checked + span{background:#6366f1;border-color:#6366f1;color:#fff;font-weight:600}
  .photo-box{display:flex;gap:10px}
  .btn{flex:1;text-align:center;padding:13px 8px;border-radius:10px;background:#334155;color:#fff;font-size:14px;cursor:pointer;border:0}
  .btn:active{background:#475569}
  .btn input{display:none}
  .consent{display:flex!important;align-items:flex-start;gap:9px;margin:16px 0 0!important;color:#cbd5e1!important;font-size:13px!important;line-height:1.45}
  .consent input{width:18px;height:18px;flex:0 0 18px;margin:2px 0 0}
  #preview{display:none;width:140px;height:140px;object-fit:cover;border-radius:50%;margin:14px auto 0;border:3px solid #6366f1}
  button.submit{width:100%;margin-top:22px;padding:15px;border:0;border-radius:12px;background:#6366f1;color:#fff;font-size:17px;font-weight:600;cursor:pointer}
  button.submit:disabled{opacity:.6}
  .err{background:#7f1d1d;color:#fecaca;padding:10px 14px;border-radius:10px;margin-bottom:12px;font-size:14px}
  .ok{text-align:center;padding:30px 0}
  .ok .tick{font-size:64px}
  a.again{color:#a5b4fc}
</style>
</head>
<body>
<div class="card">
<?php if ($done): ?>
  <div class="ok">
    <div class="tick">✅</div>
    <h1>Welcome, <?= h($_SESSION['welcome']) ?>!</h1>
    <p class="sub">Your entry is recorded. Floor <?= (int)$_SESSION['welcome_floor'] ?> has been notified.</p>
    <p><a class="again" href="index.php">Register another person</a></p>
  </div>
  <?php unset($_SESSION['welcome'], $_SESSION['welcome_floor']); ?>
<?php else: ?>
  <h1>👋 Visitor Entry</h1>
  <p class="sub">Please fill in your details to enter. Your name and phone are recorded for entry management. A private browser cookie can prefill them on your next visit. Public display of your name and photo is optional and requires your consent.</p>

  <?php foreach ($errors as $e): ?><div class="err"><?= h($e) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" id="f">
    <label>Full name</label>
    <input type="text" name="name" required maxlength="80" value="<?= h($old['name']) ?>" autocomplete="name">

    <label>Phone number</label>
    <input type="tel" name="phone" required inputmode="tel" maxlength="20" value="<?= h($old['phone']) ?>" autocomplete="tel">

    <label>Which floor are you visiting?</label>
    <div class="floors">
      <?php for ($i = 1; $i <= TOTAL_FLOORS; $i++): ?>
        <label><input type="radio" name="floor" value="<?= $i ?>" <?= (int)$old['floor'] === $i ? 'checked' : '' ?> required><span>Floor <?= $i ?></span></label>
      <?php endfor; ?>
    </div>

    <label>Purpose / whom to meet (optional)</label>
    <input type="text" name="purpose" maxlength="120" value="<?= h($old['purpose']) ?>">

    <label>Your photo</label>
    <div class="photo-box">
      <label class="btn">📷 Take photo
        <input type="file" name="photo_camera" id="cam" accept="image/*" capture="user">
      </label>
      <label class="btn">🖼️ From gallery
        <input type="file" name="photo_gallery" id="gal" accept="image/*">
      </label>
    </div>
    <img id="preview" alt="preview">

    <label class="consent">
      <input type="checkbox" name="public_consent" value="1">
      <span>I consent to my name and photo being shown publicly on the visitor TV display. You can leave this unchecked to keep the photo private to authorized staff.</span>
    </label>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

    <button class="submit" type="submit" id="go">Submit &amp; Enter</button>
  </form>
<?php endif; ?>
</div>

<script>
(function(){
  var cam=document.getElementById('cam'), gal=document.getElementById('gal'), pv=document.getElementById('preview');
  if(!cam) return;
  function show(inp, other){
    other.value='';
    if(inp.files && inp.files[0]){
      pv.src=URL.createObjectURL(inp.files[0]); pv.style.display='block';
    }
  }
  cam.addEventListener('change',function(){show(cam,gal);});
  gal.addEventListener('change',function(){show(gal,cam);});
  document.getElementById('f').addEventListener('submit',function(e){
    if(!cam.value && !gal.value){ e.preventDefault(); alert('Please add your photo first.'); return; }
    var b=document.getElementById('go'); b.disabled=true; b.textContent='Uploading…';
  });
})();
</script>
</body>
</html>
