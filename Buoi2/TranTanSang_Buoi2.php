<?php
function tinhDiemTongKet($a11, $a12, $a2) {
    return round($a11 * 0.3 + $a12 * 0.3 + $a2 * 0.4, 2);
}

function phanLoaiSinhVien($diem) {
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

$students = [
    ['name' => 'Trần Tấn Sang',    'class' => 'CNTT2025B', 'A11' => 8.5, 'A12' => 9.0, 'A2' => 8.0],
    ['name' => 'Nguyễn Trung Kiên', 'class' => 'CNTT2025B', 'A11' => 7.0, 'A12' => 6.5, 'A2' => 7.5],
    ['name' => 'Nguyễn Hữu Lâm',   'class' => 'CNTT2025B', 'A11' => 5.5, 'A12' => 6.0, 'A2' => 5.0],
    ['name' => 'Nguyễn Minh Hải',   'class' => 'CNTT2025B', 'A11' => 4.0, 'A12' => 4.5, 'A2' => 3.5],
    ['name' => 'Nguyễn Quốc Vượng', 'class' => 'CNTT2025B', 'A11' => 8.0, 'A12' => 8.0, 'A2' => 8.0],
    ['name' => 'Nguyễn Huyền Diệu', 'class' => 'CNTT2025B', 'A11' => 6.0, 'A12' => 5.0, 'A2' => 7.0],
];

$form = ['name' => '', 'class' => '', 'a11' => '', 'a12' => '', 'a2' => ''];
$errors = [];
$ketQua = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $key) {
        $val = $_POST[$key] ?? '';
        $form[$key] = is_scalar($val) ? trim((string)$val) : '';
    }

    if ($form['name'] === '') {
        $errors['name'] = 'Vui lòng nhập tên sinh viên.';
    }
    if ($form['class'] === '') {
        $errors['class'] = 'Vui lòng nhập lớp.';
    }

    $labels = ['a11' => 'Điểm A11', 'a12' => 'Điểm A12', 'a2' => 'Điểm A2'];
    $scores = [];
    foreach ($labels as $key => $label) {
        if ($form[$key] === '') {
            $errors[$key] = "Vui lòng nhập $label.";
        } else {
            $num = filter_var($form[$key], FILTER_VALIDATE_FLOAT);
            if ($num === false || !is_finite($num) || $num < 0 || $num > 10) {
                $errors[$key] = "$label phải là số từ 0 đến 10.";
            } else {
                $scores[$key] = (float)$num;
            }
        }
    }

    if (empty($errors)) {
        $tongKet = tinhDiemTongKet($scores['a11'], $scores['a12'], $scores['a2']);
        $ketQua = [
            'name' => $form['name'],
            'diem' => $tongKet,
            'loai' => phanLoaiSinhVien($tongKet),
        ];
    }
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bài tập B2 - PHP cơ bản</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px auto; max-width: 820px; padding: 0 16px; color: #222; }
        h2 { margin-top: 28px; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 8px 10px; text-align: left; }
        th { background: #f2f2f2; }
        .num { text-align: right; }
        .row { margin-bottom: 12px; }
        label { display: block; margin-bottom: 4px; font-weight: bold; }
        input[type="text"] { width: 100%; max-width: 360px; padding: 6px 8px; border: 1px solid #bbb; box-sizing: border-box; }
        .err { color: #c00; font-size: 13px; margin-top: 3px; }
        button { padding: 8px 16px; cursor: pointer; }
        .result { margin-top: 16px; padding: 12px; border: 1px solid #4a9; background: #f3fbf6; }
    </style>
</head>
<body>
    <h1>Lập trình web B2: Quản lý điểm sinh viên</h1>

    <h2>Yêu cầu 1: Danh sách 5 sinh viên</h2>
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
                    <td class="num"><?= $sv['A11'] ?></td>
                    <td class="num"><?= $sv['A12'] ?></td>
                    <td class="num"><?= $sv['A2'] ?></td>
                    <td class="num"><?= $tongKet ?></td>
                    <td><?= e($loai) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Yêu cầu 2: Nhập thông tin sinh viên</h2>
    <form method="POST" action="">
        <div class="row">
            <label for="name">Tên sinh viên:</label>
            <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" placeholder="Nguyễn Văn A">
            <?php if (isset($errors['name'])): ?><div class="err"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="row">
            <label for="class">Lớp:</label>
            <input type="text" id="class" name="class" value="<?= e($form['class']) ?>" placeholder="CNTT2025B">
            <?php if (isset($errors['class'])): ?><div class="err"><?= e($errors['class']) ?></div><?php endif; ?>
        </div>
        <div class="row">
            <label for="a11">Điểm A11 (30%):</label>
            <input type="text" id="a11" name="a11" value="<?= e($form['a11']) ?>">
            <?php if (isset($errors['a11'])): ?><div class="err"><?= e($errors['a11']) ?></div><?php endif; ?>
        </div>
        <div class="row">
            <label for="a12">Điểm A12 (30%):</label>
            <input type="text" id="a12" name="a12" value="<?= e($form['a12']) ?>">
            <?php if (isset($errors['a12'])): ?><div class="err"><?= e($errors['a12']) ?></div><?php endif; ?>
        </div>
        <div class="row">
            <label for="a2">Điểm A2 (40%):</label>
            <input type="text" id="a2" name="a2" value="<?= e($form['a2']) ?>">
            <?php if (isset($errors['a2'])): ?><div class="err"><?= e($errors['a2']) ?></div><?php endif; ?>
        </div>
        <button type="submit">Tính điểm</button>
    </form>

    <?php if ($ketQua !== null): ?>
        <div class="result">
            <strong>Kết quả:</strong><br>
            Tên sinh viên: <?= e($ketQua['name']) ?><br>
            Điểm tổng kết: <?= $ketQua['diem'] ?><br>
            Phân loại: <?= e($ketQua['loai']) ?>
        </div>
    <?php endif; ?>
</body>
</html>
