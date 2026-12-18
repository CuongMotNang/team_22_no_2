# No2 — Quản lý giảng đường

> Đặc tả chức năng đề No2 (đổi từ đề *Thời khóa biểu* sang *Quản lý giảng đường*), sinh bởi `tools/no2_giang_duong.py`. Bố cục giữ như các đề khác: mỗi mục `##` là một màn hình.
> Bản giao diện (màu sắc, bố cục màn hình): [No2_quan_ly_giang_duong.html](No2_quan_ly_giang_duong.html).

## folder

**QUẢN LÝ GIẢNG ĐƯỜNG**

Đặc tả chức năng: giao diện, điều kiện kiểm tra, thao tác và ánh xạ dữ liệu.

Nghiệp vụ: **admin** (bảng admins) quản lý danh mục phòng học thuộc các giảng đường, danh mục môn học của từng kỳ và tài khoản user. **User là giáo vụ** (bảng users) sắp xếp **thời khóa biểu**: chọn môn, thứ, tiết, hệ thống đề xuất phòng còn trống phù hợp rồi mới đăng ký. Tên màn hình có tiền tố **[Admin]** / **[User]** theo quyền được vào.

Luồng nhập liệu nhiều bước: NHẬP THÔNG TIN → XÁC NHẬN THÔNG TIN → HOÀN TẤT.

**Danh mục nội dung:**

- DB — Cấu trúc dữ liệu và các điểm cần xác nhận
- No1.Login + Home
- No2.[Admin] Giảng đường > tìm kiếm
- No3.[Admin] Giảng đường > Đăng ký
- No4.[Admin] Giảng đường > Sửa
- No5.[Admin] Phòng học > tìm kiếm
- No6.[Admin] Phòng học > Đăng ký
- No7.[Admin] Phòng học > Sửa
- No8.[Admin] Môn học > tìm kiếm
- No9.[Admin] Môn học > Đăng ký
- No10.[Admin] Môn học > Sửa
- No11.[Admin] Quản lý user > tìm kiếm
- No12.[User] Đăng ký
- No13.[User] Kích hoạt email
- No14.[User] Hồ sơ
- No15.[User] Thời khóa biểu > tìm kiếm
- No16.[User] Thời khóa biểu > Đăng ký
- No17.[User] Thời khóa biểu > Sửa
- BATCH — Xóa user chưa kích hoạt (cron)

## DB

### CẤU TRÚC DỮ LIỆU — QUẢN LÝ GIẢNG ĐƯỜNG

#### admins

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | login_id | varchar(20) |  |  | o |  |
| 3 | password | varchar(64) |  |  |  |  |
| 4 | actived_flag | int(1) | 1 |  |  | 0: Chưa kích hoạt; 1: Đã kích hoạt |
| 5 | reset_password_token | varchar(100) |  |  |  |  |
| 6 | updated | datetime |  |  |  |  |
| 7 | created | datetime |  |  |  |  |

#### buildings

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | code | char(10) |  |  | o | Mã giảng đường: A, B, C, D |
| 3 | name | varchar(100) |  |  | o | Tên giảng đường |
| 4 | floors | int(2) | 1 |  |  | Số tầng |
| 5 | note | varchar(500) |  |  |  | Ghi chú |
| 6 | updated | datetime |  |  |  |  |
| 7 | created | datetime |  |  |  |  |

#### school_years

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | code | varchar(10) |  |  | o | Mã năm học, vd 2026 (bảng khác chỉ lưu mã này) |
| 3 | name | varchar(20) |  |  |  | Tên hiển thị, vd 2026-2027 |
| 4 | sort_order | int(3) | 0 |  |  | Thứ tự hiển thị trong danh sách chọn |
| 5 | updated | datetime |  |  |  |  |
| 6 | created | datetime |  |  |  |  |

#### semesters

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | code | varchar(10) |  |  | o | Mã kỳ học: HK1, HK2, HKH |
| 3 | name | varchar(20) |  |  |  | Tên hiển thị: Kỳ 1, Kỳ 2, Kỳ hè |
| 4 | sort_order | int(3) | 0 |  |  | Thứ tự hiển thị |
| 5 | updated | datetime |  |  |  |  |
| 6 | created | datetime |  |  |  |  |

#### devices

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | code | varchar(10) |  |  | o | Mã thiết bị: PRJ, AIR, MIC, SPK, IWB, PC |
| 3 | name | varchar(100) |  |  |  | Máy chiếu, Điều hòa, Micro, Loa, Bảng tương tác, Máy tính giảng viên |
| 4 | sort_order | int(3) | 0 |  |  | Thứ tự hiển thị |
| 5 | updated | datetime |  |  |  |  |
| 6 | created | datetime |  |  |  |  |

#### classrooms

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | room_no | varchar(20) |  |  | o | Số phòng, vd A101 |
| 3 | building_id | int(10) |  |  |  | Giảng đường (buildings.id) |
| 4 | seats | int(4) |  |  |  | Số chỗ ngồi |
| 5 | available_flag | int(1) | 1 |  |  | 1: Khả dụng; 0: Không khả dụng (không đề xuất khi xếp lịch) |
| 6 | updated | datetime |  |  |  |  |
| 7 | created | datetime |  |  |  |  |

#### classroom_devices

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | classroom_id | int(10) |  |  |  | classrooms.id |
| 3 | device_code | varchar(10) |  |  |  | devices.code; cặp (classroom_id, device_code) không trùng |
| 4 | created | datetime |  |  |  |  |

#### subjects

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | name | varchar(250) |  |  |  | Tên môn học |
| 3 | teacher_name | varchar(100) |  |  |  | Giáo viên phụ trách |
| 4 | credits | int(2) |  |  |  | Số tín chỉ |
| 5 | student_count | int(4) |  |  |  | Số sinh viên của môn |
| 6 | exam_type | int(1) |  |  |  | 1: Tự luận; 2: Trắc nghiệm; 3: Vấn đáp; 4: Thực hành; 5: Đồ án / Bài tập lớn |
| 7 | description | varchar(500) |  |  |  | Thông tin ngắn gọn |
| 8 | school_year_code | varchar(10) |  |  |  | school_years.code |
| 9 | semester_code | varchar(10) |  |  |  | semesters.code |
| 10 | updated | datetime |  |  |  |  |
| 11 | created | datetime |  |  |  |  |

#### subject_devices

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | subject_id | int(10) |  |  |  | subjects.id |
| 3 | device_code | varchar(10) |  |  |  | devices.code; cặp (subject_id, device_code) không trùng |
| 4 | created | datetime |  |  |  |  |

#### timetables

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | subject_id | int(10) |  |  |  | subjects.id |
| 3 | class_name | varchar(30) |  |  |  | Tên lớp môn học; không trùng trong cùng subject_id |
| 4 | student_count | int(4) |  |  |  | Sĩ số |
| 5 | classroom_id | int(10) |  |  |  | classrooms.id |
| 6 | week_day | int(1) |  |  |  | 2: Thứ 2 … 7: Thứ 7 |
| 7 | start_lesson | int(2) |  |  |  | Tiết bắt đầu (1–10) |
| 8 | end_lesson | int(2) |  |  |  | Tiết kết thúc (1–10), ≥ start_lesson |
| 9 | user_id | int(10) |  |  |  | users.id — giáo vụ xếp lịch |
| 10 | updated | datetime |  |  |  |  |
| 11 | created | datetime |  |  |  |  |

#### users

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | email | varchar(100) |  |  | o | Dùng để đăng nhập. User tự đăng ký: bắt buộc |
| 3 | password | varchar(255) |  |  |  | password_hash(); không lưu mật khẩu gốc |
| 4 | name | varchar(50) |  |  |  | Tên hiển thị |
| 5 | avatar | varchar(250) |  |  |  | Tên tệp ảnh trong web/avatar; rỗng = ảnh mặc định |
| 6 | status | int(1) | 0 |  |  | 0: Chưa kích hoạt; 1: Hoạt động; 2: Bị khóa |
| 7 | activation_token | varchar(64) |  |  |  | bin2hex(random_bytes(32)); rỗng sau khi kích hoạt |
| 8 | token_expired | datetime |  |  |  | Hạn link kích hoạt = thời điểm đăng ký + 24 giờ |
| 9 | last_login | datetime |  |  |  | Lần đăng nhập gần nhất |
| 10 | reset_requested | int(1) | 0 |  |  | 1: user đang yêu cầu cấp lại mật khẩu; 0: không có yêu cầu |
| 11 | reset_requested_at | datetime |  |  |  | Thời điểm yêu cầu cấp lại mật khẩu gần nhất |
| 12 | updated | datetime |  |  |  |  |
| 13 | created | datetime |  |  |  | Thời điểm đăng ký (batch dùng trường này) |

### ĐỐI CHIẾU NGHIỆP VỤ

Các quyết định thiết kế đã chọn cho đề quản lý giảng đường:

- **Giáo viên phụ trách**: Lưu dạng tên (subjects.teacher_name), không có bảng giáo viên riêng vì đề không quản lý giáo viên. Vì vậy chưa kiểm tra trùng lịch giáo viên.
- **Thiết bị đi kèm**: Một phòng có nhiều thiết bị nên tách bảng nối classroom_devices, không lưu chuỗi nhiều giá trị trong 1 cột.
- **Danh mục năm học, kỳ học, thiết bị**: Định nghĩa trong DB (school_years, semesters, devices; mỗi bản ghi có code + name + sort_order). Danh sách chọn luôn đọc từ các bảng này, không viết cứng trong PHP / HTML: thêm năm học hay thiết bị mới chỉ cần thêm bản ghi trong DB. Các bảng liên kết (subjects, classroom_devices, subject_devices) chỉ lưu code, khi hiển thị JOIN lấy name.
- **Kỳ học / năm học**: Gắn với môn học (subjects). Lớp trong thời khóa biểu lấy kỳ / năm học từ môn học, không nhập lại.
- **Hiển thị tên môn học**: Ở mọi màn hình liên kết (thời khóa biểu: bộ lọc, lưới, đăng ký / sửa, xác nhận, hộp thoại xóa) luôn hiển thị dạng “tên môn (kỳ học, năm học)”, vd “Lập trình Web (Kỳ 1, 2026-2027)”, vì cùng một tên môn có ở nhiều kỳ. Riêng màn hình master Môn học chỉ hiện tên (đã có cột Năm học, Kỳ học riêng).
- **Thiết bị yêu cầu của môn**: Môn học khai báo thiết bị cần có (subject_devices). Khi xếp thời khóa biểu, chỉ đề xuất phòng có đủ mọi thiết bị đó (classroom_devices).
- **Ghép lớp → Thời khóa biểu**: Chức năng ghép lớp đổi tên thành Thời khóa biểu, bảng class_assignments đổi thành timetables. Phòng học được chọn từ danh sách đề xuất (khả dụng, đủ chỗ, trống khung giờ), không chọn tự do.
- **Phân quyền**: Admin: phòng học, môn học, quản lý user. User = giáo vụ: xếp / sửa / xem thời khóa biểu.
- **Số sinh viên**: Tổng sĩ số các lớp của một môn không vượt subjects.student_count.
- **Trùng phòng**: Chỉ coi là trùng khi cùng phòng, cùng thứ, cùng kỳ và năm học, và khoảng tiết giao nhau.
- **Xóa dữ liệu**: Không xóa phòng học / môn học đã có lớp trong thời khóa biểu, tránh bản ghi timetables mồ côi.
- **Giảng đường**: Admin quản lý ở màn hình [Admin] Giảng đường (không nhập bằng SQL nữa). Không xóa giảng đường còn phòng học.
- **Danh mục school_years, semesters, devices**: Nhập sẵn bằng SQL (dữ liệu khởi tạo), không có màn hình quản lý riêng.
- **Đăng nhập / đặt lại mật khẩu**: Giữ cơ chế token microtime và MD5 như các đề khác.
- **Admin / user**: admin dùng bảng admins, tạo sẵn bằng SQL, không có màn hình đăng ký. User thường tự đăng ký, lưu ở bảng users. Session tách riêng: $_SESSION['admin'] và $_SESSION['user']; trang của admin không nhận session user và ngược lại.
- **Kích hoạt email**: user tự đăng ký có status = 0, chỉ đăng nhập được sau khi bấm link trong email (token dùng 1 lần, hạn 24 giờ). Batch mỗi giờ xóa user status = 0 đăng ký quá 1 ngày.
- **Mật khẩu user**: password_hash() / password_verify(). Bảng admins giữ cơ chế cũ của đề.
- **Quên mật khẩu**: user chỉ gửi yêu cầu (bật cờ users.reset_requested), hệ thống KHÔNG tự gửi email. Gửi yêu cầu bao nhiêu lần cũng chỉ là 1 cờ. Admin bấm Reset mật khẩu ở màn hình quản lý user thì mới sinh mật khẩu ngẫu nhiên, gửi email cho user và tắt cờ (nút Reset biến mất).
- **Xem ảnh trong danh sách**: ở mọi bảng danh sách có ảnh (avatar, ảnh sản phẩm / thiết bị...), bấm vào ảnh thì mở popup xem ảnh cỡ lớn ngay trên màn hình (không chuyển trang); popup có nút Đóng / × để đóng, bấm ra ngoài cũng đóng.
- **Khóa tài khoản**: status = 2. Mỗi request của user đọc lại status từ DB, bị khóa thì hủy session ngay (không đợi đăng xuất).

## No1.Login + Home

### LOGIN + HOME

### ĐĂNG NHẬP

> **Màn hình mẫu:** Người dùng · Mật khẩu · Quên mật khẩu

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Người dùng | Ô nhập văn bản |  | Bắt buộc<br>Tối thiểu 4 ký tự<br>Kiểm tra tồn tại | "Hãy nhập login id"<br>"Hãy nhập login id tối thiểu 4 ký tự"<br>"login id và password không đúng" | User nhập email, admin nhập login_id. Xem mục Phân quyền khi đăng nhập. |
| 2 | Mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Tối thiểu 6 ký tự | "Hãy nhập password"<br>"Hãy nhập mật khẩu tối thiểu 6 ký tự" |  |

#### 2) Đặc tả thao tác

##### 2.1) Quên mật khẩu

Di chuyển tới khối QUÊN MẬT KHẨU (nhập email) ngay dưới TRANG CHỦ của màn hình này.

##### 2.2) Đăng nhập

Khi nhấn vào đăng nhập, sẽ tiến hành gửi biểu mẫu. Sau khi gửi biểu mẫu, PHP tiến hành validate theo rule validation ở phần "Đặc tả giao diện".

Trường hợp không có lỗi nào, thì di chuyển sang TRANG CHỦ (USER) hoặc TRANG CHỦ (ADMIN) theo quyền

Trường hợp có lỗi, thì hiển thị nội dung lỗi bên trên item có lỗi & hiển thị lại giá trị đã input

#### Phân quyền khi đăng nhập

Hệ thống có 2 loại tài khoản nhưng dùng **chung một màn hình ĐĂNG NHẬP** (màn hình này):

| Loại | Bảng | Nhập ở ô Người dùng | Sau khi đăng nhập |
|---|---|---|---|
| User | users | email | Lưu $_SESSION['user'] (id, email, name, avatar, role = 'user'); chuyển sang TRANG CHỦ (USER) |
| Admin | admins | login_id | Lưu $_SESSION['admin'] (id, login_id, role = 'admin'); chuyển sang TRANG CHỦ (ADMIN) |

Thứ tự kiểm tra khi nhấn Đăng nhập (sau khi validate bắt buộc / độ dài):

| Bước | Xử lý | Kết quả |
|---|---|---|
| 1 | **Luôn tìm trong bảng users trước**: SELECT … FROM users WHERE email = :login | Có bản ghi → sang bước 2. Không có → bước 3 |
| 2 | password_verify(mật khẩu, users.password); đúng thì kiểm tra users.status | status = 1: đăng nhập với **quyền user**. status = 0: “Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.” status = 2: “Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.” Sai mật khẩu: “Tài khoản hoặc mật khẩu không đúng.” (không thử tiếp bảng admins) |
| 3 | Tìm trong bảng admins: WHERE login_id = :login AND actived_flag = 1, rồi kiểm tra mật khẩu theo cơ chế của bảng admins | Đúng: đăng nhập với **quyền admin**. Sai / không có: “Tài khoản hoặc mật khẩu không đúng.” |

- Đăng nhập thành công: session_regenerate_id(true); với user thì UPDATE users.last_login.
- Mọi màn hình kiểm tra quyền **phía server** ở đầu trang: màn hình của admin chỉ nhận $_SESSION['admin'], màn hình của user chỉ nhận $_SESSION['user']. Sai quyền hoặc chưa đăng nhập: chuyển về màn hình ĐĂNG NHẬP. Không dựa vào việc ẩn menu ở giao diện.
- Với user, mỗi request đọc lại users.status; khác 1 thì hủy session và chuyển về ĐĂNG NHẬP.
- Không để lộ tài khoản thuộc bảng nào: thông báo sai luôn là “Tài khoản hoặc mật khẩu không đúng.”

> **Ghi chú:** Trong thực tế, người ta **không gộp** màn hình đăng nhập của user và admin làm một vì lý do bảo mật (trang quản trị thường tách URL riêng, giới hạn IP / VPN, bật xác thực 2 bước, không để lộ đường vào trang quản trị cho người dùng thường, và tránh việc dò tài khoản admin qua form đăng nhập công khai). Ở đề này gộp chung một màn hình đăng nhập **để luyện phần phân quyền** (kiểm tra bảng nào trước, lưu quyền vào session, chặn truy cập sai quyền).

### TRANG CHỦ (ADMIN)

> **Màn hình mẫu:** [Header phải: avatar tròn · admin001 ▾ → Logout] · Phòng học · Môn học · Tìm kiếm · Thêm mới · Tìm kiếm · Thêm mới

#### 1) Đặc tả giao diện

Thông tin người đăng nhập nằm ở **góc phải header** của màn hình (không còn hiển thị trong thân trang):

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Avatar | Hình ảnh tròn 32 × 32 px | Admin không có ảnh đại diện: luôn dùng icon mặc định | Chưa có ảnh: icon mặc định hình người màu xám mờ (kiểu Facebook) |
| 2 | Tên đăng nhập | Nút (mở menu con) | admins.login_id | Bấm vào tên: mở / đóng menu con; bấm ra ngoài thì đóng |
| 3 | Thời gian đăng nhập | Nhãn hiển thị (dòng đầu menu con) | Thời điểm đăng nhập thành công, định dạng Y-m-d H:i |  |
| 4 | Logout | Mục menu con |  | Xóa $_SESSION['admin'], chuyển về màn hình ĐĂNG NHẬP |

Menu con của admin chỉ có Logout (không có My Profile vì tài khoản admin được cấu hình trực tiếp trong DB).

#### 2) Đặc tả thao tác

Các link di chuyển đến các màn hình/chức năng tương ứng (Quản lý user, Phòng học, Môn học).

Các màn hình nghiệp vụ yêu cầu người dùng đăng nhập trước khi truy cập.

Nếu truy cập trực tiếp URL khi chưa đăng nhập, chuyển về màn hình ĐĂNG NHẬP.

### TRANG CHỦ (USER)

> **Màn hình mẫu:** [Header phải: avatar tròn · user001 ▾ → My Profile / Logout] · Thời khóa biểu · Tài khoản

#### 1) Đặc tả giao diện

Bố cục giống TRANG CHỦ (ADMIN). Khác biệt:

| STT | Mục | TRANG CHỦ (ADMIN) | TRANG CHỦ (USER) |
|---|---|---|---|
| 1 | Tên login ở header | admins.login_id (vd admin001) | users.name (vd user001) |
| 2 | Avatar ở header | icon mặc định | web/avatar/{users.avatar}; rỗng thì icon mặc định |
| 3 | Menu con ở header | Chỉ có Logout | My Profile (chuyển sang màn hình User > Hồ sơ) và Logout |
| 4 | Menu Quản lý user | Có | **Không có** |

User là **giáo vụ**: menu TRANG CHỦ (USER) chỉ gồm các màn hình được phép vào: [User] Thời khóa biểu (tìm kiếm dạng lưới, đăng ký có đề xuất phòng, sửa) và [User] Hồ sơ. Các màn hình [Admin] (phòng học, môn học, quản lý user) không hiển thị và tự chặn quyền phía server.

#### 2) Đặc tả thao tác

Các link di chuyển đến màn hình tương ứng. Logout: xóa $_SESSION['user'], chuyển về màn hình ĐĂNG NHẬP.

### QUÊN MẬT KHẨU (USER)

> **Màn hình mẫu:** Email · Gửi yêu cầu · Đăng nhập

#### 0) Trạng thái khởi tạo

Không cần đăng nhập. Hiển thị biểu mẫu trống.

Màn hình này KHÔNG gửi email. Chỉ ghi nhận yêu cầu để admin xử lý ở màn hình quản lý user (admin bấm Reset mật khẩu thì hệ thống mới sinh mật khẩu ngẫu nhiên và gửi email).

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Ô nhập văn bản |  | Bắt buộc<br>Đúng định dạng email | "Hãy nhập email."<br>"Email không đúng định dạng." |  |

#### 2) Đặc tả thao tác

##### 2.1) Gửi yêu cầu

Validate phía PHP. Hợp lệ thì tìm users theo email:

| STT | Trường hợp | Xử lý |
|---|---|---|
| 1 | Có user, status = 1 | UPDATE users SET reset_requested = 1, reset_requested_at = NOW(). Đã có yêu cầu trước đó thì chỉ cập nhật thời điểm — vẫn là 1 yêu cầu |
| 2 | Không có user / chưa kích hoạt / bị khóa | Không xử lý gì |

Cả 2 trường hợp đều hiển thị cùng một thông báo: “Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.” (không để lộ email có tồn tại hay không).

Chống gửi liên tục: cùng phiên gửi quá 5 lần trong 10 phút thì báo “Vui lòng thử lại sau.”


## No2.[Admin] Giảng đường > tìm kiếm

### GIẢNG ĐƯỜNG > TÌM KIẾM

> **Màn hình mẫu:** Từ khóa

#### Số giảng đường tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Mã | Tên giảng đường | Số tầng | Số phòng | Ghi chú | Thao tác |
|---|---|---|---|---|---|---|
| 1 | A | Giảng đường A | 5 | 24 | Khu trung tâm |  |
| 2 | B | Giảng đường B | 4 | 23 | Khu B – cổng phụ |  |
| 3 | C | Giảng đường C | 6 | 23 | Nhà C – 6 tầng, có thang máy |  |
| 4 | D | Giảng đường D | 3 | 23 | Khu D – sát thư viện |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ buildings và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Mã | Nhãn hiển thị | buildings.code |  |
| 4 | Tên giảng đường | Nhãn hiển thị | buildings.name |  |
| 5 | Số tầng | Nhãn hiển thị | buildings.floors |  |
| 6 | Số phòng | Nhãn hiển thị | COUNT classrooms thuộc giảng đường |  |
| 7 | Ghi chú | Nhãn hiển thị | buildings.note (cắt 50 ký tự) |  |
| 8 | Xóa | nút |  | Thực hiện chức năng xóa |
| 9 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng buildings cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Từ khóa | gần đúng ( LIKE %% ) | buildings.code, buildings.name hoặc buildings.note |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa giảng đường {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Không cho xóa giảng đường còn phòng học: “Giảng đường đang có phòng học, không thể xóa.”

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa giảng đường. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No3.[Admin] Giảng đường > Đăng ký

### GIẢNG ĐƯỜNG > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Mã giảng đường · Tên giảng đường · Số tầng · Ghi chú

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã giảng đường | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 10 ký tự<br>Chữ in hoa, số<br>Không trùng | Hãy nhập mã giảng đường.<br>Không nhập quá 10 ký tự.<br>Mã chỉ gồm chữ in hoa và số.<br>Mã giảng đường đã tồn tại. | Dùng làm tiền tố số phòng (vd phòng E201 thuộc giảng đường E). |
| 2 | Tên giảng đường | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự<br>Không trùng | Hãy nhập tên giảng đường.<br>Không nhập quá 100 ký tự.<br>Tên giảng đường đã tồn tại. |  |
| 3 | Số tầng | Ô nhập số |  | Bắt buộc<br>Số nguyên 1–30 | Hãy nhập số tầng.<br>Số tầng phải là số nguyên từ 1 đến 30. |  |
| 4 | Ghi chú | Ô nhập nhiều dòng |  | Không bắt buộc<br>Tối đa 500 ký tự | Không nhập quá 500 ký tự. | Vị trí, lối vào, lưu ý khi xếp lịch... |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Mã giảng đường · Tên giảng đường · Số tầng · Ghi chú

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Mã giảng đường | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Tên giảng đường | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Số tầng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Ghi chú | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | buildings | code / name / floors / note | giá trị các item tương ứng |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công giảng đường. · Trở về trang chủ


## No4.[Admin] Giảng đường > Sửa

### GIẢNG ĐƯỜNG > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Mã giảng đường · Tên giảng đường · Số tầng · Ghi chú

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã giảng đường | Ô nhập văn bản | buildings.code | Bắt buộc<br>Tối đa 10 ký tự<br>Chữ in hoa, số<br>Không trùng | Hãy nhập mã giảng đường.<br>Không nhập quá 10 ký tự.<br>Mã chỉ gồm chữ in hoa và số.<br>Mã giảng đường đã tồn tại. | Dùng làm tiền tố số phòng (vd phòng E201 thuộc giảng đường E). |
| 2 | Tên giảng đường | Ô nhập văn bản | buildings.name | Bắt buộc<br>Tối đa 100 ký tự<br>Không trùng | Hãy nhập tên giảng đường.<br>Không nhập quá 100 ký tự.<br>Tên giảng đường đã tồn tại. |  |
| 3 | Số tầng | Ô nhập số | buildings.floors | Bắt buộc<br>Số nguyên 1–30 | Hãy nhập số tầng.<br>Số tầng phải là số nguyên từ 1 đến 30. |  |
| 4 | Ghi chú | Ô nhập nhiều dòng | buildings.note | Không bắt buộc<br>Tối đa 500 ký tự | Không nhập quá 500 ký tự. | Vị trí, lối vào, lưu ý khi xếp lịch... |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Mã giảng đường · Tên giảng đường · Số tầng · Ghi chú

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Mã giảng đường | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Tên giảng đường | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Số tầng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Ghi chú | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | buildings | code / name / floors / note | giá trị các item tương ứng |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công giảng đường. · Trở về trang chủ


## No5.[Admin] Phòng học > tìm kiếm

### PHÒNG HỌC > TÌM KIẾM

> **Màn hình mẫu:** Giảng đường · Số chỗ ngồi tối thiểu · Khả dụng · Từ khóa

#### Số phòng học tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Số phòng | Giảng đường | Số chỗ ngồi | Thiết bị đi kèm | Khả dụng | Thao tác |
|---|---|---|---|---|---|---|
| 1 | A101 | Giảng đường A | 40 | Máy chiếu, Điều hòa | Khả dụng |  |
| 2 | B101 | Giảng đường B | 60 | Máy chiếu, Micro | Khả dụng |  |
| 3 | C101 | Giảng đường C | 80 | Điều hòa, Micro | Khả dụng |  |
| 4 | D101 | Giảng đường D | 100 | Máy chiếu, Điều hòa, Loa, Bảng tương tác | Khả dụng |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ classrooms và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Giảng đường | Danh sách chọn | Các bản ghi trong bảng buildings |  |  |
| 2 | Số chỗ ngồi tối thiểu | Ô nhập số |  | Không bắt buộc; số nguyên ≥ 1 | "Số chỗ ngồi tối thiểu phải là số nguyên dương." |
| 3 | Khả dụng | Ô chọn (chọn nhiều) | Không chọn = tất cả |  |  |
| 4 | Từ khóa | Ô nhập văn bản |  |  |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Số phòng | Nhãn hiển thị | classrooms.room_no |  |
| 4 | Giảng đường | Nhãn hiển thị | buildings.name của classrooms.building_id tương ứng |  |
| 5 | Số chỗ ngồi | Nhãn hiển thị | classrooms.seats |  |
| 6 | Thiết bị đi kèm | Nhãn hiển thị | devices.name (JOIN theo classroom_devices.device_code = devices.code) của phòng, nối bằng dấu phẩy |  |
| 7 | Khả dụng | Nhãn hiển thị | classrooms.available_flag: 1 → Khả dụng, 0 → Không khả dụng |  |
| 8 | Xóa | nút |  | Thực hiện chức năng xóa |
| 9 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng classrooms cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Giảng đường | chính xác ( = ) | classrooms.building_id |
| 2 | Số chỗ ngồi tối thiểu | lớn hơn hoặc bằng ( >= ) | classrooms.seats |
| 3 | Khả dụng | IN (các ô được chọn) | classrooms.available_flag (Khả dụng = 1, Không khả dụng = 0) |
| 4 | Từ khóa | gần đúng ( LIKE %% ) | classrooms.room_no |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa phòng học {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Không cho xóa phòng học đã có lịch trong thời khóa biểu (có bản ghi trong timetables): hiển thị “Phòng học đang có lịch trong thời khóa biểu, không thể xóa. Hãy bỏ chọn Khả dụng.”

Khi xóa phòng, xóa luôn các bản ghi classroom_devices của phòng đó.

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa phòng học. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No6.[Admin] Phòng học > Đăng ký

### PHÒNG HỌC > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Số phòng · Giảng đường · Số chỗ ngồi · Thiết bị đi kèm · Khả dụng

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Các giá trị của giảng đường: tất cả các bản ghi trong bảng buildings.

Các giá trị của thiết bị: tất cả các bản ghi trong bảng devices, sắp theo sort_order.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Số phòng | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 20 ký tự<br>Chỉ gồm chữ, số, dấu gạch ngang<br>Không trùng | Hãy nhập số phòng.<br>Không nhập quá 20 ký tự.<br>Số phòng chỉ gồm chữ, số và dấu gạch ngang.<br>Số phòng đã tồn tại. | Kiểm tra trùng trong bảng classrooms theo room_no (khi sửa: loại trừ chính bản ghi đang sửa). |
| 2 | Giảng đường | Danh sách chọn | Các bản ghi trong bảng buildings | Bắt buộc<br>Giá trị phải có trong bảng buildings | Hãy chọn giảng đường.<br>Giảng đường không hợp lệ. | Hiển thị buildings.name, giá trị gửi lên là buildings.id. |
| 3 | Số chỗ ngồi | Ô nhập số |  | Bắt buộc<br>Số nguyên từ 1 đến 500 | Hãy nhập số chỗ ngồi.<br>Số chỗ ngồi phải là số nguyên từ 1 đến 500. |  |
| 4 | Thiết bị đi kèm | Ô chọn (chọn nhiều) | Các bản ghi trong bảng devices (sắp theo sort_order) | Không bắt buộc<br>Giá trị phải có trong bảng devices | Thiết bị không hợp lệ. | Hiển thị devices.name, giá trị gửi lên là devices.code. Phòng có thể không có thiết bị nào. |
| 5 | Khả dụng | Ô chọn (1 ô) | Mặc định: chọn | Không bắt buộc |  | Bỏ chọn: phòng đang sửa chữa / ngừng sử dụng (available_flag = 0) — không được đề xuất khi xếp thời khóa biểu. Lịch đã xếp trước đó vẫn giữ. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Số phòng · Giảng đường · Số chỗ ngồi · Thiết bị đi kèm · Khả dụng

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Số phòng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Giảng đường | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Số chỗ ngồi | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Thiết bị đi kèm | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Khả dụng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | classrooms | room_no | giá trị của item "Số phòng" |
| 2 | classrooms | building_id | ID giảng đường được chọn (buildings.id) |
| 3 | classrooms | seats | giá trị của item "Số chỗ ngồi" |
| 4 | classrooms | available_flag | 1 nếu chọn "Đang khả dụng", ngược lại 0 |
| 5 | classroom_devices | classroom_id, device_code | mỗi thiết bị được chọn là 1 bản ghi (chỉ lưu devices.code). Khi sửa: xóa các bản ghi cũ của phòng rồi thêm lại |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công phòng học. · Trở về trang chủ


## No7.[Admin] Phòng học > Sửa

### PHÒNG HỌC > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Số phòng · Giảng đường · Số chỗ ngồi · Thiết bị đi kèm · Khả dụng

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Các giá trị của giảng đường: tất cả các bản ghi trong bảng buildings.

Các giá trị của thiết bị: tất cả các bản ghi trong bảng devices, sắp theo sort_order.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Số phòng | Ô nhập văn bản | classrooms.room_no | Bắt buộc<br>Tối đa 20 ký tự<br>Chỉ gồm chữ, số, dấu gạch ngang<br>Không trùng | Hãy nhập số phòng.<br>Không nhập quá 20 ký tự.<br>Số phòng chỉ gồm chữ, số và dấu gạch ngang.<br>Số phòng đã tồn tại. | Kiểm tra trùng trong bảng classrooms theo room_no (khi sửa: loại trừ chính bản ghi đang sửa). |
| 2 | Giảng đường | Danh sách chọn | classrooms.building_id | Bắt buộc<br>Giá trị phải có trong bảng buildings | Hãy chọn giảng đường.<br>Giảng đường không hợp lệ. | Hiển thị buildings.name, giá trị gửi lên là buildings.id. |
| 3 | Số chỗ ngồi | Ô nhập số | classrooms.seats | Bắt buộc<br>Số nguyên từ 1 đến 500 | Hãy nhập số chỗ ngồi.<br>Số chỗ ngồi phải là số nguyên từ 1 đến 500. |  |
| 4 | Thiết bị đi kèm | Ô chọn (chọn nhiều) | Các bản ghi classroom_devices của bản ghi đang sửa (đánh dấu theo device_code) | Không bắt buộc<br>Giá trị phải có trong bảng devices | Thiết bị không hợp lệ. | Hiển thị devices.name, giá trị gửi lên là devices.code. Phòng có thể không có thiết bị nào. |
| 5 | Khả dụng | Ô chọn (1 ô) | classrooms.available_flag | Không bắt buộc |  | Bỏ chọn: phòng đang sửa chữa / ngừng sử dụng (available_flag = 0) — không được đề xuất khi xếp thời khóa biểu. Lịch đã xếp trước đó vẫn giữ. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Số phòng · Giảng đường · Số chỗ ngồi · Thiết bị đi kèm · Khả dụng

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Số phòng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Giảng đường | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Số chỗ ngồi | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Thiết bị đi kèm | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Khả dụng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | classrooms | room_no | giá trị của item "Số phòng" |
| 2 | classrooms | building_id | ID giảng đường được chọn (buildings.id) |
| 3 | classrooms | seats | giá trị của item "Số chỗ ngồi" |
| 4 | classrooms | available_flag | 1 nếu chọn "Đang khả dụng", ngược lại 0 |
| 5 | classroom_devices | classroom_id, device_code | mỗi thiết bị được chọn là 1 bản ghi (chỉ lưu devices.code). Khi sửa: xóa các bản ghi cũ của phòng rồi thêm lại |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công phòng học. · Trở về trang chủ


## No8.[Admin] Môn học > tìm kiếm

### MÔN HỌC > TÌM KIẾM

> **Màn hình mẫu:** Năm học · Kỳ học · Từ khóa

#### Số môn học tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Năm học | Kỳ học | Tên môn học | Giáo viên phụ trách | Số tín chỉ | Số SV | Hình thức thi | Thiết bị yêu cầu | Thao tác |
|---|---|---|---|---|---|---|---|---|---|
| 1 | 2025-2026 | Kỳ 1 | Đại số tuyến tính | Nguyễn Văn An | 3 | 60 | Tự luận | Máy chiếu, Bảng tương tác |  |
| 2 | 2026-2027 | Kỳ 2 | Cơ sở dữ liệu | Trần Thị Bình | 3 | 80 | Trắc nghiệm | Máy chiếu, Loa |  |
| 3 | 2026-2027 | Kỳ hè | Lập trình Web | Lê Văn Cường | 3 | 100 | Vấn đáp | Máy chiếu, Micro |  |
| 4 | 2026-2027 | Kỳ 1 | Cấu trúc dữ liệu | Phạm Thị Dung | 4 | 120 | Thực hành | Máy chiếu, Điều hòa, Máy tính giảng viên |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ subjects và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Năm học | Danh sách chọn | Các bản ghi trong bảng school_years |  |  |
| 2 | Kỳ học | Danh sách chọn | Các bản ghi trong bảng semesters |  |  |
| 3 | Từ khóa | Ô nhập văn bản |  |  |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Năm học | Nhãn hiển thị | school_years.name (JOIN theo subjects.school_year_code = school_years.code) |  |
| 4 | Kỳ học | Nhãn hiển thị | semesters.name (JOIN theo subjects.semester_code = semesters.code) |  |
| 5 | Tên môn học | Nhãn hiển thị | subjects.name (màn hình master: chỉ hiện tên, không kèm kỳ / năm học) |  |
| 6 | Giáo viên phụ trách | Nhãn hiển thị | subjects.teacher_name |  |
| 7 | Số tín chỉ | Nhãn hiển thị | subjects.credits |  |
| 8 | Số SV | Nhãn hiển thị | subjects.student_count |  |
| 9 | Hình thức thi | Nhãn hiển thị | tên hiển thị của subjects.exam_type |  |
| 10 | Thiết bị yêu cầu | Nhãn hiển thị | devices.name (JOIN theo subject_devices.device_code = devices.code) của môn, nối bằng dấu phẩy |  |
| 11 | Xóa | nút |  | Thực hiện chức năng xóa |
| 12 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng subjects cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Năm học | chính xác ( = ) | subjects.school_year_code |
| 2 | Kỳ học | chính xác ( = ) | subjects.semester_code |
| 3 | Từ khóa | gần đúng ( LIKE %% ) | subjects.name hoặc subjects.teacher_name hoặc subjects.description |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa môn học {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Không cho xóa môn học đã có lớp trong thời khóa biểu (có bản ghi trong timetables): hiển thị “Môn học đã có lớp trong thời khóa biểu, không thể xóa.”

Khi xóa môn học, xóa luôn các bản ghi subject_devices của môn đó.

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa môn học. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No9.[Admin] Môn học > Đăng ký

### MÔN HỌC > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Năm học · Kỳ học · Tên môn học · Giáo viên phụ trách · Số tín chỉ · Số sinh viên · Hình thức thi · Thông tin ngắn gọn · Thiết bị yêu cầu

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Các giá trị của năm học: tất cả các bản ghi trong bảng school_years, sắp theo sort_order (thêm năm học mới chỉ cần thêm bản ghi trong DB, không sửa code).

Các giá trị của kỳ học: tất cả các bản ghi trong bảng semesters, sắp theo sort_order.

Các giá trị của thiết bị yêu cầu: tất cả các bản ghi trong bảng devices, sắp theo sort_order.

Các giá trị của số tín chỉ: {1, 2, 3, 4, 5, 6}.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Năm học | Danh sách chọn | Các bản ghi trong bảng school_years (sắp theo sort_order) | Bắt buộc<br>Giá trị phải có trong bảng school_years | Hãy chọn năm học.<br>Năm học không hợp lệ. | Hiển thị school_years.name, giá trị gửi lên là school_years.code. |
| 2 | Kỳ học | Danh sách chọn | Các bản ghi trong bảng semesters (sắp theo sort_order) | Bắt buộc<br>Giá trị phải có trong bảng semesters | Hãy chọn kỳ học.<br>Kỳ học không hợp lệ. | Hiển thị semesters.name, giá trị gửi lên là semesters.code. |
| 3 | Tên môn học | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập tên môn học.<br>Không nhập quá 100 ký tự. |  |
| 4 | Giáo viên phụ trách | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập giáo viên phụ trách.<br>Không nhập quá 100 ký tự. |  |
| 5 | Số tín chỉ | Danh sách chọn | {1, 2, 3, 4, 5, 6} | Bắt buộc | Hãy chọn số tín chỉ. |  |
| 6 | Số sinh viên | Ô nhập số |  | Bắt buộc<br>Số nguyên từ 1 đến 1000 | Hãy nhập số sinh viên.<br>Số sinh viên phải là số nguyên từ 1 đến 1000. | Tổng số sinh viên đăng ký môn; dùng làm sĩ số mặc định và giới hạn tổng sĩ số các lớp khi xếp thời khóa biểu. |
| 7 | Hình thức thi | Danh sách chọn | {1: Tự luận, 2: Trắc nghiệm, 3: Vấn đáp, 4: Thực hành, 5: Đồ án / Bài tập lớn} | Bắt buộc | Hãy chọn hình thức thi. |  |
| 8 | Thông tin ngắn gọn | Ô nhập nhiều dòng |  | Bắt buộc<br>Tối đa 500 ký tự | Hãy nhập thông tin ngắn gọn.<br>Không nhập quá 500 ký tự. |  |
| 9 | Thiết bị yêu cầu | Ô chọn (chọn nhiều) | Các bản ghi trong bảng devices (sắp theo sort_order) | Không bắt buộc<br>Giá trị phải có trong bảng devices | Thiết bị không hợp lệ. | Giống ô Thiết bị đi kèm của phòng học: hiển thị devices.name, giá trị gửi lên là devices.code. Khi xếp thời khóa biểu, chỉ đề xuất phòng có đủ các thiết bị này. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Năm học · Kỳ học · Tên môn học · Giáo viên phụ trách · Số tín chỉ · Số sinh viên · Hình thức thi · Thông tin ngắn gọn · Thiết bị yêu cầu

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Năm học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Kỳ học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Tên môn học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Giáo viên phụ trách | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Số tín chỉ | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 6 | Số sinh viên | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 7 | Hình thức thi | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 8 | Thông tin ngắn gọn | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 9 | Thiết bị yêu cầu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | subjects | school_year_code | school_years.code của năm học được chọn |
| 2 | subjects | semester_code | semesters.code của kỳ học được chọn |
| 3 | subjects | name | giá trị của item "Tên môn học" |
| 4 | subjects | teacher_name | giá trị của item "Giáo viên phụ trách" |
| 5 | subjects | credits | giá trị của item "Số tín chỉ" |
| 6 | subjects | student_count | giá trị của item "Số sinh viên" |
| 7 | subjects | exam_type | mã hình thức thi được chọn (1 … 5) |
| 8 | subjects | description | giá trị của item "Thông tin ngắn gọn" |
| 9 | subject_devices | subject_id, device_code | mỗi thiết bị được chọn là 1 bản ghi (chỉ lưu devices.code). Khi sửa: xóa các bản ghi cũ của môn rồi thêm lại |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công môn học. · Trở về trang chủ


## No10.[Admin] Môn học > Sửa

### MÔN HỌC > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Năm học · Kỳ học · Tên môn học · Giáo viên phụ trách · Số tín chỉ · Số sinh viên · Hình thức thi · Thông tin ngắn gọn · Thiết bị yêu cầu

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Các giá trị của năm học: tất cả các bản ghi trong bảng school_years, sắp theo sort_order (thêm năm học mới chỉ cần thêm bản ghi trong DB, không sửa code).

Các giá trị của kỳ học: tất cả các bản ghi trong bảng semesters, sắp theo sort_order.

Các giá trị của thiết bị yêu cầu: tất cả các bản ghi trong bảng devices, sắp theo sort_order.

Các giá trị của số tín chỉ: {1, 2, 3, 4, 5, 6}.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Năm học | Danh sách chọn | subjects.school_year_code | Bắt buộc<br>Giá trị phải có trong bảng school_years | Hãy chọn năm học.<br>Năm học không hợp lệ. | Hiển thị school_years.name, giá trị gửi lên là school_years.code. |
| 2 | Kỳ học | Danh sách chọn | subjects.semester_code | Bắt buộc<br>Giá trị phải có trong bảng semesters | Hãy chọn kỳ học.<br>Kỳ học không hợp lệ. | Hiển thị semesters.name, giá trị gửi lên là semesters.code. |
| 3 | Tên môn học | Ô nhập văn bản | subjects.name | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập tên môn học.<br>Không nhập quá 100 ký tự. |  |
| 4 | Giáo viên phụ trách | Ô nhập văn bản | subjects.teacher_name | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập giáo viên phụ trách.<br>Không nhập quá 100 ký tự. |  |
| 5 | Số tín chỉ | Danh sách chọn | subjects.credits | Bắt buộc | Hãy chọn số tín chỉ. |  |
| 6 | Số sinh viên | Ô nhập số | subjects.student_count | Bắt buộc<br>Số nguyên từ 1 đến 1000 | Hãy nhập số sinh viên.<br>Số sinh viên phải là số nguyên từ 1 đến 1000. | Tổng số sinh viên đăng ký môn; dùng làm sĩ số mặc định và giới hạn tổng sĩ số các lớp khi xếp thời khóa biểu. |
| 7 | Hình thức thi | Danh sách chọn | subjects.exam_type | Bắt buộc | Hãy chọn hình thức thi. |  |
| 8 | Thông tin ngắn gọn | Ô nhập nhiều dòng | subjects.description | Bắt buộc<br>Tối đa 500 ký tự | Hãy nhập thông tin ngắn gọn.<br>Không nhập quá 500 ký tự. |  |
| 9 | Thiết bị yêu cầu | Ô chọn (chọn nhiều) | Các bản ghi subject_devices của bản ghi đang sửa (đánh dấu theo device_code) | Không bắt buộc<br>Giá trị phải có trong bảng devices | Thiết bị không hợp lệ. | Giống ô Thiết bị đi kèm của phòng học: hiển thị devices.name, giá trị gửi lên là devices.code. Khi xếp thời khóa biểu, chỉ đề xuất phòng có đủ các thiết bị này. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Năm học · Kỳ học · Tên môn học · Giáo viên phụ trách · Số tín chỉ · Số sinh viên · Hình thức thi · Thông tin ngắn gọn · Thiết bị yêu cầu

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Năm học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Kỳ học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Tên môn học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Giáo viên phụ trách | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Số tín chỉ | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 6 | Số sinh viên | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 7 | Hình thức thi | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 8 | Thông tin ngắn gọn | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 9 | Thiết bị yêu cầu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | subjects | school_year_code | school_years.code của năm học được chọn |
| 2 | subjects | semester_code | semesters.code của kỳ học được chọn |
| 3 | subjects | name | giá trị của item "Tên môn học" |
| 4 | subjects | teacher_name | giá trị của item "Giáo viên phụ trách" |
| 5 | subjects | credits | giá trị của item "Số tín chỉ" |
| 6 | subjects | student_count | giá trị của item "Số sinh viên" |
| 7 | subjects | exam_type | mã hình thức thi được chọn (1 … 5) |
| 8 | subjects | description | giá trị của item "Thông tin ngắn gọn" |
| 9 | subject_devices | subject_id, device_code | mỗi thiết bị được chọn là 1 bản ghi (chỉ lưu devices.code). Khi sửa: xóa các bản ghi cũ của môn rồi thêm lại |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công môn học. · Trở về trang chủ


## No11.[Admin] Quản lý user > tìm kiếm

### QUẢN LÝ USER > TÌM KIẾM (ADMIN)

> **Màn hình mẫu:** Trạng thái · Từ khóa · Yêu cầu reset · Tìm kiếm

#### Số user tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Avatar | Email | Tên hiển thị | Trạng thái | Ngày đăng ký | Thao tác |
|---|---|---|---|---|---|---|
| 1 | (ảnh) | user01@example.com | Nguyễn Văn An | Chưa kích hoạt | 2026-11-25 08:00 | Xóa |
| 2 | (ảnh) | user02@example.com | Trần Văn Hoa | Chưa kích hoạt | 2026-11-25 09:07 | Xóa |
| 3 | (ảnh) | user03@example.com | Lê Văn Dung | Chưa kích hoạt | 2026-11-25 10:14 | Xóa |
| 4 | (ảnh) | user04@example.com | Phạm Thị Minh | Chưa kích hoạt | 2026-11-25 11:21 | Xóa |
| 5 | (ảnh) | user05@example.com | Hoàng Thị Hải | Bị khóa | 2026-11-05 12:28 | Mở khóa / Xóa |
| 6 | (ảnh) | user06@example.com | Vũ Thị Cường | Hoạt động | 2026-11-06 13:35 | Khóa / Xóa |
| 7 | (ảnh) | user07@example.com | Đặng Minh Lan | Hoạt động | 2026-11-07 14:42 | Reset mật khẩu / Khóa / Xóa |

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập admin. Lấy tất cả users, sắp xếp created giảm dần; phân trang 10 / 20 dòng.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Trạng thái | Danh sách chọn | {0: Chưa kích hoạt, 1: Hoạt động, 2: Bị khóa} |  |  | Bỏ trống = tất cả |
| 2 | Từ khóa | Ô nhập văn bản |  |  |  |  |
| 3 | Yêu cầu reset | Ô chọn | Không chọn |  |  | Chọn: chỉ lấy users có reset_requested = 1 |

##### 1.2) Kết quả tìm kiếm

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện |
| 2 | Avatar | Hình ảnh | web/avatar/{users.avatar} |
| 3 | Email | Nhãn hiển thị | users.email |
| 4 | Tên hiển thị | Nhãn hiển thị | users.name |
| 5 | Trạng thái | Nhãn hiển thị | tên của users.status |
| 6 | Ngày đăng ký | Nhãn hiển thị | users.created, Y-m-d H:i |
| 7 | Reset mật khẩu | nút | Chỉ hiển thị khi users.reset_requested = 1 (user yêu cầu nhiều lần vẫn chỉ 1 nút) |
| 8 | Khóa / Mở khóa | nút | Hoạt động: Khóa; Bị khóa: Mở khóa; Chưa kích hoạt: không hiển thị |
| 9 | Xóa | nút |  |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Trạng thái | chính xác ( = ) | users.status |
| 2 | Từ khóa | gần đúng ( LIKE %% ) | users.email hoặc users.name |
| 3 | Yêu cầu reset | chính xác ( = 1 ) khi được chọn | users.reset_requested |

##### 2.1) Khóa / Mở khóa

Khóa: hộp thoại “Bạn có chắc chắn muốn khóa tài khoản {email}?”; OK: UPDATE users.status = 2. User đang đăng nhập bị đăng xuất ở request kế tiếp và không đăng nhập lại được.

Mở khóa: hộp thoại “Mở khóa tài khoản {email}?”; OK: UPDATE users.status = 1.

Chỉ áp dụng cho user status 1 / 2; điều kiện UPDATE có kèm status hiện tại để tránh xử lý trùng.

##### 2.2) Xóa

Hộp thoại “Bạn có chắc chắn muốn xóa tài khoản {email}?”. Cancel: đóng hộp thoại. OK: kiểm tra ràng buộc bên dưới, xóa bản ghi users, xóa tệp avatar trong web/avatar, tải lại danh sách.

Không cho xóa user (giáo vụ) đã xếp lớp trong thời khóa biểu (timetables.user_id): chỉ khóa, không xóa.

##### 2.4) Reset mật khẩu

Chỉ hiển thị với user có reset_requested = 1. Hộp thoại “Cấp lại mật khẩu cho {email}? Mật khẩu mới sẽ được gửi qua email.”. OK: xử lý theo bảng dưới; xong tải lại danh sách — nút Reset mật khẩu không còn hiển thị.

| Bước | Xử lý |
|---|---|
| 1 | Sinh mật khẩu ngẫu nhiên 10 ký tự gồm chữ hoa, chữ thường, số (dùng random_int(), không dùng rand()) |
| 2 | beginTransaction; UPDATE users SET password = password_hash(mật khẩu mới), reset_requested = 0 WHERE id = :id AND reset_requested = 1 (không cập nhật được dòng nào = đã có admin khác xử lý: báo và dừng) |
| 3 | Gửi email mật khẩu mới (app/common/mail.php) |
| 4 | Gửi thành công: commit, báo “Đã gửi mật khẩu mới tới {email}.”. Gửi lỗi: rollBack (giữ nguyên mật khẩu cũ và cờ yêu cầu), ghi error_log(), báo “Không gửi được email, vui lòng thử lại.” |

Email mật khẩu mới

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email |
| 2 | Tiêu đề | [Quản lý giảng đường] Mật khẩu mới của bạn |
| 3 | Nội dung | Xin chào {name},<br>Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.<br>Mật khẩu mới: {mật khẩu mới}<br>Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.<br>Nếu bạn không yêu cầu, hãy liên hệ quản trị viên. |

Mật khẩu gốc chỉ nằm trong biến tạm để gửi email; không lưu DB, không ghi log, không hiển thị cho admin.


## No12.[User] Đăng ký

### USER > ĐĂNG KÝ TÀI KHOẢN

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Email · Mật khẩu · Nhập lại mật khẩu · Tên hiển thị · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

Không cần đăng nhập. User đang đăng nhập thì chuyển sang màn hình Hồ sơ.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự<br>Đúng định dạng email<br>Không trùng | Hãy nhập email.<br>Không nhập quá 100 ký tự.<br>Email không đúng định dạng.<br>Email đã được đăng ký. | Kiểm tra định dạng bằng filter_var(FILTER_VALIDATE_EMAIL). |
| 2 | Mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Từ 8 đến 32 ký tự<br>Có ít nhất 1 chữ và 1 số | Hãy nhập mật khẩu.<br>Mật khẩu từ 8 đến 32 ký tự.<br>Mật khẩu phải có cả chữ và số. |  |
| 3 | Nhập lại mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Giống Mật khẩu | Hãy nhập lại mật khẩu.<br>Mật khẩu nhập lại không khớp. | Không lưu vào DB. |
| 4 | Tên hiển thị | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 50 ký tự | Hãy nhập tên hiển thị.<br>Không nhập quá 50 ký tự. |  |
| 5 | Avatar | Chọn tệp |  | Không bắt buộc<br>Định dạng jpg, jpeg, png, gif<br>Dung lượng tối đa 2MB | Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. | Kiểm tra cả phần mở rộng và kiểu MIME thật. Lưu web/avatar với tên mới (uniqid()), DB chỉ lưu tên tệp. |

Trường hợp email đã tồn tại nhưng là tài khoản chưa kích hoạt và đã đăng ký quá 1 ngày (batch chưa kịp xóa): xóa bản ghi cũ (và tệp avatar cũ) rồi cho đăng ký lại, không báo trùng.

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Email · Mật khẩu · Nhập lại mật khẩu · Tên hiển thị · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Email | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Mật khẩu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Nhập lại mật khẩu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Tên hiển thị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Avatar | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | users | email | giá trị của item "Email" |
| 2 | users | password | password_hash() của item "Mật khẩu" |
| 3 | users | name | giá trị của item "Tên hiển thị" |
| 4 | users | avatar | tên tệp mới trong web/avatar, hoặc rỗng nếu không chọn |
| 5 | users | status | 0 (chưa kích hoạt) |
| 6 | users | activation_token | bin2hex(random_bytes(32)) |
| 7 | users | token_expired | thời điểm hiện tại + 24 giờ |

Gửi email kích hoạt (sau khi INSERT thành công)

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email vừa đăng ký |
| 2 | Tiêu đề | [Quản lý giảng đường] Kích hoạt tài khoản |
| 3 | Nội dung | Xin chào {name},<br>Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):<br>http://localhost/final-api/user/activate.php?token={activation_token}<br>Nếu bạn không đăng ký, hãy bỏ qua email này. |

Gửi email dùng hàm chung trong app/common/mail.php. Gửi thất bại: xóa bản ghi vừa INSERT, ghi error_log() và báo “Không gửi được email kích hoạt, vui lòng thử lại sau.” (không in lỗi chi tiết ra màn hình).

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Đăng ký thành công. Email kích hoạt đã được gửi tới {email}. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ. · Đến trang đăng nhập


## No13.[User] Kích hoạt email

### USER > KÍCH HOẠT EMAIL

> **Màn hình mẫu:** Kích hoạt tài khoản thành công · Đăng nhập · Liên kết không hợp lệ · Liên kết đã hết hạn · Đăng ký lại

#### 0) Trạng thái khởi tạo

User mở link activate.php?token=... trong email. Lấy token từ $_GET['token'] và tìm users có activation_token = :token AND status = 0 (prepared statement). Không cần đăng nhập.

#### 1) Đặc tả giao diện

| STT | Trường hợp | Điều kiện | Hiển thị |
|---|---|---|---|
| 1 | Thành công | Tìm thấy bản ghi và token_expired ≥ thời điểm hiện tại | “Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.” + link Đăng nhập |
| 2 | Không hợp lệ | Không có token, hoặc không tìm thấy (sai token / đã kích hoạt / đã bị batch xóa) | “Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.” |
| 3 | Hết hạn | Tìm thấy nhưng token_expired < thời điểm hiện tại | “Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.” + link Đăng ký |

#### 2) Đặc tả thao tác

##### 2.1) Kích hoạt (trường hợp 1)

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | users | status | 1 |
| 2 | users | activation_token | "" (token chỉ dùng 1 lần) |
| 3 | users | token_expired | NULL |

##### 2.2) Hết hạn (trường hợp 3)

Không gửi lại link: tài khoản chưa kích hoạt quá 1 ngày sẽ bị batch xóa; user đăng ký lại bằng cùng email (xem No12 — trường hợp email cũ chưa kích hoạt quá 1 ngày).


## No14.[User] Hồ sơ

### USER > HỒ SƠ

### 1) THÔNG TIN TÀI KHOẢN

> **Màn hình mẫu:** Email · Tên hiển thị · Avatar · Cập nhật

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập user. Hiển thị thông tin của chính user đang đăng nhập (lấy id từ session, không nhận id trên URL).

Mở từ mục My Profile trong menu con ở góc phải header (bấm vào tên user).

Thông tin người đăng nhập nằm ở **góc phải header** của màn hình (không còn hiển thị trong thân trang):

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Avatar | Hình ảnh tròn 32 × 32 px | web/avatar/{users.avatar} | Chưa có ảnh: icon mặc định hình người màu xám mờ (kiểu Facebook) |
| 2 | Tên đăng nhập | Nút (mở menu con) | users.name | Bấm vào tên: mở / đóng menu con; bấm ra ngoài thì đóng |
| 3 | Thời gian đăng nhập | Nhãn hiển thị (dòng đầu menu con) | Thời điểm đăng nhập thành công, định dạng Y-m-d H:i |  |
| 4 | My Profile | Mục menu con |  | Chuyển sang màn hình Hồ sơ (màn hình này) |
| 5 | Logout | Mục menu con |  | Xóa $_SESSION['user'], chuyển về màn hình ĐĂNG NHẬP (No1) |

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Nhãn hiển thị | users.email |  |  | Không cho đổi email |
| 2 | Tên hiển thị | Ô nhập văn bản | users.name | Bắt buộc<br>Tối đa 50 ký tự | Hãy nhập tên hiển thị.<br>Không nhập quá 50 ký tự. |  |
| 3 | Avatar | Chọn tệp | users.avatar (hiển thị ảnh hiện tại) | Không bắt buộc (bỏ trống = giữ ảnh cũ)<br>Định dạng jpg, jpeg, png, gif<br>Tối đa 2MB | Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. |  |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Validate phía PHP. Hợp lệ: UPDATE users.name (và users.avatar nếu chọn ảnh mới, xóa tệp ảnh cũ), cập nhật lại $_SESSION['user'], hiển thị “Đã cập nhật hồ sơ.”

### 2) ĐỔI MẬT KHẨU

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mật khẩu hiện tại | Ô nhập mật khẩu |  | Bắt buộc<br>Đúng mật khẩu hiện tại | "Hãy nhập mật khẩu hiện tại."<br>"Mật khẩu hiện tại không đúng." | password_verify() với users.password |
| 2 | Mật khẩu mới | Ô nhập mật khẩu |  | Bắt buộc<br>Từ 8 đến 32 ký tự<br>Có chữ và số<br>Khác mật khẩu hiện tại | "Hãy nhập mật khẩu mới."<br>"Mật khẩu từ 8 đến 32 ký tự."<br>"Mật khẩu phải có cả chữ và số."<br>"Mật khẩu mới phải khác mật khẩu hiện tại." |  |
| 3 | Nhập lại mật khẩu mới | Ô nhập mật khẩu |  | Bắt buộc<br>Giống Mật khẩu mới | "Hãy nhập lại mật khẩu mới."<br>"Mật khẩu nhập lại không khớp." |  |

#### 2) Đặc tả thao tác

##### 2.1) Đổi mật khẩu

Hợp lệ: UPDATE users.password = password_hash(mật khẩu mới), session_regenerate_id(true), hiển thị “Đã đổi mật khẩu.”


## No15.[User] Thời khóa biểu > tìm kiếm

### THỜI KHÓA BIỂU > TÌM KIẾM

> **Màn hình mẫu:** Năm học · Kỳ học · Giảng đường · Phòng học · Môn học · Tìm kiếm · Thêm mới · Số lớp tìm thấy … · Hiển thị [Thời khóa biểu / Theo lớp học] · [Lưới thời khóa biểu: hàng = Tiết 1–10, cột = Thứ 2–Thứ 7] hoặc [Bảng danh sách lớp học] · Popup chi tiết lớp học · Popup chi tiết môn học

#### 0) Trạng thái khởi tạo

**Quyền: chỉ user (giáo vụ).** Kiểm tra $_SESSION['user'] và users.status = 1 ở đầu trang / API (phía server); admin hoặc chưa đăng nhập thì chuyển về màn hình ĐĂNG NHẬP (API trả lỗi 403).

Mặc định lọc theo năm học và kỳ học hiện tại, kiểu hiển thị **Thời khóa biểu**. Lấy các bản ghi timetables JOIN subjects, classrooms, buildings thỏa bộ lọc rồi hiển thị theo kiểu hiển thị đang chọn.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Năm học | Danh sách chọn | school_years (mặc định năm học hiện tại) | Bắt buộc (luôn có giá trị) |
| 2 | Kỳ học | Danh sách chọn | semesters (mặc định kỳ học hiện tại) | Bắt buộc (luôn có giá trị) |
| 3 | Giảng đường | Danh sách chọn | buildings | Không chọn = tất cả |
| 4 | Phòng học | Danh sách chọn | classrooms (lọc theo giảng đường đã chọn) | Chọn 1 phòng: xem lịch của riêng phòng đó |
| 5 | Môn học | Danh sách chọn | subjects của năm học / kỳ học đã chọn | Hiển thị “tên môn (kỳ học, năm học)”. Không chọn = tất cả |

##### 1.2) Dòng kết quả và chọn kiểu hiển thị

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số lớp tìm thấy | Nhãn hiển thị | Tổng số bản ghi timetables thỏa bộ lọc | Đặt bên trái dòng |
| 2 | Hiển thị | Danh sách chọn | {Thời khóa biểu (mặc định), Theo lớp học} | Đặt cuối dòng (bên phải), cùng dòng với Số lớp tìm thấy. Hai kiểu dùng chung một kết quả tìm kiếm |

##### 1.3) Kiểu hiển thị: Thời khóa biểu (lưới)

| STT | Thành phần | Nội dung |
|---|---|---|
| 1 | Cột | Thứ 2 → Thứ 7 (timetables.week_day 2…7) |
| 2 | Hàng | Tiết 1 → Tiết 10, kèm giờ bắt đầu của tiết |
| 3 | Ô lớp học | Đặt tại hàng start_lesson, gộp dọc (rowspan) đến end_lesson. Nội dung: **tên lớp** (link), **tên môn (kỳ học, năm học)** (link), phòng, sĩ số / số chỗ, tiết từ–đến; link Sửa, Xóa |
| 4 | Nhiều lớp cùng khung giờ | Hiển thị nhiều ô lớp xếp chồng trong cùng một ô lưới (khác phòng) |
| 5 | Ô trống | Không có lớp nào ở tiết đó |

##### 1.4) Kiểu hiển thị: Theo lớp học (danh sách)

Bảng danh sách, mỗi lớp học (bản ghi timetables) một dòng; sắp xếp theo tên môn rồi tên lớp. Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | STT | Nhãn hiển thị | Số thứ tự tăng dần |  |
| 2 | Lớp | Link | timetables.class_name | Bấm: mở popup chi tiết lớp học |
| 3 | Môn học | Link | subjects.name (semesters.name, school_years.name) | Bấm: mở popup chi tiết môn học |
| 4 | Giáo viên | Nhãn hiển thị | subjects.teacher_name |  |
| 5 | Thứ | Nhãn hiển thị | timetables.week_day → Thứ 2 … Thứ 7 |  |
| 6 | Tiết | Nhãn hiển thị | start_lesson – end_lesson |  |
| 7 | Phòng | Nhãn hiển thị | classrooms.room_no – buildings.name |  |
| 8 | Sĩ số / chỗ | Nhãn hiển thị | timetables.student_count / classrooms.seats |  |
| 9 | Sửa | nút |  | Chuyển sang Thời khóa biểu > Sửa |
| 10 | Xóa | nút |  | Giống 2.3 |

##### 1.5) Link xem chi tiết (tên lớp, tên môn học)

Áp dụng cho tên lớp và tên môn học ở **cả hai** kiểu hiển thị. Khi rê chuột (mouseover): con trỏ đổi thành hình bàn tay, chữ gạch chân và hiện **icon (i)** ngay sau chữ để người dùng biết có thể bấm xem chi tiết. Bấm vào thì mở popup tương ứng (1.6, 1.7).

##### 1.6) Popup chi tiết lớp học

Chỉ đọc. Góc trên bên phải có nút **×**, cuối popup có nút **Sửa** (sang màn hình Sửa của lớp) và **Đóng**.

| STT | Tên trường | Nguồn dữ liệu |
|---|---|---|
| 1 | Lớp môn học | timetables.class_name |
| 2 | Môn học | tên môn (kỳ học, năm học) |
| 3 | Giáo viên phụ trách | subjects.teacher_name |
| 4 | Hình thức thi | tên hiển thị của subjects.exam_type |
| 5 | Thời gian | Thứ, tiết từ – đến (giờ bắt đầu tiết đầu – giờ kết thúc tiết cuối) |
| 6 | Phòng học | classrooms.room_no – buildings.name |
| 7 | Sĩ số / số chỗ | timetables.student_count / classrooms.seats (số chỗ trống) |
| 8 | Thiết bị phòng | devices.name theo classroom_devices.device_code |
| 9 | Thiết bị môn yêu cầu | devices.name theo subject_devices.device_code |
| 10 | Người xếp lịch | users.name của timetables.user_id |
| 11 | Cập nhật lần cuối | timetables.updated (Y-m-d H:i) |

##### 1.7) Popup chi tiết môn học

Chỉ đọc. Có nút **×** và **Đóng**.

| STT | Tên trường | Nguồn dữ liệu |
|---|---|---|
| 1 | Môn học | tên môn (kỳ học, năm học) |
| 2 | Giáo viên phụ trách | subjects.teacher_name |
| 3 | Số tín chỉ | subjects.credits |
| 4 | Số sinh viên | subjects.student_count |
| 5 | Hình thức thi | tên hiển thị của subjects.exam_type |
| 6 | Thông tin ngắn gọn | subjects.description |
| 7 | Thiết bị yêu cầu | devices.name theo subject_devices.device_code |
| 8 | Các lớp đã xếp | Bảng các bản ghi timetables của môn: Lớp, Thứ, Tiết, Phòng, Sĩ số; tiêu đề ghi số lớp và tổng sĩ số / số sinh viên của môn |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Năm học | chính xác ( = ) | subjects.school_year_code |
| 2 | Kỳ học | chính xác ( = ) | subjects.semester_code |
| 3 | Giảng đường | chính xác ( = ) | classrooms.building_id |
| 4 | Phòng học | chính xác ( = ) | timetables.classroom_id |
| 5 | Môn học | chính xác ( = ) | timetables.subject_id |

Khi tìm kiếm, giữ nguyên kiểu hiển thị đang chọn (gửi kèm tham số view trên URL).

##### 2.1) Thêm mới

Chuyển sang màn hình Thời khóa biểu > Đăng ký.

##### 2.2) Sửa

Bấm Sửa (trên ô lớp học, dòng danh sách hoặc trong popup chi tiết lớp học): chuyển sang màn hình Thời khóa biểu > Sửa, truyền ID trên URL.

##### 2.3) Xóa

Hộp thoại “Bạn có chắc chắn muốn xóa lớp {tên lớp} – {tên môn (kỳ học, năm học)} ({thứ}, tiết {từ}–{đến}, phòng {số phòng})?”. OK: DELETE timetables và tải lại kết quả.

##### 2.4) Đổi kiểu hiển thị

Đổi giá trị ô Hiển thị: chuyển ngay giữa lưới và danh sách bằng JavaScript, không tải lại trang, không gọi lại DB (dữ liệu đã có sẵn trên trang). Số lớp tìm thấy không đổi.

##### 2.5) Xem chi tiết lớp học / môn học

Bấm tên lớp: gọi API `timetable.php?id={timetables.id}` (GET, trả JSON `{success, message, data}`), đổ dữ liệu vào popup 1.6. Bấm tên môn: gọi API `subject.php?id={subjects.id}` (kèm danh sách lớp đã xếp), đổ vào popup 1.7.

API kiểm tra quyền giống trang (chỉ user đang đăng nhập); ID không tồn tại thì popup hiển thị “Không tìm thấy dữ liệu.” Dữ liệu in ra popup phải escape HTML (dùng textContent, không dùng innerHTML với chuỗi từ DB).

Đóng popup: bấm nút ×, nút Đóng hoặc bấm ra vùng nền mờ bên ngoài popup.


## No16.[User] Thời khóa biểu > Đăng ký

### THỜI KHÓA BIỂU > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Môn học · (Số sinh viên · Hình thức thi · Kỳ / Năm học) · Tên lớp · Sĩ số · Thứ · Tiết bắt đầu · Tiết kết thúc · Giảng đường (tùy chọn) · Thiết bị yêu cầu (theo môn, chỉ đọc) · **Tìm phòng phù hợp** · [Bảng phòng học còn trống — chọn 1 phòng] · Xác nhận

#### 0) Trạng thái khởi tạo

**Quyền: chỉ user (giáo vụ).** Kiểm tra $_SESSION['user'] và users.status = 1 ở đầu trang / API (phía server); admin hoặc chưa đăng nhập thì chuyển về màn hình ĐĂNG NHẬP (API trả lỗi 403).

Biểu mẫu trống; bảng đề xuất phòng chưa có dữ liệu cho tới khi bấm Tìm phòng phù hợp.

#### 1) Đặc tả giao diện

##### 1.1) Thông tin lớp học

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Môn học | Danh sách chọn | subjects JOIN semesters, school_years; hiển thị "tên môn (kỳ học, năm học)" | Bắt buộc<br>Tồn tại trong subjects | Hãy chọn môn học. | Chọn xong hiển thị dòng thông tin: số sinh viên, hình thức thi, kỳ / năm học, số lớp đã xếp của môn |
| 2 | Tên lớp môn học | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 30 ký tự<br>Không trùng trong cùng môn | Hãy nhập tên lớp môn học.<br>Không nhập quá 30 ký tự.<br>Tên lớp môn học đã tồn tại trong môn học này. | Ví dụ LTW-01, LTW-02 |
| 3 | Sĩ số | Ô nhập số | Mặc định = subjects.student_count | Bắt buộc<br>Số nguyên 1–500 | Hãy nhập sĩ số.<br>Sĩ số phải là số nguyên từ 1 đến 500. | Sửa nhỏ hơn khi môn chia nhiều lớp |
| 4 | Thứ | Danh sách chọn | {2: Thứ 2 … 7: Thứ 7} | Bắt buộc | Hãy chọn thứ. |  |
| 5 | Tiết bắt đầu | Danh sách chọn | {1 … 10} | Bắt buộc | Hãy chọn tiết bắt đầu. |  |
| 6 | Tiết kết thúc | Danh sách chọn | {1 … 10} | Bắt buộc<br>≥ Tiết bắt đầu | Hãy chọn tiết kết thúc.<br>Tiết kết thúc phải lớn hơn hoặc bằng tiết bắt đầu. |  |
| 7 | Giảng đường | Danh sách chọn | buildings | Không bắt buộc |  | Tiêu chí lọc thêm khi tìm phòng |
| 8 | Thiết bị yêu cầu | Ô chọn (chọn nhiều), chỉ đọc | Tất cả devices; đánh dấu sẵn các thiết bị trong subject_devices của môn đã chọn (đổi môn thì cập nhật lại) |  |  | Không sửa ở màn hình này — muốn đổi thì admin sửa ở Môn học > Sửa. Là điều kiện bắt buộc khi tìm phòng |

##### 1.2) Tìm phòng phù hợp (đề xuất phòng còn trống)

Bấm **Tìm phòng phù hợp**: kiểm tra các trường bắt buộc ở 1.1 (môn học, sĩ số, thứ, tiết) rồi gọi API (fetch, trả JSON) lấy danh sách phòng thỏa **tất cả** tiêu chí, hiển thị ngay dưới nút, không tải lại trang:

| STT | Tiêu chí | Điều kiện |
|---|---|---|
| 1 | Phòng khả dụng | classrooms.available_flag = 1 |
| 2 | Đủ chỗ ngồi | classrooms.seats ≥ sĩ số |
| 3 | Còn trống khung giờ | NOT EXISTS timetables cùng classroom_id, cùng week_day, môn cùng semester_code và school_year_code, và khoảng tiết giao nhau (start_lesson ≤ tiết kết thúc AND end_lesson ≥ tiết bắt đầu) |
| 4 | Giảng đường (nếu chọn) | classrooms.building_id = giá trị chọn |
| 5 | Đủ thiết bị yêu cầu của môn | Với mọi device_code trong subject_devices của môn, phòng đều có bản ghi classroom_devices cùng device_code (môn không yêu cầu thiết bị: bỏ qua tiêu chí này). Gợi ý SQL: NOT EXISTS (SELECT 1 FROM subject_devices sd WHERE sd.subject_id = :mon AND sd.device_code NOT IN (SELECT cd.device_code FROM classroom_devices cd WHERE cd.classroom_id = c.id)) |
| 6 | Sắp xếp | Số chỗ tăng dần (phòng vừa khít nhất lên đầu, đỡ lãng phí chỗ), rồi theo số phòng |

| STT | Cột bảng đề xuất | Nguồn / Diễn giải |
|---|---|---|
| 1 | Chọn | Nút chọn một (radio), chỉ được chọn 1 phòng |
| 2 | Phòng | classrooms.room_no |
| 3 | Giảng đường | buildings.name |
| 4 | Số chỗ | classrooms.seats |
| 5 | Chỗ trống | seats − sĩ số |
| 6 | Thiết bị | danh sách devices.name của phòng |
| 7 | Mức phù hợp | Vừa khít (chỗ trống ≤ 10) / Dư ít (≤ 30) / Dư nhiều |

Không có phòng nào: “Không có phòng trống phù hợp. Hãy đổi thứ / tiết, giảm sĩ số hoặc bỏ chọn giảng đường (thiết bị yêu cầu do admin khai báo ở môn học).”

Đổi bất kỳ giá trị nào ở 1.1 sau khi tìm: xóa bảng đề xuất và lựa chọn phòng, phải bấm tìm lại.

##### 1.3) Kiểm tra liên quan nhiều trường (khi bấm Xác nhận)

| STT | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|
| 1 | Đã chọn 1 phòng trong bảng đề xuất | Hãy tìm và chọn phòng học. |
| 2 | Phòng chọn vẫn thỏa tiêu chí 1–3 ở 1.2 (kiểm tra lại phía server) | Phòng {số phòng} vừa được xếp cho lớp khác, hãy tìm lại. |
| 3 | Tổng sĩ số các lớp của môn (kể cả lớp này) ≤ subjects.student_count | Tổng sĩ số các lớp vượt số sinh viên của môn ({số sinh viên}). |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Hợp lệ thì chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

#### 0) Trạng thái khởi tạo

Hiển thị (chỉ đọc) các giá trị đã nhập và phòng đã chọn (số phòng, giảng đường, số chỗ).

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Trong 1 transaction: kiểm tra lại điều kiện trống phòng (SELECT … FOR UPDATE trên phòng) rồi INSERT timetables; thành công chuyển sang HOÀN TẤT, phòng vừa bị chiếm thì rollBack và quay lại bước 1 với thông báo.

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | timetables | subject_id | ID môn học được chọn |
| 2 | timetables | class_name | giá trị của item "Tên lớp môn học" |
| 3 | timetables | student_count | giá trị của item "Sĩ số" |
| 4 | timetables | classroom_id | ID phòng được chọn ở bảng đề xuất |
| 5 | timetables | week_day | mã thứ (2 … 7) |
| 6 | timetables | start_lesson / end_lesson | tiết bắt đầu / kết thúc |
| 7 | timetables | user_id | id giáo vụ đang đăng nhập (người xếp lịch) |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN, giữ các giá trị và phòng đã chọn.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công lớp học vào thời khóa biểu. · Xem thời khóa biểu


## No17.[User] Thời khóa biểu > Sửa

### THỜI KHÓA BIỂU > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Môn học · (Số sinh viên · Hình thức thi · Kỳ / Năm học) · Tên lớp · Sĩ số · Thứ · Tiết bắt đầu · Tiết kết thúc · Giảng đường (tùy chọn) · Thiết bị yêu cầu (theo môn, chỉ đọc) · **Tìm phòng phù hợp** · [Bảng phòng học còn trống — chọn 1 phòng] · Xác nhận

#### 0) Trạng thái khởi tạo

**Quyền: chỉ user (giáo vụ).** Kiểm tra $_SESSION['user'] và users.status = 1 ở đầu trang / API (phía server); admin hoặc chưa đăng nhập thì chuyển về màn hình ĐĂNG NHẬP (API trả lỗi 403).

Hiển thị giá trị của bản ghi timetables được chọn (ID trên URL); bảng đề xuất phòng hiển thị sẵn kết quả tìm theo các giá trị hiện tại, phòng đang dùng được chọn sẵn.

#### 1) Đặc tả giao diện

##### 1.1) Thông tin lớp học

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Môn học | Danh sách chọn | subjects JOIN semesters, school_years; hiển thị "tên môn (kỳ học, năm học)" | Bắt buộc<br>Tồn tại trong subjects | Hãy chọn môn học. | Chọn xong hiển thị dòng thông tin: số sinh viên, hình thức thi, kỳ / năm học, số lớp đã xếp của môn |
| 2 | Tên lớp môn học | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 30 ký tự<br>Không trùng trong cùng môn | Hãy nhập tên lớp môn học.<br>Không nhập quá 30 ký tự.<br>Tên lớp môn học đã tồn tại trong môn học này. | Ví dụ LTW-01, LTW-02 |
| 3 | Sĩ số | Ô nhập số | Mặc định = subjects.student_count | Bắt buộc<br>Số nguyên 1–500 | Hãy nhập sĩ số.<br>Sĩ số phải là số nguyên từ 1 đến 500. | Sửa nhỏ hơn khi môn chia nhiều lớp |
| 4 | Thứ | Danh sách chọn | {2: Thứ 2 … 7: Thứ 7} | Bắt buộc | Hãy chọn thứ. |  |
| 5 | Tiết bắt đầu | Danh sách chọn | {1 … 10} | Bắt buộc | Hãy chọn tiết bắt đầu. |  |
| 6 | Tiết kết thúc | Danh sách chọn | {1 … 10} | Bắt buộc<br>≥ Tiết bắt đầu | Hãy chọn tiết kết thúc.<br>Tiết kết thúc phải lớn hơn hoặc bằng tiết bắt đầu. |  |
| 7 | Giảng đường | Danh sách chọn | buildings | Không bắt buộc |  | Tiêu chí lọc thêm khi tìm phòng |
| 8 | Thiết bị yêu cầu | Ô chọn (chọn nhiều), chỉ đọc | Tất cả devices; đánh dấu sẵn các thiết bị trong subject_devices của môn đã chọn (đổi môn thì cập nhật lại) |  |  | Không sửa ở màn hình này — muốn đổi thì admin sửa ở Môn học > Sửa. Là điều kiện bắt buộc khi tìm phòng |

##### 1.2) Tìm phòng phù hợp (đề xuất phòng còn trống)

Bấm **Tìm phòng phù hợp**: kiểm tra các trường bắt buộc ở 1.1 (môn học, sĩ số, thứ, tiết) rồi gọi API (fetch, trả JSON) lấy danh sách phòng thỏa **tất cả** tiêu chí, hiển thị ngay dưới nút, không tải lại trang:

| STT | Tiêu chí | Điều kiện |
|---|---|---|
| 1 | Phòng khả dụng | classrooms.available_flag = 1 |
| 2 | Đủ chỗ ngồi | classrooms.seats ≥ sĩ số |
| 3 | Còn trống khung giờ | NOT EXISTS timetables cùng classroom_id, cùng week_day, môn cùng semester_code và school_year_code, và khoảng tiết giao nhau (start_lesson ≤ tiết kết thúc AND end_lesson ≥ tiết bắt đầu); loại trừ chính bản ghi đang sửa |
| 4 | Giảng đường (nếu chọn) | classrooms.building_id = giá trị chọn |
| 5 | Đủ thiết bị yêu cầu của môn | Với mọi device_code trong subject_devices của môn, phòng đều có bản ghi classroom_devices cùng device_code (môn không yêu cầu thiết bị: bỏ qua tiêu chí này). Gợi ý SQL: NOT EXISTS (SELECT 1 FROM subject_devices sd WHERE sd.subject_id = :mon AND sd.device_code NOT IN (SELECT cd.device_code FROM classroom_devices cd WHERE cd.classroom_id = c.id)) |
| 6 | Sắp xếp | Số chỗ tăng dần (phòng vừa khít nhất lên đầu, đỡ lãng phí chỗ), rồi theo số phòng |

| STT | Cột bảng đề xuất | Nguồn / Diễn giải |
|---|---|---|
| 1 | Chọn | Nút chọn một (radio), chỉ được chọn 1 phòng; phòng hiện tại được chọn sẵn |
| 2 | Phòng | classrooms.room_no |
| 3 | Giảng đường | buildings.name |
| 4 | Số chỗ | classrooms.seats |
| 5 | Chỗ trống | seats − sĩ số |
| 6 | Thiết bị | danh sách devices.name của phòng |
| 7 | Mức phù hợp | Vừa khít (chỗ trống ≤ 10) / Dư ít (≤ 30) / Dư nhiều |

Không có phòng nào: “Không có phòng trống phù hợp. Hãy đổi thứ / tiết, giảm sĩ số hoặc bỏ chọn giảng đường (thiết bị yêu cầu do admin khai báo ở môn học).”

Đổi bất kỳ giá trị nào ở 1.1 sau khi tìm: xóa bảng đề xuất và lựa chọn phòng, phải bấm tìm lại.

##### 1.3) Kiểm tra liên quan nhiều trường (khi bấm Xác nhận)

| STT | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|
| 1 | Đã chọn 1 phòng trong bảng đề xuất | Hãy tìm và chọn phòng học. |
| 2 | Phòng chọn vẫn thỏa tiêu chí 1–3 ở 1.2 (kiểm tra lại phía server) | Phòng {số phòng} vừa được xếp cho lớp khác, hãy tìm lại. |
| 3 | Tổng sĩ số các lớp của môn (kể cả lớp này) ≤ subjects.student_count | Tổng sĩ số các lớp vượt số sinh viên của môn ({số sinh viên}). |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Hợp lệ thì chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

#### 0) Trạng thái khởi tạo

Hiển thị (chỉ đọc) các giá trị đã nhập và phòng đã chọn (số phòng, giảng đường, số chỗ).

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Trong 1 transaction: kiểm tra lại điều kiện trống phòng (SELECT … FOR UPDATE trên phòng) rồi UPDATE timetables; thành công chuyển sang HOÀN TẤT, phòng vừa bị chiếm thì rollBack và quay lại bước 1 với thông báo.

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | timetables | subject_id | ID môn học được chọn |
| 2 | timetables | class_name | giá trị của item "Tên lớp môn học" |
| 3 | timetables | student_count | giá trị của item "Sĩ số" |
| 4 | timetables | classroom_id | ID phòng được chọn ở bảng đề xuất |
| 5 | timetables | week_day | mã thứ (2 … 7) |
| 6 | timetables | start_lesson / end_lesson | tiết bắt đầu / kết thúc |
| 7 | timetables | user_id | id giáo vụ đang đăng nhập (người xếp lịch) |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN, giữ các giá trị và phòng đã chọn.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công lớp học vào thời khóa biểu. · Xem thời khóa biểu


## BATCH.Xóa user chưa kích hoạt

### BATCH > XÓA USER CHƯA KÍCH HOẠT

Chương trình chạy nền (cron), không có giao diện.

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Tệp | final-api/batch/delete_inactive_users.php |
| 2 | Lịch chạy | Mỗi giờ, phút 0. Linux: crontab `0 * * * * php /var/www/final-api/batch/delete_inactive_users.php`. Windows / XAMPP: Task Scheduler chạy `C:\xampp\php\php.exe C:\xampp\htdocs\final-api\batch\delete_inactive_users.php` mỗi 1 giờ |
| 3 | Cách chạy | Chỉ chạy bằng PHP CLI: đầu tệp kiểm tra php_sapi_name() !== 'cli' thì exit (không cho gọi qua trình duyệt) |
| 4 | Đối tượng | users có status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 5 | Nhật ký | Ghi 1 dòng mỗi lần chạy vào final-api/batch/log/delete_inactive_users.log: “Y-m-d H:i:s  deleted N users” hoặc “Y-m-d H:i:s  ERROR …” |

#### Xử lý

| Bước | Xử lý |
|---|---|
| 1 | Kết nối DB (app/common/db.php), beginTransaction |
| 2 | SELECT id, email, avatar FROM users WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 3 | DELETE FROM users WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 4 | commit; sau đó xóa các tệp avatar (nếu có) trong web/avatar của những user vừa xóa |
| 5 | Ghi nhật ký số user đã xóa; exit(0) |
| 6 | Lỗi (try / catch PDOException): rollBack, ghi error_log() và nhật ký ERROR, exit(1) |

Điều kiện status = 0 nằm trong cả câu DELETE: user kích hoạt đúng lúc batch đang chạy không bị xóa nhầm.

Kiểm thử: tạo user status = 0 với created lùi 25 giờ, chạy `php delete_inactive_users.php` bằng tay, kiểm tra bản ghi đã bị xóa và nhật ký có dòng deleted 1 users.
