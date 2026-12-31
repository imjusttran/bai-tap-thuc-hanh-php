# Bài 4: Thiết kế CSDL và truy vấn SQL — Hệ thống quản lý thư viện mini (Nhóm 6)

Đồng bộ trực tiếp với repository nhóm: [`LNG-07/studenthub`](https://github.com/LNG-07/studenthub) (**Chủ đề 2: Hệ thống quản lý thư viện mini**). Không sao chép schema MiniShop.

- **Sinh viên:** Trần Tấn Sang — MSSV: `225002032` (Lớp `CNTT D2025B`)
- **Nhóm:** Nhóm 6 (`LNG-07/studenthub`)

## 1. Cấu trúc thư mục nộp bài

- `database/schema.sql`: DDL tạo CSDL `mini_library` (MySQL 8.x / MariaDB, `InnoDB`, `utf8mb4_unicode_ci`), gồm **8 bảng**, khóa chính, khóa ngoại, `UNIQUE`, `CHECK`, và chỉ mục (`INDEX`).
- `database/seed.sql`: Dữ liệu mẫu tiếng Việt (tài khoản `admin`, 5 thể loại, 8 đầu sách, 6 độc giả, 4 phiếu mượn/trả).
- `queries.sql`: 5 câu truy vấn `SELECT` (`INNER JOIN`, `LEFT JOIN`, `WHERE`, `GROUP BY`, `COALESCE`, `LIMIT/OFFSET`) và mẫu `UPDATE` an toàn trên dữ liệu tiếng Việt.
- `erd.png` & `erd.svg`: Sơ đồ ERD của CSDL `mini_library`.

## 2. Sơ đồ ERD

![Sơ đồ ERD hệ thống quản lý thư viện mini](erd.png)

## 3. Danh sách bảng và ràng buộc chính

| Bảng | Khóa chính (PK) | Khóa ngoại (FK) | `UNIQUE` | Vai trò |
| :--- | :--- | :--- | :--- | :--- |
| `users` | `id` | — | `username` | Tài khoản thủ thư / quản trị |
| `categories` | `id` | — | `name`, `slug` | Thể loại sách |
| `books` | `id` | `category_id` → `categories(id)` (`RESTRICT`) | `isbn` | Đầu sách & số lượng bản in |
| `members` | `id` | — | `member_code`, `email` | Thông tin độc giả |
| `loans` | `id` | `book_id` → `books(id)` (`RESTRICT`), `member_id` → `members(id)` (`RESTRICT`) | `loan_code` | Phiếu mượn / trả sách |
| `user_search_history` | `id` | `user_id` → `users(id)` (`CASCADE`) | `(user_id, filter_hash)` | Lịch sử tìm kiếm & bộ lọc đã lưu |
| `book_reviews` | `id` | `book_id` → `books(id)` (`CASCADE`), `member_id` → `members(id)` (`SET NULL`) | — | Đánh giá sách (`rating` 1..5) |
| `reservations` | `id` | `book_id` → `books(id)` (`CASCADE`), `member_id` → `members(id)` (`CASCADE`) | `reservation_code` | Đặt trước / giữ chỗ sách |

## 4. Hướng dẫn chạy script (MySQL 8.0+ / XAMPP)

```powershell
# PowerShell (nhập mật khẩu root khi được hỏi)
Get-Content -Raw -Encoding UTF8 Buoi4\database\schema.sql | mysql -u root -p --default-character-set=utf8mb4
Get-Content -Raw -Encoding UTF8 Buoi4\database\seed.sql   | mysql -u root -p --default-character-set=utf8mb4
Get-Content -Raw -Encoding UTF8 Buoi4\queries.sql         | mysql -u root -p --default-character-set=utf8mb4 --table
```

Hoặc import lần lượt `database/schema.sql` → `database/seed.sql` → chạy `queries.sql` trong **phpMyAdmin** (`http://localhost/phpmyadmin`).
