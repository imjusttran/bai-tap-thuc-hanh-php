<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

$nonce = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

function e(mixed $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function doDaiUtf8(string $s): int {
    return preg_match_all('/./us', $s) ?: 0;
}

function chuanHoaChuoi(mixed $val): string {
    if (!is_string($val)) {
        return '';
    }
    $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $val) ?? '';
    $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';
    return trim($clean);
}

function chuanHoaLop(mixed $val): string {
    return strtoupper(chuanHoaChuoi($val));
}

function tinhDiemTongKet(float $a11, float $a12, float $a2): float {
    return round($a11 * 0.3 + $a12 * 0.3 + $a2 * 0.4, 2);
}

function phanLoaiSinhVien(float $diem): string {
    if ($diem >= 8) {
        return 'Giỏi';
    }
    if ($diem >= 6.5) {
        return 'Khá';
    }
    if ($diem >= 5) {
        return 'Trung bình';
    }
    return 'Yếu';
}

function kiemTraFormSinhVien(array $post): array {
    $data = [
        'name' => chuanHoaChuoi($post['name'] ?? null),
        'class' => chuanHoaLop($post['class'] ?? null),
        'a11' => chuanHoaChuoi($post['a11'] ?? null),
        'a12' => chuanHoaChuoi($post['a12'] ?? null),
        'a2' => chuanHoaChuoi($post['a2'] ?? null),
    ];
    $errors = [];

    $nameLen = doDaiUtf8($data['name']);
    if ($data['name'] === '') {
        $errors['name'] = 'Vui lòng nhập tên sinh viên.';
    } elseif ($nameLen < 2 || $nameLen > 80) {
        $errors['name'] = 'Tên sinh viên phải từ 2 đến 80 ký tự.';
    } elseif (!preg_match('/^[\p{L}\s\'-]+$/u', $data['name'])) {
        $errors['name'] = 'Tên sinh viên chỉ được chứa chữ cái, khoảng trắng, dấu gạch ngang hoặc nháy đơn.';
    }

    $classLen = strlen($data['class']);
    if ($data['class'] === '') {
        $errors['class'] = 'Vui lòng nhập lớp.';
    } elseif ($classLen < 3 || $classLen > 20) {
        $errors['class'] = 'Tên lớp phải từ 3 đến 20 ký tự.';
    } elseif (!preg_match('/^[A-Z0-9_-]+$/', $data['class'])) {
        $errors['class'] = 'Tên lớp chỉ gồm chữ cái không dấu, số, dấu gạch ngang hoặc gạch dưới.';
    }

    $labels = ['a11' => 'Điểm A11', 'a12' => 'Điểm A12', 'a2' => 'Điểm A2'];
    $scores = [];
    foreach ($labels as $key => $label) {
        $raw = $data[$key];
        if ($raw === '') {
            $errors[$key] = "Vui lòng nhập $label.";
            continue;
        }
        if (!preg_match('/^[+-]?\d+(?:\.\d+)?$/', $raw)) {
            $errors[$key] = "$label không đúng định dạng số (ví dụ: 7.5).";
            continue;
        }
        $num = (float)$raw;
        if (!is_finite($num) || $num < 0 || $num > 10) {
            $errors[$key] = "$label phải nằm trong khoảng từ 0 đến 10.";
            continue;
        }
        $scores[$key] = $num;
    }

    $ketQua = null;
    if (!$errors) {
        $tongKet = tinhDiemTongKet($scores['a11'], $scores['a12'], $scores['a2']);
        $ketQua = [
            'name' => $data['name'],
            'class' => $data['class'],
            'a11' => $scores['a11'],
            'a12' => $scores['a12'],
            'a2' => $scores['a2'],
            'diem' => $tongKet,
            'loai' => phanLoaiSinhVien($tongKet),
        ];
    }

    return ['data' => $data, 'errors' => $errors, 'ketQua' => $ketQua];
}

$students = [
    ['name' => 'Trần Tấn Sang',     'class' => 'CNTT2025B', 'A11' => 8.5, 'A12' => 9.0, 'A2' => 8.0],
    ['name' => 'Nguyễn Trung Kiên', 'class' => 'CNTT2025B', 'A11' => 7.0, 'A12' => 6.5, 'A2' => 7.5],
    ['name' => 'Nguyễn Hữu Lâm',    'class' => 'CNTT2025B', 'A11' => 5.5, 'A12' => 6.0, 'A2' => 5.0],
    ['name' => 'Nguyễn Minh Hải',   'class' => 'CNTT2025B', 'A11' => 4.0, 'A12' => 4.5, 'A2' => 3.5],
    ['name' => 'Nguyễn Quốc Vượng', 'class' => 'CNTT2025B', 'A11' => 8.0, 'A12' => 8.0, 'A2' => 8.0],
    ['name' => 'Nguyễn Huyền Diệu', 'class' => 'CNTT2025B', 'A11' => 6.0, 'A12' => 5.0, 'A2' => 7.0],
];

$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

$form = ['name' => '', 'class' => '', 'a11' => '', 'a12' => '', 'a2' => ''];
$errors = [];
$ketQua = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if (!hash_equals($_SESSION['csrf'], $token)) {
        $errors['form'] = 'Phiên gửi biểu mẫu không hợp lệ (CSRF). Vui lòng thử lại.';
    } else {
        $res = kiemTraFormSinhVien($_POST);
        $form = $res['data'];
        $errors = $res['errors'];
        $ketQua = $res['ketQua'];
        if ($ketQua !== null) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Bài tập 3.9 - Quản lý điểm sinh viên (An toàn)</title>
    <style nonce="<?= e($nonce) ?>">
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; padding: 28px 16px; background: #eef2f6; color: #1e293b; font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .wrap { max-width: 860px; margin: 0 auto; display: grid; gap: 20px; }
        .card { background: #fff; border: 1px solid #dde3ea; border-radius: 14px; padding: 24px; box-shadow: 0 8px 24px #0f172a0d; }
        h1 { margin: 0 0 4px; font-size: 24px; color: #155e9c; letter-spacing: -.015em; }
        h2 { margin: 0 0 14px; font-size: 17px; color: #0f172a; }
        .sub { margin: 0; color: #526071; font-size: 13.5px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 620px; }
        th, td { border: 1px solid #dde3ea; padding: 9px 10px; text-align: left; }
        th { background: #f8fafc; font-weight: 600; color: #334155; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0 16px; }
        .field { margin-bottom: 14px; min-width: 0; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13.5px; color: #1e293b; }
        input[type="text"] { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; color: #1e293b; background: #fff; }
        input[type="text"]::placeholder { color: #94a3b8; }
        input[type="text"]:focus-visible, button:focus-visible { outline: 0; border-color: #1a6cb5; box-shadow: 0 0 0 3px #1a6cb526; }
        .bad { border-color: #ef4444 !important; background: #fef2f2 !important; }
        .bad:focus-visible { box-shadow: 0 0 0 3px #ef444426; }
        .err { margin: 5px 0 0; color: #dc2626; font-size: 12.5px; }
        .alert-err { margin-bottom: 16px; padding: 11px 14px; border: 1px solid #fca5a5; border-radius: 9px; background: #fef2f2; color: #991b1b; font-size: 13.5px; }
        .result { margin-top: 18px; padding: 14px 16px; border: 1px solid #86efac; border-radius: 9px; background: #f0fdf4; color: #166534; }
        .result strong { display: block; margin-bottom: 6px; }
        .result p { margin: 2px 0; color: #1e293b; }
        button { padding: 10px 20px; border: 0; border-radius: 8px; background: #1a6cb5; color: #fff; font: 600 14.5px/1.2 inherit; cursor: pointer; }
        button:hover { background: #145793; }
        @media (max-width: 600px) { .grid-2, .grid-3 { grid-template-columns: 1fr; } .card { padding: 18px; } }
    </style>
</head>
<body>
<div class="wrap">
    <header class="card">
        <h1>Quản lý điểm sinh viên</h1>
        <p class="sub">Bài tập về nhà 3.9 — Kế thừa từ Buổi 2 với kiểm tra dữ liệu phía server, chuẩn hóa đầu vào và chống XSS.</p>
    </header>

    <section class="card">
        <h2>Danh sách sinh viên mẫu (chưa lưu CSDL)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Tên sinh viên</th>
                        <th>Lớp</th>
                        <th class="num">A11 (30%)</th>
                        <th class="num">A12 (30%)</th>
                        <th class="num">A2 (40%)</th>
                        <th class="num">Điểm tổng kết</th>
                        <th>Phân loại</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $i => $sv): ?>
                        <?php
                        $tongKet = tinhDiemTongKet($sv['A11'], $sv['A12'], $sv['A2']);
                        $loai = phanLoaiSinhVien($tongKet);
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($sv['name']) ?></td>
                            <td><?= e($sv['class']) ?></td>
                            <td class="num"><?= e($sv['A11']) ?></td>
                            <td class="num"><?= e($sv['A12']) ?></td>
                            <td class="num"><?= e($sv['A2']) ?></td>
                            <td class="num"><?= e($tongKet) ?></td>
                            <td><?= e($loai) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>Nhập thông tin sinh viên</h2>

        <?php if (isset($errors['form'])): ?>
            <div class="alert-err" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <div class="grid-2">
                <div class="field">
                    <label for="name">Tên sinh viên</label>
                    <input type="text" id="name" name="name" maxlength="80" value="<?= e($form['name']) ?>" placeholder="Nguyễn Văn A" class="<?= isset($errors['name']) ? 'bad' : '' ?>">
                    <?php if (isset($errors['name'])): ?><p class="err" role="alert"><?= e($errors['name']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="class">Lớp</label>
                    <input type="text" id="class" name="class" maxlength="20" value="<?= e($form['class']) ?>" placeholder="CNTT2025B" class="<?= isset($errors['class']) ? 'bad' : '' ?>">
                    <?php if (isset($errors['class'])): ?><p class="err" role="alert"><?= e($errors['class']) ?></p><?php endif; ?>
                </div>
            </div>
            <div class="grid-3">
                <div class="field">
                    <label for="a11">Điểm A11 (30%)</label>
                    <input type="text" id="a11" name="a11" inputmode="decimal" value="<?= e($form['a11']) ?>" placeholder="0 - 10" class="<?= isset($errors['a11']) ? 'bad' : '' ?>">
                    <?php if (isset($errors['a11'])): ?><p class="err" role="alert"><?= e($errors['a11']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="a12">Điểm A12 (30%)</label>
                    <input type="text" id="a12" name="a12" inputmode="decimal" value="<?= e($form['a12']) ?>" placeholder="0 - 10" class="<?= isset($errors['a12']) ? 'bad' : '' ?>">
                    <?php if (isset($errors['a12'])): ?><p class="err" role="alert"><?= e($errors['a12']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="a2">Điểm A2 (40%)</label>
                    <input type="text" id="a2" name="a2" inputmode="decimal" value="<?= e($form['a2']) ?>" placeholder="0 - 10" class="<?= isset($errors['a2']) ? 'bad' : '' ?>">
                    <?php if (isset($errors['a2'])): ?><p class="err" role="alert"><?= e($errors['a2']) ?></p><?php endif; ?>
                </div>
            </div>
            <button type="submit">Tính điểm</button>
        </form>

        <?php if ($ketQua !== null): ?>
            <div class="result" role="status">
                <strong>Kết quả tính điểm</strong>
                <p>Tên sinh viên: <?= e($ketQua['name']) ?> (Lớp: <?= e($ketQua['class']) ?>)</p>
                <p>Điểm thành phần: A11 = <?= e($ketQua['a11']) ?>, A12 = <?= e($ketQua['a12']) ?>, A2 = <?= e($ketQua['a2']) ?></p>
                <p>Điểm tổng kết: <b><?= e($ketQua['diem']) ?></b> — Phân loại: <b><?= e($ketQua['loai']) ?></b></p>
            </div>
        <?php endif; ?>
    </section>
</div>
</body>
</html>
