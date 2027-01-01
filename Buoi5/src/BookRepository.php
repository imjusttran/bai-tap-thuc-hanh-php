<?php
declare(strict_types=1);

function findAllCategories(PDO $pdo): array {
    return $pdo->query('SELECT id, name, slug FROM categories ORDER BY name ASC')->fetchAll();
}

function buildBookFilter(string $keyword, int $categoryId): array {
    $where = [];
    $params = [];

    if ($keyword !== '') {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
        $like = '%' . $escaped . '%';
        $where[] = "(b.title LIKE :kw1 ESCAPE '!' OR b.author LIKE :kw2 ESCAPE '!' OR b.isbn LIKE :kw3 ESCAPE '!')";
        $params['kw1'] = $like;
        $params['kw2'] = $like;
        $params['kw3'] = $like;
    }

    if ($categoryId > 0) {
        $where[] = 'b.category_id = :category_id';
        $params['category_id'] = $categoryId;
    }

    $sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    return [$sql, $params];
}

function countBooks(PDO $pdo, string $keyword = '', int $categoryId = 0): int {
    [$whereSql, $params] = buildBookFilter($keyword, $categoryId);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM books b $whereSql");
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function findBooks(PDO $pdo, string $keyword = '', int $categoryId = 0, int $page = 1, int $perPage = 5): array {
    $page = max(1, $page);
    $perPage = max(1, min(50, $perPage));
    $offset = ($page - 1) * $perPage;

    [$whereSql, $params] = buildBookFilter($keyword, $categoryId);
    $sql = "SELECT b.id, b.category_id, c.name AS category_name, b.isbn, b.title, b.author,
                   b.publisher, b.publish_year, b.total_copies, b.available_copies, b.shelf_location
            FROM books b
            INNER JOIN categories c ON c.id = b.category_id
            $whereSql
            ORDER BY b.id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue(':' . $key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function findBookById(PDO $pdo, int $id): ?array {
    $sql = 'SELECT b.*, c.name AS category_name
            FROM books b
            INNER JOIN categories c ON c.id = b.category_id
            WHERE b.id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function isbnExists(PDO $pdo, string $isbn, int $excludeId = 0): bool {
    $sql = 'SELECT 1 FROM books WHERE isbn = :isbn AND id != :exclude_id LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['isbn' => $isbn, 'exclude_id' => $excludeId]);
    return $stmt->fetchColumn() !== false;
}

function createBook(PDO $pdo, array $data): int {
    $sql = 'INSERT INTO books (
                category_id, isbn, title, author, publisher, publish_year,
                total_copies, available_copies, shelf_location, description
            ) VALUES (
                :category_id, :isbn, :title, :author, :publisher, :publish_year,
                :total_copies, :available_copies, :shelf_location, :description
            )';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'category_id'      => (int)$data['category_id'],
        'isbn'             => $data['isbn'],
        'title'            => $data['title'],
        'author'           => $data['author'],
        'publisher'        => $data['publisher'] !== '' ? $data['publisher'] : null,
        'publish_year'     => $data['publish_year'] !== '' ? (int)$data['publish_year'] : null,
        'total_copies'     => (int)$data['total_copies'],
        'available_copies' => (int)$data['available_copies'],
        'shelf_location'   => $data['shelf_location'] !== '' ? $data['shelf_location'] : null,
        'description'      => $data['description'] !== '' ? $data['description'] : null,
    ]);
    return (int)$pdo->lastInsertId();
}

function updateBook(PDO $pdo, int $id, array $data): bool {
    $sql = 'UPDATE books
            SET category_id = :category_id,
                isbn = :isbn,
                title = :title,
                author = :author,
                publisher = :publisher,
                publish_year = :publish_year,
                total_copies = :total_copies,
                available_copies = :available_copies,
                shelf_location = :shelf_location,
                description = :description
            WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'id'               => $id,
        'category_id'      => (int)$data['category_id'],
        'isbn'             => $data['isbn'],
        'title'            => $data['title'],
        'author'           => $data['author'],
        'publisher'        => $data['publisher'] !== '' ? $data['publisher'] : null,
        'publish_year'     => $data['publish_year'] !== '' ? (int)$data['publish_year'] : null,
        'total_copies'     => (int)$data['total_copies'],
        'available_copies' => (int)$data['available_copies'],
        'shelf_location'   => $data['shelf_location'] !== '' ? $data['shelf_location'] : null,
        'description'      => $data['description'] !== '' ? $data['description'] : null,
    ]);
    return $stmt->rowCount() > 0;
}

/**
 * Xóa sách an toàn: chặn xóa nếu sách đã phát sinh phiếu mượn trong bảng loans.
 * @return array{ok: bool, message: string}
 */
function deleteBook(PDO $pdo, int $id): array {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE book_id = :id');
    $stmt->execute(['id' => $id]);
    if ((int)$stmt->fetchColumn() > 0) {
        return ['ok' => false, 'message' => 'Không thể xóa sách vì đang có lịch sử phiếu mượn.'];
    }

    $del = $pdo->prepare('DELETE FROM books WHERE id = :id');
    $del->execute(['id' => $id]);
    if ($del->rowCount() === 0) {
        return ['ok' => false, 'message' => 'Không tìm thấy sách cần xóa.'];
    }
    return ['ok' => true, 'message' => 'Đã xóa đầu sách thành công.'];
}
