<?php
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

$nonce = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'none'; img-src 'self' blob:; style-src 'nonce-$nonce'; script-src 'nonce-$nonce'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$topics = ['Hỗ trợ kỹ thuật', 'Tư vấn dịch vụ', 'Góp ý / Phản hồi', 'Khác'];
$mimes  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$e      = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$len    = fn($s) => preg_match_all('/./us', $s) ?: 0;
$str    = fn($v, $d = '') => is_string($v) ? trim($v) : $d;

$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

$data = ['name' => '', 'email' => '', 'topic' => $topics[0], 'message' => ''];
$err  = [];
$ok   = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if (!hash_equals($_SESSION['csrf'], $token)) {
        $err['form'] = 'Phiên gửi không hợp lệ (CSRF). Vui lòng thử lại.';
    } else {
        foreach ($data as $k => $v) $data[$k] = $str($_POST[$k] ?? null, $v);

        if ($data['name'] === '' || $len($data['name']) > 100) $err['name'] = 'Vui lòng nhập họ tên (tối đa 100 ký tự).';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Email không đúng định dạng.';
        if (!in_array($data['topic'], $topics, true)) $err['topic'] = 'Chủ đề không hợp lệ.';
        if ($len($data['message']) < 10 || $len($data['message']) > 500) $err['message'] = 'Nội dung phải từ 10 đến 500 ký tự.';

        $f = $_FILES['avatar'] ?? null;
        if (!is_array($f) || ($f['error'] ?? 4) === 4) {
            $err['avatar'] = 'Vui lòng chọn ảnh đại diện.'; // 1. Bắt buộc
        } elseif ($f['error'] !== UPLOAD_ERR_OK || !is_int($f['size']) || $f['size'] <= 0 || $f['size'] > 2 * 1024 * 1024) {
            $err['avatar'] = 'Ảnh tải lỗi hoặc vượt quá 2 MB.'; // 2. Dung lượng
        } elseif (!is_string($f['tmp_name'] ?? null) || !is_uploaded_file($f['tmp_name'])) {
            $err['avatar'] = 'Tệp tải lên không hợp lệ.';
        } else {
            $info = @getimagesize($f['tmp_name']);
            $mime = $info['mime'] ?? '';
            if (!isset($mimes[$mime])) $err['avatar'] = 'Chỉ nhận ảnh JPG, PNG, WEBP.'; // 3. Định dạng thực (chặn SVG/PHP)
        }

        if (!$err) {
            $dir = __DIR__ . '/uploads';
            if (!is_dir($dir) && mkdir($dir, 0755, true)) {
                file_put_contents("$dir/.htaccess", "Options -Indexes\n<FilesMatch \"\\.(?i:php|phtml|phar|svg|html?)$\">\nRequire all denied\n</FilesMatch>\n");
            }
            $file = bin2hex(random_bytes(8)) . '.' . $mimes[$mime];
            if (move_uploaded_file($f['tmp_name'], "$dir/$file")) {
                $ok = [...$data, 'avatar' => 'uploads/' . rawurlencode($file)];
                $data = ['name' => '', 'email' => '', 'topic' => $topics[0], 'message' => ''];
                $_SESSION['csrf'] = bin2hex(random_bytes(16));
            } else {
                $err['avatar'] = 'Không thể lưu ảnh.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Liên hệ</title>
<style nonce="<?= $e($nonce) ?>">
*,*::before,*::after{box-sizing:border-box}
body{margin:0;min-height:100dvh;display:grid;place-items:center;padding:24px 16px;background:#eef2f6;font:14px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#1e293b}
.card{width:100%;max-width:520px;background:#fff;padding:32px 28px;border:1px solid #dde3ea;border-radius:16px;box-shadow:0 12px 32px #0f172a12}
.head{text-align:center;margin-bottom:24px}
h1{margin:0 0 6px;color:#155e9c;font-size:28px;line-height:1.2;letter-spacing:-.02em}
.sub{margin:0;color:#526071;font-size:14px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}
.field{margin-bottom:16px;min-width:0}
.row{display:flex;justify-content:space-between;align-items:baseline;gap:8px}
label{display:block;font-weight:600;font-size:13.5px;color:#1e293b;margin-bottom:6px}
small{color:#526071;font-size:12px;font-variant-numeric:tabular-nums}
small.valid{color:#15803d}
small.over{color:#dc2626}
input,select,textarea,button{width:100%;font:inherit;color:#1e293b}
input[type=text],input[type=email],select,textarea{padding:10px 12px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;transition:border-color .15s,box-shadow .15s,background .15s}
input::placeholder,textarea::placeholder{color:#94a3b8}
textarea{resize:vertical;min-height:108px}
input:focus-visible,select:focus-visible,textarea:focus-visible,button:focus-visible{outline:0;border-color:#1a6cb5;box-shadow:0 0 0 3px #1a6cb526}
.bad{border-color:#ef4444!important;background:#fef2f2!important}
.bad:focus-visible{box-shadow:0 0 0 3px #ef444426}
.err{color:#dc2626;font-size:12.5px;margin:5px 0 0}
.alert-err{background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;padding:12px 14px;border-radius:10px;margin-bottom:18px;font-size:13.5px}
.ok{background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:14px;border-radius:10px;margin-bottom:20px;font-size:13.5px}
.ok-head{font-weight:700;margin-bottom:10px}
.ok-body{display:flex;gap:12px;align-items:flex-start}
.ok-body img{width:52px;height:52px;flex:0 0 52px;border-radius:50%;object-fit:cover;border:1px solid #86efac}
.ok-info{min-width:0;color:#1e293b;word-break:break-word}
.ok-info p{margin:0 0 2px}
.ok-info b{font-weight:600;color:#166534}
.upload{display:flex;align-items:center;gap:14px;padding:12px;border:1.5px dashed #cbd5e1;border-radius:10px;background:#f8fafc;transition:border-color .15s,background .15s}
.thumb{width:56px;height:56px;flex:0 0 56px;border-radius:50%;background:#e2e8f0;color:#475569;font-size:12px;font-weight:600;display:grid;place-items:center;overflow:hidden;border:1px solid #cbd5e1}
.thumb img{width:100%;height:100%;object-fit:cover;display:none}
.thumb img.show{display:block}
.thumb span.hide{display:none}
.upload-body{min-width:0;flex:1}
.upload-body input[type=file]{padding:0;border:0;background:0;font-size:12.5px;color:#334155}
.upload-body input[type=file]::file-selector-button{margin-right:10px;padding:6px 12px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;color:#1e293b;font-weight:600;font-size:12.5px;cursor:pointer}
.upload-body input[type=file]::file-selector-button:hover{background:#f1f5f9}
.checks{display:flex;flex-wrap:wrap;gap:4px 12px;list-style:none;margin:8px 0 0;padding:0;font-size:12px;color:#64748b}
.checks li::before{content:"• ";font-weight:700}
.checks li.pass{color:#15803d}
.checks li.pass::before{content:"✓ "}
.checks li.fail{color:#dc2626}
.checks li.fail::before{content:"✕ "}
button{margin-top:4px;background:#1a6cb5;color:#fff;border:0;border-radius:9px;font-weight:600;font-size:15px;padding:12px 16px;cursor:pointer;transition:background .15s,transform .08s}
button:hover{background:#145793}
button:active{transform:translateY(1px)}
@media(max-width:480px){.card{padding:24px 18px}.grid{grid-template-columns:1fr}.upload{flex-direction:column;align-items:flex-start}}
</style>
</head>
<body>
<form class="card" method="POST" enctype="multipart/form-data" novalidate>
  <input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
  <header class="head">
    <h1>Liên hệ</h1>
    <p class="sub">Vui lòng nhập đầy đủ thông tin bên dưới.</p>
  </header>

  <?php if (isset($err['form'])): ?>
    <div class="alert-err" role="alert"><?= $e($err['form']) ?></div>
  <?php endif ?>

  <?php if ($ok): ?>
    <div class="ok" role="status">
      <div class="ok-head">Gửi liên hệ thành công!</div>
      <div class="ok-body">
        <img src="<?= $e($ok['avatar']) ?>" alt="Ảnh đại diện">
        <div class="ok-info">
          <p><b>Họ tên:</b> <?= $e($ok['name']) ?></p>
          <p><b>Email:</b> <?= $e($ok['email']) ?></p>
          <p><b>Chủ đề:</b> <?= $e($ok['topic']) ?></p>
          <p><b>Nội dung:</b> <?= $e($ok['message']) ?></p>
        </div>
      </div>
    </div>
  <?php endif ?>

  <div class="grid">
    <div class="field">
      <label for="name">Họ tên</label>
      <input id="name" name="name" type="text" maxlength="100" autocomplete="name" value="<?= $e($data['name']) ?>" placeholder="Lê Văn Hào" class="<?= isset($err['name']) ? 'bad' : '' ?>">
      <?php if (isset($err['name'])): ?><p class="err" role="alert"><?= $e($err['name']) ?></p><?php endif ?>
    </div>

    <div class="field">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" autocomplete="email" value="<?= $e($data['email']) ?>" placeholder="haovanle@edu.vn" class="<?= isset($err['email']) ? 'bad' : '' ?>">
      <?php if (isset($err['email'])): ?><p class="err" role="alert"><?= $e($err['email']) ?></p><?php endif ?>
    </div>
  </div>

  <div class="field">
    <label for="topic">Chủ đề</label>
    <select id="topic" name="topic">
      <?php foreach ($topics as $t): ?>
        <option <?= $data['topic'] === $t ? 'selected' : '' ?>><?= $e($t) ?></option>
      <?php endforeach ?>
    </select>
  </div>

  <div class="field">
    <label for="avatar">Ảnh đại diện</label>
    <div class="upload <?= isset($err['avatar']) ? 'bad' : '' ?>">
      <div class="thumb" aria-hidden="true">
        <span id="prev-ph">Ảnh</span>
        <img id="prev" alt="">
      </div>
      <div class="upload-body">
        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp">
        <ul class="checks">
          <li id="c-req">Đã chọn ảnh</li>
          <li id="c-type">JPG, PNG, WEBP</li>
          <li id="c-size">Tối đa 2 MB</li>
        </ul>
      </div>
    </div>
    <?php if (isset($err['avatar'])): ?><p class="err" role="alert"><?= $e($err['avatar']) ?></p><?php endif ?>
  </div>

  <div class="field">
    <div class="row"><label for="message">Nội dung</label><small id="cnt"><?= $len($data['message']) ?> / 500</small></div>
    <textarea id="message" name="message" rows="4" maxlength="500" placeholder="Nhập nội dung liên hệ..." class="<?= isset($err['message']) ? 'bad' : '' ?>"><?= $e($data['message']) ?></textarea>
    <?php if (isset($err['message'])): ?><p class="err" role="alert"><?= $e($err['message']) ?></p><?php endif ?>
  </div>

  <button type="submit">Gửi liên hệ</button>
</form>

<script nonce="<?= $e($nonce) ?>">
const msg = document.getElementById('message'), cnt = document.getElementById('cnt');
const av = document.getElementById('avatar'), prev = document.getElementById('prev'), ph = document.getElementById('prev-ph');
const cReq = document.getElementById('c-req'), cType = document.getElementById('c-type'), cSize = document.getElementById('c-size');
const allowed = new Set(['image/jpeg', 'image/png', 'image/webp']);
let url = null;
const mark = (el, ok) => { el.classList.toggle('pass', ok === true); el.classList.toggle('fail', ok === false); };
msg.addEventListener('input', () => {
  const n = msg.value.trim().length;
  cnt.textContent = n + ' / 500';
  cnt.classList.toggle('valid', n >= 10 && n <= 500);
  cnt.classList.toggle('over', n > 0 && (n < 10 || n > 500));
});
av.addEventListener('change', () => {
  if (url) { URL.revokeObjectURL(url); url = null; }
  const f = av.files[0];
  if (!f) {
    mark(cReq, false); mark(cType, null); mark(cSize, null);
    prev.classList.remove('show'); ph.classList.remove('hide'); return;
  }
  const typeOk = allowed.has(f.type);
  const sizeOk = f.size > 0 && f.size <= 2 * 1024 * 1024;
  mark(cReq, true); mark(cType, typeOk); mark(cSize, sizeOk);
  prev.classList.toggle('show', typeOk);
  ph.classList.toggle('hide', typeOk);
  if (typeOk) { url = URL.createObjectURL(f); prev.src = url; }
});
</script>
</body>
</html>
