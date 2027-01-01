<?php
declare(strict_types=1);

// Tự kiểm thử CRUD + Tìm kiếm + Phân trang + SQLi/XSS/CSRF bằng SQLite tạm (không đụng MySQL thật).
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "Missing pdo_sqlite driver. Run with -d extension_dir=<php>/ext -d extension=pdo_sqlite\n");
    exit(1);
}

$tmpDb = tempnam(sys_get_temp_dir(), 'buoi5_');
$tmpDsn = 'sqlite:' . $tmpDb;
$pubDir = realpath(__DIR__ . '/../public');

$pdo = new PDO($tmpDsn, '', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('
    CREATE TABLE categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        slug TEXT NOT NULL UNIQUE,
        description TEXT NULL
    );
    CREATE TABLE books (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER NOT NULL,
        isbn TEXT NOT NULL UNIQUE,
        title TEXT NOT NULL,
        author TEXT NOT NULL,
        publisher TEXT NULL,
        publish_year INTEGER NULL,
        total_copies INTEGER NOT NULL DEFAULT 1,
        available_copies INTEGER NOT NULL DEFAULT 1,
        shelf_location TEXT NULL,
        description TEXT NULL
    );
    CREATE TABLE loans (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        book_id INTEGER NOT NULL
    );
');
$pdo->exec("
    INSERT INTO categories (id, name, slug) VALUES
      (1, 'Công nghệ thông tin', 'cong-nghe-thong-tin'),
      (2, 'Khoa học dữ liệu & AI', 'khoa-hoc-du-lieu-ai'),
      (3, 'Toán - Kỹ thuật', 'toan-ky-thuat');
    INSERT INTO books (id, category_id, isbn, title, author, publisher, publish_year, total_copies, available_copies, shelf_location) VALUES
      (1, 1, '978-604-001-101-1', 'Lập trình Web với PHP 8 và MySQL', 'Nguyễn Văn An', 'NXB KHKT', 2024, 5, 4, 'A1-01'),
      (2, 1, '978-604-001-102-8', 'Cấu trúc dữ liệu và Giải thuật', 'Đỗ Xuân Lôi', 'NXB ĐHQG', 2023, 6, 6, 'A1-04'),
      (3, 1, '978-604-001-103-5', 'Hệ quản trị cơ sở dữ liệu quan hệ', 'Lê Tiến Vương', 'NXB Giáo dục', 2023, 4, 3, 'A1-07'),
      (4, 1, '978-604-001-104-2', 'Mạng máy tính căn bản', 'Andrew S. Tanenbaum', 'NXB TTTT', 2022, 3, 3, 'A2-02'),
      (5, 2, '978-604-002-201-8', 'Nhập môn Trí tuệ nhân tạo', 'Từ Minh Phương', 'NXB Bách khoa', 2024, 3, 2, 'B1-01'),
      (6, 2, '978-604-002-202-5', 'Phân tích dữ liệu thực hành với Python', 'Wes McKinney', 'NXB Trẻ', 2024, 4, 4, 'B1-05'),
      (7, 3, '978-604-003-301-5', 'Toán rời rạc ứng dụng trong Tin học', 'Nguyễn Đức Nghĩa', 'NXB Giáo dục', 2022, 5, 5, 'C1-02'),
      (8, 1, '978-604-005-501-9', 'Tiếng Anh chuyên ngành CNTT', 'Eric H. Glendinning', 'NXB Oxford', 2023, 4, 4, 'D2-03');
    INSERT INTO loans (id, book_id) VALUES (1, 1);
");
$pdo = null;

// Ephemeral free port
$sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
$addr = stream_socket_get_name($sock, false);
fclose($sock);
[, $port] = explode(':', $addr);
$base = "http://127.0.0.1:$port/index.php";

$extDir = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'ext';
$cmd = [PHP_BINARY, '-d', "extension_dir=$extDir", '-d', 'extension=pdo_sqlite', '-S', "127.0.0.1:$port", '-t', $pubDir];
$env = array_merge(getenv(), ['DB_DSN' => $tmpDsn, 'DB_USER' => '', 'DB_PASS' => '']);
$pipes = [];
$proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);

$asserts = 0;
function ok(bool $cond, string $msg): void {
    global $asserts;
    $asserts++;
    if (!$cond) {
        throw new RuntimeException("FAIL: $msg");
    }
}

function req(string $url, string $method = 'GET', ?array $post = null, ?string $cookie = null): array {
    $headers = [];
    if ($cookie !== null) {
        $headers[] = "Cookie: $cookie";
    }
    $opts = ['http' => ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5]];
    if ($post !== null) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $opts['http']['content'] = http_build_query($post);
    }
    if ($headers) {
        $opts['http']['header'] = implode("\r\n", $headers) . "\r\n";
    }
    $body = (string)@file_get_contents($url, false, stream_context_create($opts));
    $rh = $http_response_header ?? [];
    $status = 0; $location = ''; $newCookie = null;
    foreach ($rh as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) { $status = (int)$m[1]; }
        if (stripos($h, 'Location:') === 0) { $location = trim(substr($h, 9)); }
        if (stripos($h, 'Set-Cookie:') === 0 && preg_match('/Set-Cookie:\s*([^;]+)/i', $h, $m)) { $newCookie = $m[1]; }
    }
    return ['status' => $status, 'location' => $location, 'cookie' => $newCookie, 'body' => $body, 'headers' => $rh];
}

function csrfFrom(string $html): string {
    return preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $m)
        ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') : '';
}

try {
    $deadline = microtime(true) + 3.0;
    $list = null;
    while (microtime(true) < $deadline) {
        $r = req("$base?action=list");
        if ($r['status'] === 200) { $list = $r; break; }
        usleep(50000);
    }
    ok($list !== null && $list['status'] === 200, 'List GET 200');
    $cookie = $list['cookie'];
    $csrf = csrfFrom($list['body']);
    ok($cookie !== null && $csrf !== '', 'Session & CSRF issued');

    // Pagination
    ok(strpos($list['body'], 'trang 1/2') !== false, 'Page 1/2 shown for 8 books (perPage=5)');
    $p2 = req("$base?action=list&page=2", 'GET', null, $cookie);
    ok(strpos($p2['body'], 'trang 2/2') !== false, 'Page 2/2 rendered');
    $pBad = req("$base?action=list&page=999", 'GET', null, $cookie);
    ok(strpos($pBad['body'], 'trang 2/2') !== false, 'Out-of-range page clamped safely');

    // Vietnamese search + SQLi check
    $search = req("$base?action=list&q=" . rawurlencode('dữ liệu'), 'GET', null, $cookie);
    ok(strpos($search['body'], 'Cấu trúc dữ liệu') !== false && strpos($search['body'], 'Phân tích dữ liệu') !== false, 'Vietnamese LIKE search matches');
    $sqli = req("$base?action=list&q=" . rawurlencode("' OR 1=1 --"), 'GET', null, $cookie);
    ok(strpos($sqli['body'], 'Không có đầu sách nào phù hợp.') !== false, 'SQLi payload safely neutralized');

    // Detail existing & 404
    $dOk = req("$base?action=detail&id=1", 'GET', null, $cookie);
    ok($dOk['status'] === 200 && strpos($dOk['body'], '978-604-001-101-1') !== false, 'Detail 200');
    $d404 = req("$base?action=detail&id=9999", 'GET', null, $cookie);
    ok($d404['status'] === 404, 'Missing detail returns 404');

    // TC2: Missing required fields
    $tc2 = req("$base?action=create", 'POST', [
        'csrf' => $csrf, 'category_id' => '', 'isbn' => '', 'title' => '', 'author' => '',
        'total_copies' => '1', 'available_copies' => '1',
    ], $cookie);
    ok(strpos($tc2['body'], 'Vui lòng chọn thể loại hợp lệ.') !== false, 'TC2 missing category');
    ok(strpos($tc2['body'], 'Vui lòng nhập mã ISBN.') !== false, 'TC2 missing ISBN');
    ok(strpos($tc2['body'], 'Vui lòng nhập tên sách.') !== false, 'TC2 missing title');
    ok(strpos($tc2['body'], 'Vui lòng nhập tên tác giả.') !== false, 'TC2 missing author');

    // TC3: Duplicate ISBN
    $tc3 = req("$base?action=create", 'POST', [
        'csrf' => $csrf, 'category_id' => '1', 'isbn' => '978-604-001-101-1',
        'title' => 'Sách trùng ISBN', 'author' => 'Tác giả A',
        'total_copies' => '2', 'available_copies' => '2',
    ], $cookie);
    ok(strpos($tc3['body'], 'Mã ISBN này đã tồn tại trong hệ thống.') !== false, 'TC3 duplicate ISBN rejected');
    ok(strpos($tc3['body'], 'value="Sách trùng ISBN"') !== false, 'TC3 sticky title retained');

    // TC4: Invalid copy counts & year
    $tc4 = req("$base?action=create", 'POST', [
        'csrf' => $csrf, 'category_id' => '1', 'isbn' => '978-604-001-888-8',
        'title' => 'Sách sai số lượng', 'author' => 'Tác giả B',
        'publish_year' => '1800', 'total_copies' => '2', 'available_copies' => '5',
    ], $cookie);
    ok(strpos($tc4['body'], 'Năm xuất bản phải từ 1900') !== false, 'TC4 invalid year');
    ok(strpos($tc4['body'], 'không được lớn hơn tổng số bản') !== false, 'TC4 available > total');

    // TC5: XSS payload safely escaped
    $tc5 = req("$base?action=create", 'POST', [
        'csrf' => $csrf, 'category_id' => '1', 'isbn' => '978-604-001-777-7',
        'title' => '<script>alert(1)</script>', 'author' => 'Tác giả XSS',
        'publish_year' => '2026', 'total_copies' => '3', 'available_copies' => '3',
    ], $cookie);
    ok($tc5['status'] === 302 && strpos($tc5['location'], 'action=detail&id=') !== false, 'TC5 create PRG redirect');
    $xssId = (int)substr($tc5['location'], strrpos($tc5['location'], '=') + 1);
    $xssView = req("http://127.0.0.1:$port/{$tc5['location']}", 'GET', null, $cookie);
    ok(strpos($xssView['body'], '<script>alert(1)</script>') === false, 'TC5 raw script absent');
    ok(strpos($xssView['body'], '&lt;script&gt;alert(1)&lt;/script&gt;') !== false, 'TC5 script safely escaped');
    $csrf = csrfFrom($xssView['body']);

    // TC1: Valid Edit + PRG + flash message (same ISBN allowed for itself)
    $editOk = req("$base?action=edit&id=$xssId", 'POST', [
        'csrf' => $csrf, 'category_id' => '2', 'isbn' => '978-604-001-777-7',
        'title' => 'Lập trình PHP an toàn', 'author' => 'Trần Tấn Sang',
        'publish_year' => '2026', 'total_copies' => '4', 'available_copies' => '2',
    ], $cookie);
    ok($editOk['status'] === 302, 'Edit PRG 302');
    $editView = req("http://127.0.0.1:$port/{$editOk['location']}", 'GET', null, $cookie);
    ok(strpos($editView['body'], 'Đã cập nhật đầu sách') !== false, 'Edit flash message shown');
    ok(strpos($editView['body'], 'Lập trình PHP an toàn') !== false && strpos($editView['body'], '2 khả dụng / 4 tổng bản in') !== false, 'Edit persisted');
    $csrf = csrfFrom($editView['body']);

    // Delete protections
    $delGet = req("$base?action=delete&id=$xssId", 'GET', null, $cookie);
    ok($delGet['status'] === 405, 'GET delete blocked with 405');
    $delBadCsrf = req("$base?action=delete", 'POST', ['csrf' => 'bad', 'id' => (string)$xssId], $cookie);
    ok($delBadCsrf['status'] === 302, 'Bad CSRF delete redirects');
    ok(req("$base?action=detail&id=$xssId", 'GET', null, $cookie)['status'] === 200, 'Book still exists after bad CSRF');

    // Delete book referenced by loans -> blocked cleanly
    $delLoaned = req("$base?action=delete", 'POST', ['csrf' => $csrf, 'id' => '1'], $cookie);
    ok($delLoaned['status'] === 302, 'Loaned delete redirects');
    $afterLoaned = req("$base?action=list", 'GET', null, $cookie);
    ok(strpos($afterLoaned['body'], 'đang có lịch sử phiếu mượn') !== false, 'Loaned book delete error flash shown');
    $csrf = csrfFrom($afterLoaned['body']);

    // Delete unreferenced book -> succeeds
    $delOk = req("$base?action=delete", 'POST', ['csrf' => $csrf, 'id' => (string)$xssId], $cookie);
    ok($delOk['status'] === 302, 'Valid delete PRG 302');
    $afterDel = req("$base?action=list", 'GET', null, $cookie);
    ok(strpos($afterDel['body'], 'Đã xóa đầu sách thành công.') !== false, 'Delete flash ok');
    ok(req("$base?action=detail&id=$xssId", 'GET', null, $cookie)['status'] === 404, 'Deleted book now 404');

    echo "OK: $asserts assertions passed\n";
} finally {
    foreach ($pipes as $p) {
        if (is_resource($p)) { fclose($p); }
    }
    proc_terminate($proc);
    proc_close($proc);
    @unlink($tmpDb);
}
