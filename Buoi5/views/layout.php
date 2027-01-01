<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title ?? 'Mini Library') ?></title>
  <style nonce="<?= e($nonce ?? '') ?>">
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; background: #eef2f6; color: #1e293b; font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
    .topbar { background: #1e3a8a; color: #fff; padding: 14px 20px; }
    .topbar-inner { max-width: 1020px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .brand { color: #fff; text-decoration: none; font-weight: 700; font-size: 18px; }
    .nav { display: flex; gap: 10px; align-items: center; }
    .nav a { color: #e2e8f0; text-decoration: none; font-size: 13.5px; padding: 6px 10px; border-radius: 6px; }
    .nav a:hover { background: rgba(255,255,255,0.12); color: #fff; }
    .nav a.primary { background: #fff; color: #1e3a8a; font-weight: 600; }
    .wrap { max-width: 1020px; margin: 24px auto; padding: 0 16px 40px; }
    .card { background: #fff; border: 1px solid #dde3ea; border-radius: 12px; padding: 22px; box-shadow: 0 6px 20px rgba(15,23,42,.05); }
    h1 { margin: 0 0 6px; font-size: 22px; color: #0f172a; }
    .sub { margin: 0 0 18px; color: #526071; font-size: 13.5px; }
    .flash { margin-bottom: 16px; padding: 11px 14px; border-radius: 8px; font-size: 13.5px; border: 1px solid; }
    .flash-ok { background: #f0fdf4; border-color: #86efac; color: #166534; }
    .flash-err { background: #fef2f2; border-color: #fca5a5; color: #991b1b; }
    .toolbar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; align-items: center; }
    .toolbar input[type="text"], .toolbar select { padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; background: #fff; }
    .toolbar input[type="text"] { flex: 1; min-width: 200px; }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; min-width: 680px; }
    th, td { border-bottom: 1px solid #e2e8f0; padding: 10px 9px; text-align: left; vertical-align: middle; }
    th { background: #f8fafc; font-weight: 600; color: #334155; font-size: 13px; }
    .num { text-align: right; font-variant-numeric: tabular-nums; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .badge-ok { background: #dcfce7; color: #166534; }
    .badge-empty { background: #fee2e2; color: #991b1b; }
    .actions { display: flex; gap: 6px; align-items: center; }
    .actions form { margin: 0; }
    .btn { display: inline-block; padding: 7px 12px; border: 1px solid #cbd5e1; border-radius: 7px; background: #fff; color: #1e293b; text-decoration: none; font: 600 12.8px/1.2 inherit; cursor: pointer; }
    .btn:hover { background: #f1f5f9; }
    .btn-primary { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
    .btn-primary:hover { background: #1e40af; }
    .btn-danger { background: #fef2f2; border-color: #fca5a5; color: #b91c1c; }
    .btn-danger:hover { background: #fee2e2; }
    .pager { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; gap: 10px; flex-wrap: wrap; font-size: 13px; color: #475569; }
    .pager-links { display: flex; gap: 6px; }
    .pager-links a, .pager-links span { padding: 5px 10px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #1e293b; background: #fff; }
    .pager-links .active { background: #1d4ed8; border-color: #1d4ed8; color: #fff; font-weight: 600; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
    .field { margin-bottom: 14px; }
    label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; }
    input[type="text"], input[type="number"], select, textarea { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; color: #1e293b; background: #fff; }
    textarea { resize: vertical; min-height: 90px; }
    .bad { border-color: #ef4444 !important; background: #fef2f2 !important; }
    .err { margin: 4px 0 0; color: #dc2626; font-size: 12.5px; }
    .dl { display: grid; grid-template-columns: 160px 1fr; gap: 8px 16px; margin: 14px 0 20px; }
    .dl dt { font-weight: 600; color: #475569; }
    .dl dd { margin: 0; color: #0f172a; }
    @media (max-width: 640px) { .grid-2, .dl { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="index.php?action=list">Mini Library — Quản lý sách (Bài 5)</a>
      <nav class="nav">
        <a href="index.php?action=list">Danh sách sách</a>
        <a class="primary" href="index.php?action=create">+ Thêm sách</a>
      </nav>
    </div>
  </header>
  <main class="wrap">
    <?php if (!empty($flash)): ?>
      <div class="flash <?= $flash['type'] === 'ok' ? 'flash-ok' : 'flash-err' ?>" role="status">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>
    <?= $content ?>
  </main>
  <script nonce="<?= e($nonce ?? '') ?>">
    document.querySelectorAll('form[data-confirm]').forEach((f) => {
      f.addEventListener('submit', (ev) => {
        if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
      });
    });
  </script>
</body>
</html>
