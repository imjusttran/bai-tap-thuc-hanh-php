<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

$nonce = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; script-src 'nonce-$nonce'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/BookRepository.php';

const PER_PAGE = 5;

$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'list';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = db();
} catch (Throwable $ex) {
    http_response_code(500);
    render('not_found', [
        'nonce'   => $nonce,
        'title'   => 'Lỗi kết nối CSDL',
        'message' => 'Không thể kết nối CSDL mini_library. Hãy kiểm tra file config/database.php và chắc chắn đã chạy Buoi4/database/schema.sql.',
        'flash'   => null,
    ]);
    exit;
}

$categories = findAllCategories($pdo);
$validCatIds = array_map(static fn(array $c): int => (int)$c['id'], $categories);

switch ($action) {
    case 'list':
        $keyword = strClean($_GET['q'] ?? '');
        $categoryId = (isset($_GET['category_id']) && ctype_digit((string)$_GET['category_id'])) ? (int)$_GET['category_id'] : 0;
        $rawPage = $_GET['page'] ?? '1';
        $page = (is_string($rawPage) && ctype_digit($rawPage) && (int)$rawPage >= 1) ? (int)$rawPage : 1;

        $totalRows = countBooks($pdo, $keyword, $categoryId);
        $totalPages = max(1, (int)ceil($totalRows / PER_PAGE));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $books = findBooks($pdo, $keyword, $categoryId, $page, PER_PAGE);

        render('books_list', [
            'nonce'      => $nonce,
            'title'      => 'Danh sách sách — Mini Library',
            'flash'      => flashGet(),
            'books'      => $books,
            'categories' => $categories,
            'keyword'    => $keyword,
            'categoryId' => $categoryId,
            'page'       => $page,
            'totalPages' => $totalPages,
            'totalRows'  => $totalRows,
            'csrf'       => csrfToken(),
        ]);
        break;

    case 'detail':
        $rawId = $_GET['id'] ?? '';
        $id = (is_string($rawId) && ctype_digit($rawId)) ? (int)$rawId : 0;
        $book = $id > 0 ? findBookById($pdo, $id) : null;
        if ($book === null) {
            http_response_code(404);
            render('not_found', [
                'nonce'   => $nonce,
                'title'   => 'Không tìm thấy sách',
                'message' => 'Đầu sách bạn tìm không tồn tại hoặc đã bị xóa.',
                'flash'   => flashGet(),
            ]);
            break;
        }
        render('books_detail', [
            'nonce' => $nonce,
            'title' => $book['title'],
            'flash' => flashGet(),
            'book'  => $book,
            'csrf'  => csrfToken(),
        ]);
        break;

    case 'create':
        $form = [
            'category_id' => '', 'isbn' => '', 'title' => '', 'author' => '',
            'publisher' => '', 'publish_year' => '', 'total_copies' => '1',
            'available_copies' => '1', 'shelf_location' => '', 'description' => '',
        ];
        $errors = [];

        if ($method === 'POST') {
            if (!verifyCsrf($_POST['csrf'] ?? null)) {
                $errors['form'] = 'Phiên gửi không hợp lệ (CSRF). Vui lòng tải lại trang.';
            } else {
                $res = validateBook($pdo, $_POST, $validCatIds, 0);
                $form = $res['data'];
                $errors = $res['errors'];
                if (!$errors) {
                    $newId = createBook($pdo, $form);
                    $_SESSION['csrf'] = bin2hex(random_bytes(16));
                    flashSet('ok', 'Đã thêm đầu sách "' . $form['title'] . '" thành công.');
                    redirect('index.php?action=detail&id=' . $newId);
                }
            }
        }

        render('books_form', [
            'nonce'      => $nonce,
            'title'      => 'Thêm đầu sách mới',
            'mode'       => 'create',
            'actionUrl'  => 'index.php?action=create',
            'submitText' => 'Lưu đầu sách',
            'categories' => $categories,
            'form'       => $form,
            'errors'     => $errors,
            'flash'      => flashGet(),
            'csrf'       => csrfToken(),
        ]);
        break;

    case 'edit':
        $rawId = $_GET['id'] ?? '';
        $id = (is_string($rawId) && ctype_digit($rawId)) ? (int)$rawId : 0;
        $book = $id > 0 ? findBookById($pdo, $id) : null;
        if ($book === null) {
            http_response_code(404);
            render('not_found', [
                'nonce'   => $nonce,
                'title'   => 'Không tìm thấy sách',
                'message' => 'Không thể sửa vì đầu sách không tồn tại.',
                'flash'   => flashGet(),
            ]);
            break;
        }

        $form = [
            'category_id'      => (string)$book['category_id'],
            'isbn'             => (string)$book['isbn'],
            'title'            => (string)$book['title'],
            'author'           => (string)$book['author'],
            'publisher'        => (string)($book['publisher'] ?? ''),
            'publish_year'     => (string)($book['publish_year'] ?? ''),
            'total_copies'     => (string)$book['total_copies'],
            'available_copies' => (string)$book['available_copies'],
            'shelf_location'   => (string)($book['shelf_location'] ?? ''),
            'description'      => (string)($book['description'] ?? ''),
        ];
        $errors = [];

        if ($method === 'POST') {
            if (!verifyCsrf($_POST['csrf'] ?? null)) {
                $errors['form'] = 'Phiên gửi không hợp lệ (CSRF). Vui lòng tải lại trang.';
            } else {
                $res = validateBook($pdo, $_POST, $validCatIds, $id);
                $form = $res['data'];
                $errors = $res['errors'];
                if (!$errors) {
                    updateBook($pdo, $id, $form);
                    $_SESSION['csrf'] = bin2hex(random_bytes(16));
                    flashSet('ok', 'Đã cập nhật đầu sách "' . $form['title'] . '" thành công.');
                    redirect('index.php?action=detail&id=' . $id);
                }
            }
        }

        render('books_form', [
            'nonce'      => $nonce,
            'title'      => 'Sửa đầu sách',
            'mode'       => 'edit',
            'actionUrl'  => 'index.php?action=edit&id=' . $id,
            'submitText' => 'Cập nhật',
            'categories' => $categories,
            'form'       => $form,
            'errors'     => $errors,
            'flash'      => flashGet(),
            'csrf'       => csrfToken(),
        ]);
        break;

    case 'delete':
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            render('not_found', [
                'nonce'   => $nonce,
                'title'   => 'Phương thức không hợp lệ (405)',
                'message' => 'Chỉ chấp nhận xóa đầu sách bằng phương thức POST.',
                'flash'   => null,
            ]);
            break;
        }
        if (!verifyCsrf($_POST['csrf'] ?? null)) {
            flashSet('err', 'Phiên gửi không hợp lệ (CSRF).');
            redirect('index.php?action=list');
        }
        $rawId = $_POST['id'] ?? '';
        $id = (is_string($rawId) && ctype_digit($rawId)) ? (int)$rawId : 0;
        $result = $id > 0 ? deleteBook($pdo, $id) : ['ok' => false, 'message' => 'ID sách không hợp lệ.'];
        flashSet($result['ok'] ? 'ok' : 'err', $result['message']);
        redirect('index.php?action=list');

    default:
        http_response_code(404);
        render('not_found', [
            'nonce'   => $nonce,
            'title'   => 'Không tìm thấy trang',
            'message' => 'Đường dẫn yêu cầu không hợp lệ.',
            'flash'   => flashGet(),
        ]);
        break;
}
