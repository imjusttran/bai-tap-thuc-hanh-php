# Bài 5: PHP–MySQL bằng PDO và xây dựng CRUD (`books`)

Tiếp nối CSDL `mini_library` của **Nhóm 6 — Hệ thống quản lý thư viện mini**. Thư mục `Buoi5/` đã kèm sẵn `database/schema.sql` và `database/seed.sql` (sao chép từ `Buoi4/database/`) để giảng viên có thể chạy độc lập ngay lập tức cùng dữ liệu mẫu.

## 1. Cấu trúc thư mục

- `database/schema.sql`, `database/seed.sql`: lược đồ CSDL `mini_library` và dữ liệu mẫu để chạy độc lập.
- `config/database.example.php`: mẫu cấu hình kết nối PDO (không commit mật khẩu thật).
- `src/db.php`: hàm kết nối dùng chung `db(): PDO` (`charset=utf8mb4`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`).
- `src/BookRepository.php`: toàn bộ truy vấn SQL dùng **prepared statement** (0 SQL trong file giao diện).
- `src/helpers.php`: escape XSS, CSRF token, flash message, PRG redirect, chuẩn hóa & validation phía server.
- `public/index.php`: Front Controller xử lý các route CRUD.
- `views/`: giao diện HTML thuần (`layout`, `books_list`, `books_detail`, `books_form`, `not_found`).
- `docs/`: ảnh chụp màn hình chức năng (`list.png`, `detail.png`, `create.png`).
- `tests/verify.php`: kiểm thử tự động toàn bộ CRUD, tìm kiếm, phân trang, SQLi, XSS, CSRF.

## 2. Danh sách route

| Chức năng | Phương thức | URL |
| :--- | :---: | :--- |
| Danh sách + tìm kiếm + lọc + phân trang | `GET` | `index.php?action=list&q=&category_id=0&page=1` |
| Chi tiết đầu sách | `GET` | `index.php?action=detail&id={id}` |
| Thêm đầu sách mới | `GET` / `POST` | `index.php?action=create` |
| Sửa đầu sách | `GET` / `POST` | `index.php?action=edit&id={id}` |
| Xóa đầu sách (an toàn, chặn khi có `loans`) | `POST` | `index.php?action=delete` (kèm `csrf`, `id`) |

## 3. Kiến trúc & an toàn bảo mật

- **0 SQL trong `views/`**: toàn bộ truy vấn nằm trong `src/BookRepository.php`.
- **Prepared statements**: mọi tham số tìm kiếm, lọc, phân trang và CRUD đều bind qua PDO (`EMULATE_PREPARES=false`).
- **Xóa bằng `POST` + CSRF**: route `delete` chỉ chấp nhận `POST` kèm token CSRF hợp lệ và chặn xóa khi đầu sách còn phiếu mượn (`loans`).
- **PRG + Flash message**: sau `POST` thành công luôn redirect `302` (`Post-Redirect-Get`) kèm thông báo một lần qua session.
- **Chống XSS**: escape toàn bộ dữ liệu xuất HTML qua helper trong `src/helpers.php`.

## 4. Cách chạy local (MySQL 8.0+ / XAMPP)

1. Import `Buoi5/database/schema.sql` và `Buoi5/database/seed.sql` vào MySQL để tạo CSDL `mini_library` kèm dữ liệu mẫu.
2. Sao chép `Buoi5/config/database.example.php` thành `Buoi5/config/database.php` và điền mật khẩu MySQL local của bạn.
3. Chạy server:
   ```powershell
   php -S 127.0.0.1:8000 -t Buoi5\public
   ```
4. Mở `http://127.0.0.1:8000/index.php`.

## 5. Kiểm thử tự động (SQLite tạm)

```powershell
php -d extension_dir="C:\path\to\php\ext" -d extension=pdo_sqlite Buoi5\tests\verify.php
```

## 6. Màn hình chức năng

### Danh sách đầu sách (`index.php?action=list`)
![Danh sách đầu sách](docs/list.png)

### Chi tiết đầu sách (`index.php?action=detail&id=1`)
![Chi tiết đầu sách](docs/detail.png)

### Thêm đầu sách mới (`index.php?action=create`)
![Thêm đầu sách mới](docs/create.png)

## 7. 5 test case nhập dữ liệu đúng / sai

| # | Trường hợp | Dữ liệu đầu vào | Kết quả mong đợi |
| :-: | :--- | :--- | :--- |
| 1 | **Hợp lệ (Sửa/Thêm)** | `category_id=2`, `isbn=978-604-001-777-7`, `title="Lập trình PHP an toàn"`, `author="Trần Tấn Sang"`, `publish_year=2026`, `total_copies=4`, `available_copies=2` | Lưu thành công vào DB, chuyển hướng `302` (PRG) tới trang chi tiết kèm flash message thành công. |
| 2 | **Thiếu trường bắt buộc** | `category_id=""`, `isbn=""`, `title=""`, `author=""` | Không lưu DB; hiển thị 4 lỗi ngay dưới từng trường tương ứng và giữ nguyên dữ liệu đã nhập. |
| 3 | **Trùng mã `isbn`** | `isbn="978-604-001-101-1"` (đã có sẵn trong `seed.sql`) | Từ chối thêm mới, báo `"Mã ISBN này đã tồn tại trong hệ thống."`, giữ lại các trường hợp lệ. |
| 4 | **Sai ràng buộc số lượng & năm** | `publish_year=1800`, `total_copies=2`, `available_copies=5` | Từ chối lưu; báo năm xuất bản phải từ `1900` trở lên và số bản khả dụng không vượt quá tổng số bản. |
| 5 | **Chứa HTML/JS (XSS) & SQLi** | `title="<script>alert(1)</script>"` khi thêm; `q="' OR 1=1 --"` khi tìm kiếm | `title` được escape thành `&lt;script&gt;alert(1)&lt;/script&gt;` khi hiển thị; câu tìm kiếm SQLi trả về 0 kết quả an toàn nhờ prepared statement. |

## 8. Checklist yêu cầu Slide 15 & 16

| Hạng mục | Trạng thái | File / vị trí trong `Buoi5/` |
| :--- | :---: | :--- |
| CSDL tự đóng gói (schema + seed dữ liệu mẫu) | ✅ | `database/schema.sql`, `database/seed.sql` |
| Kết nối PDO dùng chung + cấu hình mẫu | ✅ | `src/db.php`, `config/database.example.php` |
| CRUD đầy đủ + tìm kiếm + lọc + phân trang | ✅ | `public/index.php`, `src/BookRepository.php`, `views/` |
| 0 SQL trong giao diện, 100% prepared statements | ✅ | `src/BookRepository.php`, `views/*.php` |
| Bảo mật (POST delete, CSRF, escape XSS, validation server) | ✅ | `src/helpers.php`, `public/index.php` |
| PRG + Flash message sau khi ghi dữ liệu | ✅ | `src/helpers.php`, `public/index.php`, `views/layout.php` |
| Ảnh chụp màn hình chức năng (list / detail / create) | ✅ | `docs/list.png`, `docs/detail.png`, `docs/create.png` |
| Tài liệu hướng dẫn, danh sách route & 5 test case | ✅ | `README.md`, `tests/verify.php` |
