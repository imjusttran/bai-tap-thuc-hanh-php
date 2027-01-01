<?php
declare(strict_types=1);

function e(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function strClean(mixed $val): string {
    if (!is_string($val)) {
        return '';
    }
    $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $val) ?? '';
    $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';
    return trim($clean);
}

function strLenUtf8(string $s): int {
    return preg_match_all('/./us', $s) ?: 0;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(mixed $token): bool {
    return is_string($token)
        && isset($_SESSION['csrf'])
        && is_string($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function flashSet(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flashGet(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function render(string $view, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    $viewFile = __DIR__ . '/../views/' . $view . '.php';
    ob_start();
    require $viewFile;
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout.php';
}

function normalizeBookInput(array $input): array {
    return [
        'category_id'      => strClean($input['category_id'] ?? null),
        'isbn'             => strtoupper(strClean($input['isbn'] ?? null)),
        'title'            => strClean($input['title'] ?? null),
        'author'           => strClean($input['author'] ?? null),
        'publisher'        => strClean($input['publisher'] ?? null),
        'publish_year'     => strClean($input['publish_year'] ?? null),
        'total_copies'     => strClean($input['total_copies'] ?? null),
        'available_copies' => strClean($input['available_copies'] ?? null),
        'shelf_location'   => strClean($input['shelf_location'] ?? null),
        'description'      => is_string($input['description'] ?? null) ? trim($input['description']) : '',
    ];
}

/**
 * Kiểm tra dữ liệu thêm/sửa sách phía server.
 * @return array{data: array<string, mixed>, errors: array<string, string>}
 */
function validateBook(PDO $pdo, array $input, array $validCategoryIds, int $excludeId = 0): array {
    $data = normalizeBookInput($input);
    $errors = [];

    if ($data['category_id'] === '' || !ctype_digit($data['category_id']) || !in_array((int)$data['category_id'], $validCategoryIds, true)) {
        $errors['category_id'] = 'Vui lòng chọn thể loại hợp lệ.';
    }

    $isbnLen = strlen($data['isbn']);
    if ($data['isbn'] === '') {
        $errors['isbn'] = 'Vui lòng nhập mã ISBN.';
    } elseif ($isbnLen < 5 || $isbnLen > 20 || !preg_match('/^[0-9X-]+$/', $data['isbn'])) {
        $errors['isbn'] = 'ISBN gồm 5–20 ký tự (số, gạch ngang hoặc chữ X).';
    } elseif (isbnExists($pdo, $data['isbn'], $excludeId)) {
        $errors['isbn'] = 'Mã ISBN này đã tồn tại trong hệ thống.';
    }

    $titleLen = strLenUtf8($data['title']);
    if ($data['title'] === '') {
        $errors['title'] = 'Vui lòng nhập tên sách.';
    } elseif ($titleLen < 2 || $titleLen > 200) {
        $errors['title'] = 'Tên sách phải từ 2 đến 200 ký tự.';
    }

    $authorLen = strLenUtf8($data['author']);
    if ($data['author'] === '') {
        $errors['author'] = 'Vui lòng nhập tên tác giả.';
    } elseif ($authorLen < 2 || $authorLen > 150) {
        $errors['author'] = 'Tên tác giả phải từ 2 đến 150 ký tự.';
    }

    if (strLenUtf8($data['publisher']) > 150) {
        $errors['publisher'] = 'Nhà xuất bản tối đa 150 ký tự.';
    }

    $maxYear = (int)date('Y') + 1;
    if ($data['publish_year'] !== '') {
        if (!ctype_digit($data['publish_year']) || (int)$data['publish_year'] < 1900 || (int)$data['publish_year'] > $maxYear) {
            $errors['publish_year'] = "Năm xuất bản phải từ 1900 đến $maxYear.";
        }
    }

    $total = null;
    if ($data['total_copies'] === '' || !ctype_digit($data['total_copies']) || (int)$data['total_copies'] < 1) {
        $errors['total_copies'] = 'Tổng số bản in phải là số nguyên >= 1.';
    } else {
        $total = (int)$data['total_copies'];
    }

    if ($data['available_copies'] === '' || !ctype_digit($data['available_copies'])) {
        $errors['available_copies'] = 'Số bản khả dụng phải là số nguyên >= 0.';
    } elseif ($total !== null && (int)$data['available_copies'] > $total) {
        $errors['available_copies'] = 'Số bản khả dụng không được lớn hơn tổng số bản.';
    }

    if (strLenUtf8($data['shelf_location']) > 50) {
        $errors['shelf_location'] = 'Vị trí kệ tối đa 50 ký tự.';
    }

    if (strLenUtf8($data['description']) > 2000) {
        $errors['description'] = 'Mô tả tối đa 2000 ký tự.';
    }

    return ['data' => $data, 'errors' => $errors];
}
