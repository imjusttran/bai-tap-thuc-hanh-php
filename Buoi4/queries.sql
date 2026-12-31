-- Bài 4: Các câu truy vấn SQL cho Hệ thống quản lý thư viện mini (Nhóm 6 - studenthub)
-- CSDL: mini_library (MySQL 8.x / MariaDB, utf8mb4)

USE mini_library;

SET NAMES utf8mb4;

-- 1. INNER JOIN + WHERE: Danh sách sách đang còn bản in kèm tên thể loại
-- Lọc theo thể loại tiếng Việt và sắp xếp theo năm xuất bản mới nhất
SELECT
    b.id,
    b.isbn,
    b.title AS ten_sach,
    b.author AS tac_gia,
    c.name AS the_loai,
    b.available_copies AS con_lai,
    b.total_copies AS tong_ban,
    b.shelf_location AS vi_tri_ke
FROM books b
INNER JOIN categories c ON c.id = b.category_id
WHERE b.available_copies > 0
  AND c.name = 'Công nghệ thông tin'
ORDER BY b.publish_year DESC, b.title ASC;

-- 2. INNER JOIN nhiều bảng + WHERE: Danh sách phiếu đang mượn và số ngày quá hạn
SELECT
    l.loan_code AS ma_phieu,
    m.member_code AS ma_doc_gia,
    m.full_name AS doc_gia,
    b.title AS ten_sach,
    l.loan_date AS ngay_muon,
    l.due_date AS han_tra,
    GREATEST(DATEDIFF(CURDATE(), l.due_date), 0) AS so_ngay_qua_han
FROM loans l
INNER JOIN members m ON m.id = l.member_id
INNER JOIN books b ON b.id = l.book_id
WHERE l.status = 'borrowed'
ORDER BY l.due_date ASC;

-- 3. LEFT JOIN + GROUP BY + COALESCE: Thống kê theo thể loại sách
-- Giữ lại cả thể loại chưa có sách (ví dụ: 'Kinh tế & Quản trị')
SELECT
    c.name AS the_loai,
    COUNT(DISTINCT b.id) AS so_dau_sach,
    COALESCE(SUM(b.total_copies), 0) AS tong_ban_in,
    COUNT(l.id) AS tong_luot_muon
FROM categories c
LEFT JOIN books b ON b.category_id = c.id
LEFT JOIN loans l ON l.book_id = b.id
GROUP BY c.id, c.name
ORDER BY so_dau_sach DESC, c.name ASC;

-- 4. LEFT JOIN + GROUP BY: Thống kê tình hình mượn sách theo từng độc giả
-- Giữ lại cả độc giả chưa từng mượn sách (Nguyễn Minh Hải, Nguyễn Huyền Diệu)
SELECT
    m.member_code AS ma_doc_gia,
    m.full_name AS ho_ten,
    m.status AS trang_thai_the,
    COUNT(l.id) AS tong_luot_muon,
    SUM(CASE WHEN l.status = 'borrowed' THEN 1 ELSE 0 END) AS dang_muon
FROM members m
LEFT JOIN loans l ON l.member_id = m.id
GROUP BY m.id, m.member_code, m.full_name, m.status
ORDER BY tong_luot_muon DESC, m.member_code ASC;

-- 5. WHERE tìm kiếm tiếng Việt + phân trang LIMIT / OFFSET
-- Trang 1: 4 đầu sách đầu tiên có chứa từ khóa 'dữ liệu' hoặc tất cả sách
SELECT
    b.id,
    b.isbn,
    b.title AS ten_sach,
    b.author AS tac_gia,
    c.name AS the_loai,
    b.publish_year AS nam_xb
FROM books b
INNER JOIN categories c ON c.id = b.category_id
WHERE b.title LIKE '%dữ liệu%'
   OR b.description LIKE '%dữ liệu%'
ORDER BY b.id ASC
LIMIT 4 OFFSET 0;

-- 6. Minh họa CRUD an toàn (SELECT kiểm tra -> UPDATE/INSERT -> SELECT kiểm tra lại)
-- Không xóa vật lý độc giả để bảo toàn lịch sử mượn trả; dùng UPDATE status = 'locked'.
-- SELECT id, member_code, full_name, status FROM members WHERE member_code = '225001989';
-- UPDATE members SET status = 'locked' WHERE member_code = '225001989';
-- SELECT id, member_code, full_name, status FROM members WHERE member_code = '225001989';
