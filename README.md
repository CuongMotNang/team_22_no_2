# No2 — Quản lý giảng đường (Phần A — Tuần 2 & Tuần 4)

## 1. Khởi chạy bằng Docker Compose

Yêu cầu môi trường theo đề:
- **PHP**: `8.6.0`
- **Node.js**: `26.14.0`
- **Vue.js**: `3.5.47`
- **MySQL**: `8.4` + **phpMyAdmin**
- **Mailpit** (SMTP server nội bộ mặc định để nhận & kiểm tra email ngay trên trình duyệt; có thể đổi sang Gmail SMTP thật qua file `.env`)

Khởi chạy toàn bộ dịch vụ:

```bash
docker compose up -d --build
```

Các địa chỉ truy cập:
- **Frontend (Vue)**: http://localhost:5173
- **Backend API (PHP)**: http://localhost:8000
- **phpMyAdmin (DB)**: http://localhost:8080 (`Server: db`, `User: root`, `Password: root`, DB: `final_course`)
- **Mailpit (Hộp thư SMTP)**: http://localhost:8025

Dừng dịch vụ:

```bash
docker compose down
```

*(Nếu cần nạp lại toàn bộ dữ liệu mẫu từ `sql/init.sql`, chạy `docker compose down -v && docker compose up -d --build`.)*

---

## 2. Cấu hình gửi email thật (SMTP)

Mặc định Docker Compose dùng `mailpit:1025` (xem hộp thư tại http://localhost:8025).
Để gửi email thật ra Gmail / hộp thư ngoài, sao chép [.env.example](.env.example) thành `.env` và điền thông tin SMTP (ví dụ Gmail App Password):

```env
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USER=your_email@gmail.com
SMTP_PASS=your_16_char_app_password
MAIL_FROM=your_email@gmail.com
MAIL_FROM_NAME=Quản lý giảng đường
FRONTEND_URL=http://localhost:5173
```

Sau đó khởi động lại container API: `docker compose up -d api`.

---

## 3. Tài khoản mẫu (trong `sql/init.sql`)

Mật khẩu chung cho các tài khoản mẫu là `password123`:

| Vai trò | Tài khoản (`Người dùng`) | Trạng thái | Ghi chú kiểm thử |
|---|---|---|---|
| Admin | `admin001` | `actived_flag = 1` | Đăng nhập thành công -> Trang chủ Admin |
| Admin | `admin002` | `actived_flag = 0` | Bị từ chối đăng nhập (`Tài khoản hoặc mật khẩu không đúng.`) |
| User (Giáo vụ) | `user01@example.com` | `status = 1` | Hoạt động bình thường |
| User (Giáo vụ) | `user02@example.com` | `status = 1`, `reset_requested = 1` | Đang có yêu cầu Reset mật khẩu trên màn hình Quản lý user |
| User | `pending@example.com` | `status = 0` | Chưa kích hoạt (token còn hạn 24h: `sample_activation_token_pending_001`) |
| User | `expired@example.com` | `status = 0` | Chưa kích hoạt quá 24h (token hết hạn: `sample_activation_token_expired_001`, có thể đăng ký lại) |
| User | `locked@example.com` | `status = 2` | Bị khóa (Admin có thể Mở khóa) |

---

## 4. File dùng chung của Người A cho nhóm (B và C)

- [final-api/app/common/auth.php](final-api/app/common/auth.php): `require_admin()`, `require_user()`, `auth_admin_id()`, `auth_user_id()`, tách riêng `$_SESSION['admin']` và `$_SESSION['user']`, đọc lại `users.status` ở mỗi request.
- [final-api/app/common/mail.php](final-api/app/common/mail.php): `send_mail()`, `send_activation_email()`, `send_reset_password_email()` hỗ trợ SMTP thường, STARTTLS (port 587) và SSL (port 465).
- [final-api/app/common/upload.php](final-api/app/common/upload.php): `validate_avatar_upload()`, `save_avatar_upload()`, `delete_avatar_file()` kiểm tra cả phần mở rộng, MIME thật (`finfo`) và dung lượng tối đa 2MB, lưu vào `final-api/web/avatar/`.
