# No2 — Quản lý giảng đường (Phần A — Tuần 2)

## 1. Khởi chạy bằng Docker Compose

Yêu cầu môi trường theo đề:
- **PHP**: `8.6.0`
- **Node.js**: `26.14.0`
- **Vue.js**: `3.5.47`
- **MySQL**: `8.4` + **phpMyAdmin**

Khởi chạy toàn bộ dịch vụ:

```bash
docker compose up -d --build
```

Các địa chỉ truy cập:
- **Frontend (Vue)**: http://localhost:5173
- **Backend API (PHP)**: http://localhost:8000
- **phpMyAdmin (DB)**: http://localhost:8080 (`Server: db`, `User: root`, `Password: root`, DB: `final_course`)

Dừng dịch vụ:

```bash
docker compose down
```

*(Nếu cần reset lại dữ liệu DB ban đầu từ `sql/init.sql`, chạy `docker compose down -v && docker compose up -d --build`.)*

---

## 2. Tài khoản mẫu (trong `sql/init.sql`)

Mật khẩu chung cho các tài khoản mẫu là `password123`:

| Vai trò | Tài khoản (`Người dùng`) | Trạng thái | Ghi chú kiểm thử |
|---|---|---|---|
| Admin | `admin001` | `actived_flag = 1` | Đăng nhập thành công -> Trang chủ Admin |
| Admin | `admin002` | `actived_flag = 0` | Bị từ chối đăng nhập (`Tài khoản hoặc mật khẩu không đúng.`) |
| User (Giáo vụ) | `user01@example.com` | `status = 1` | Đăng nhập thành công -> Trang chủ User |
| User (Giáo vụ) | `user02@example.com` | `status = 1` | Đăng nhập thành công -> Trang chủ User |
| User | `pending@example.com` | `status = 0` | Báo `Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.` |
| User | `locked@example.com` | `status = 2` | Báo `Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.` |

---

## 3. Hàm dùng chung cho nhóm (B và C)

File [final-api/app/common/auth.php](final-api/app/common/auth.php) cung cấp các hàm kiểm tra phiên đăng nhập và phân quyền phía server:
- `require_admin(): array` — Chỉ chấp nhận `$_SESSION['admin']` đang kích hoạt (`actived_flag = 1`). Trả về `401`/`403` nếu chưa đăng nhập hoặc đang đăng nhập bằng `user`.
- `require_user(): array` — Chỉ chấp nhận `$_SESSION['user']` và đọc lại `users.status` từ DB ở mỗi request; nếu `status != 1` sẽ hủy session và trả về `401`.
- `auth_admin_id(): int` / `auth_user_id(): int` — Trả về `id` của admin/user đang đăng nhập.
