# moni - Ứng Dụng Quản Lý Tài Chính Cá Nhân (PHP & MySQL / SQLite)

Dự án web quản lý tài chính cá nhân **moni** được xây dựng theo cấu trúc mô-đun rõ ràng, dễ dàng chỉnh sửa giao diện (tách riêng các file CSS) và phù hợp cho bài tập nhóm hoặc đồ án môn học.

---

## 🚀 Hướng Dẫn Khởi Chạy Nhanh

### Cách 1: Chạy qua XAMPP (Khuyên dùng)
1. Khởi động **Apache** và **MySQL** trong XAMPP Control Panel.
2. Truy cập phpMyAdmin tại `http://localhost/phpmyadmin/` và import file [`database/moni_finance.sql`](database/moni_finance.sql) *(hoặc hệ thống tự động tạo database `moni_finance` ở lần truy cập đầu tiên)*.
3. Mở trình duyệt tại: **`http://localhost/moni_finance_app/`**

### Cách 2: Chạy nhanh bằng PHP Built-in Server
Nhấp đúp vào file `run_server.bat` hoặc mở Terminal tại thư mục gốc và chạy:
```bash
php -S localhost:8000
```
Sau đó mở trình duyệt tại: **`http://localhost:8000`**

---

## 🔑 Tài Khoản Demo Mặc Định
- **Email:** `minhan.nguyen@gmail.com`
- **Mật khẩu:** `moni123456@`

*(Ngoài ra, khi bạn đăng ký tài khoản mới, hệ thống tự động tạo sẵn bộ ví tiền, danh mục thu/chi và nút "Nạp dữ liệu mẫu" nếu muốn dùng ngay để thuyết trình).*

---

## 📂 Cấu Trúc Thư Mục Dự Án

```
moni_finance_app/
├── api/                          # Xử lý dữ liệu Backend (CRUD, xuất CSV, nạp mẫu)
│   ├── budget_actions.php        # Tạo & xóa ngân sách
│   ├── category_actions.php      # Thêm & xóa danh mục
│   ├── demo_seed.php             # Nạp dữ liệu mẫu cho tài khoản mới
│   ├── export_csv.php            # Xuất lịch sử giao dịch ra CSV (chuẩn tiếng Việt Excel)
│   ├── recurring_actions.php     # Tạo, bật/tắt, xóa giao dịch định kỳ
│   ├── transaction_actions.php   # Thêm, sửa, xóa giao dịch & tự cập nhật số dư ví
│   └── wallet_actions.php        # Tạo ví mới & chuyển tiền nội bộ giữa các ví
│
├── assets/                       # Tài nguyên giao diện
│   ├── css/                      # CSS được tách module dễ tìm & dễ chỉnh sửa
│   │   ├── main.css              # File tổng hợp (import toàn bộ các file CSS bên dưới)
│   │   ├── variables.css         # Biến màu sắc, font chữ, bo góc, đổ bóng
│   │   ├── base.css              # Reset mặc định, nút (.btn), form input, thông báo (.toast-msg)
│   │   ├── layout.css            # Khung trang, Sidebar bên trái, Header trên cùng, lưới Grid
│   │   ├── components.css        # Thẻ chỉ số, Panel, Bảng dữ liệu, Tab, Progress bar, Switch
│   │   ├── modals.css            # Cửa sổ Popup (Thêm/Sửa giao dịch, Ngân sách, Đăng xuất...)
│   │   ├── pages.css             # Giao diện thẻ danh mục, màu sắc ví tiền, style in báo cáo
│   │   └── auth.css              # Giao diện chia 2 cột cho Đăng nhập, Đăng ký, Quên/Đặt lại MK
│   └── js/
│       └── app.js                # Xử lý modal, dropdown, định dạng tiền, chuyển tab chi/thu
│
├── config/
│   └── database.php              # Kết nối PDO MySQL (phpMyAdmin) và tự động dự phòng SQLite
│
├── database/                     # Lưu trữ cơ sở dữ liệu & phiên làm việc
│   ├── moni_finance.sql          # Script SQL chuẩn UTF-8 để import vào phpMyAdmin
│   ├── finance.sqlite            # Database SQLite dự phòng
│   └── sessions/                 # Thư mục lưu session đăng nhập
│
├── docs/
│   └── design_ref/               # Bộ 32 ảnh mockup tham khảo (PC & Mobile)
│
├── includes/                     # Các thành phần dùng chung giữa các trang
│   ├── auth.php                  # Kiểm tra đăng nhập, hàm url(), định dạng tiền & ngày VN
│   ├── auth_left.php             # Banner bên trái của các trang Đăng nhập / Đăng ký
│   ├── header.php                # Phần đầu HTML, nạp main.css, Chart.js & thanh Top Header
│   ├── sidebar.php               # Thanh menu điều hướng bên trái
│   ├── modals.php                # Toàn bộ các Popup Modal dùng chung
│   └── footer.php                # Phần cuối HTML & nạp app.js
│
├── pages/                        # Toàn bộ các màn hình của ứng dụng
│   ├── auth/                     # Nhóm màn hình Xác thực tài khoản
│   │   ├── login.php             # 01 · Đăng nhập
│   │   ├── register.php          # 02 · Đăng ký
│   │   ├── forgot_password.php   # 11 · Quên mật khẩu (gửi mã OTP)
│   │   ├── reset_password.php    # 16 · Đặt lại mật khẩu (xác thực OTP & đổi mật khẩu)
│   │   └── logout.php            # Xử lý đăng xuất
│   └── app/                      # Nhóm màn hình Chính
│       ├── dashboard.php         # 03 · Trang chủ (Tổng quan tài chính & biểu đồ 6 tháng)
│       ├── transactions.php      # 04 · Quản lý giao dịch (Tìm kiếm, lọc, sửa, xóa, CSV)
│       ├── categories.php        # 05 · Quản lý danh mục thu/chi
│       ├── wallets.php           # 06 · Quản lý ví tiền & chuyển khoản giữa các ví
│       ├── budgets.php           # 07 · Quản lý ngân sách & cảnh báo hạn mức
│       ├── reports.php           # 08 · Thống kê và báo cáo (Donut Chart & Bar Chart)
│       ├── account.php           # 09 · Quản lý tài khoản & bảo mật 2FA
│       └── recurring.php         # 10 · Giao dịch định kỳ
│
├── index.php                     # Điểm vào gốc (tự điều hướng vào dashboard hoặc login)
├── run_server.bat                # Khởi chạy nhanh PHP Server tại localhost:8000
└── README.md                     # Tài liệu hướng dẫn dự án
```
