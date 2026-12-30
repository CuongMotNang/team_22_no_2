CREATE DATABASE IF NOT EXISTS final_course
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE final_course;

-- mysql client trong entrypoint mặc định dùng cp1252; khai báo lại để
-- các chuỗi tiếng Việt trong file này được lưu đúng utf8mb4.
SET NAMES utf8mb4;

-- Bảng admins (Người A)
CREATE TABLE IF NOT EXISTS admins (
  id INT NOT NULL AUTO_INCREMENT,
  login_id VARCHAR(20) NOT NULL,
  password VARCHAR(64) NOT NULL,
  actived_flag TINYINT NOT NULL DEFAULT 1 COMMENT '0: Chưa kích hoạt; 1: Đã kích hoạt',
  reset_password_token VARCHAR(100) DEFAULT NULL,
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_login_id (login_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng users (Người A)
CREATE TABLE IF NOT EXISTS users (
  id INT NOT NULL AUTO_INCREMENT,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  name VARCHAR(50) NOT NULL,
  avatar VARCHAR(250) NOT NULL DEFAULT '',
  status TINYINT NOT NULL DEFAULT 0 COMMENT '0: Chưa kích hoạt; 1: Hoạt động; 2: Bị khóa',
  activation_token VARCHAR(64) DEFAULT NULL,
  token_expired DATETIME DEFAULT NULL,
  last_login DATETIME DEFAULT NULL,
  reset_requested TINYINT NOT NULL DEFAULT 0 COMMENT '1: đang yêu cầu cấp lại mật khẩu; 0: không có yêu cầu',
  reset_requested_at DATETIME DEFAULT NULL,
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu bảng admins (mật khẩu dùng MD5 theo đặc tả: password123 -> 482c811da5d5b4bc6d497ffa98491e38)
INSERT INTO admins (login_id, password, actived_flag)
VALUES
  ('admin001', MD5('password123'), 1),
  ('admin002', MD5('password123'), 0)
ON DUPLICATE KEY UPDATE
  password = VALUES(password),
  actived_flag = VALUES(actived_flag);

-- Dữ liệu mẫu bảng users (mật khẩu dùng password_hash('password123', PASSWORD_DEFAULT) trên PHP 8.6.0)
INSERT INTO users (email, password, name, avatar, status, activation_token, token_expired, reset_requested, reset_requested_at, created)
VALUES
  ('user01@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'user001', '', 1, NULL, NULL, 0, NULL, NOW()),
  ('user02@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'Nguyễn Văn B', '', 1, NULL, NULL, 1, NOW(), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
  ('pending@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'Trần Văn Chờ', '', 0, 'sample_activation_token_pending_001', DATE_ADD(NOW(), INTERVAL 24 HOUR), 0, NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
  ('expired@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'Phạm Văn Hết Hạn', '', 0, 'sample_activation_token_expired_001', DATE_SUB(NOW(), INTERVAL 2 HOUR), 0, NULL, DATE_SUB(NOW(), INTERVAL 26 HOUR)),
  ('locked@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'Lê Thị Khóa', '', 2, NULL, NULL, 0, NULL, DATE_SUB(NOW(), INTERVAL 5 HOUR))
ON DUPLICATE KEY UPDATE
  password = VALUES(password),
  name = VALUES(name),
  status = VALUES(status),
  activation_token = VALUES(activation_token),
  token_expired = VALUES(token_expired),
  reset_requested = VALUES(reset_requested),
  reset_requested_at = VALUES(reset_requested_at);

CREATE TABLE IF NOT EXISTS buildings (
  id INT NOT NULL AUTO_INCREMENT,
  code CHAR(10) NOT NULL COMMENT 'Mã giảng đường: A, B, C, D',
  name VARCHAR(100) NOT NULL COMMENT 'Tên giảng đường',
  floors TINYINT NOT NULL DEFAULT 1 COMMENT 'Số tầng',
  note VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'Ghi chú',
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_buildings_code (code),
  UNIQUE KEY uq_buildings_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS school_years (
  id INT NOT NULL AUTO_INCREMENT,
  code VARCHAR(10) NOT NULL COMMENT 'Mã năm học, vd 2026 (bảng khác chỉ lưu mã này)',
  name VARCHAR(20) NOT NULL COMMENT 'Tên hiển thị, vd 2026-2027',
  sort_order INT NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị trong danh sách chọn',
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_school_years_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS semesters (
  id INT NOT NULL AUTO_INCREMENT,
  code VARCHAR(10) NOT NULL COMMENT 'Mã kỳ học: HK1, HK2, HKH',
  name VARCHAR(20) NOT NULL COMMENT 'Tên hiển thị: Kỳ 1, Kỳ 2, Kỳ hè',
  sort_order INT NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị',
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_semesters_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS devices (
  id INT NOT NULL AUTO_INCREMENT,
  code VARCHAR(10) NOT NULL COMMENT 'Mã thiết bị: PRJ, AIR, MIC, SPK, IWB, PC',
  name VARCHAR(100) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị',
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_devices_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS classrooms (
  id INT NOT NULL AUTO_INCREMENT,
  room_no VARCHAR(20) NOT NULL COMMENT 'Số phòng, vd A101',
  building_id INT NOT NULL COMMENT 'Giảng đường (buildings.id)',
  seats INT NOT NULL COMMENT 'Số chỗ ngồi',
  available_flag TINYINT NOT NULL DEFAULT 1 COMMENT '1: Khả dụng; 0: Không khả dụng',
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_classrooms_room_no (room_no),
  KEY idx_classrooms_building_id (building_id),
  CONSTRAINT fk_classrooms_building
    FOREIGN KEY (building_id) REFERENCES buildings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS classroom_devices (
  id INT NOT NULL AUTO_INCREMENT,
  classroom_id INT NOT NULL,
  device_code VARCHAR(10) NOT NULL COMMENT 'devices.code',
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_classroom_devices_classroom_code (classroom_id, device_code),
  KEY idx_classroom_devices_device_code (device_code),
  CONSTRAINT fk_classroom_devices_classroom
    FOREIGN KEY (classroom_id) REFERENCES classrooms (id) ON DELETE CASCADE,
  CONSTRAINT fk_classroom_devices_device
    FOREIGN KEY (device_code) REFERENCES devices (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
  id INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(250) NOT NULL COMMENT 'Tên môn học',
  teacher_name VARCHAR(100) NOT NULL COMMENT 'Giáo viên phụ trách',
  credits TINYINT NOT NULL COMMENT 'Số tín chỉ: 1 đến 6',
  student_count INT NOT NULL COMMENT 'Số sinh viên của môn',
  exam_type TINYINT NOT NULL COMMENT '1: Tự luận; 2: Trắc nghiệm; 3: Vấn đáp; 4: Thực hành; 5: Đồ án / Bài tập lớn',
  description VARCHAR(500) NOT NULL,
  school_year_code VARCHAR(10) NOT NULL,
  semester_code VARCHAR(10) NOT NULL,
  updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_subjects_school_year_code (school_year_code),
  KEY idx_subjects_semester_code (semester_code),
  CONSTRAINT fk_subjects_school_year
    FOREIGN KEY (school_year_code) REFERENCES school_years (code),
  CONSTRAINT fk_subjects_semester
    FOREIGN KEY (semester_code) REFERENCES semesters (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subject_devices (
  id INT NOT NULL AUTO_INCREMENT,
  subject_id INT NOT NULL,
  device_code VARCHAR(10) NOT NULL COMMENT 'devices.code',
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subject_devices_subject_code (subject_id, device_code),
  KEY idx_subject_devices_device_code (device_code),
  CONSTRAINT fk_subject_devices_subject
    FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE,
  CONSTRAINT fk_subject_devices_device
    FOREIGN KEY (device_code) REFERENCES devices (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu giảng đường
INSERT INTO buildings (code, name, floors, note)
VALUES
  ('A', 'Giảng đường A', 5, 'Khu trung tâm'),
  ('B', 'Giảng đường B', 4, 'Khu B – cổng phụ'),
  ('C', 'Giảng đường C', 6, 'Nhà C – 6 tầng, có thang máy'),
  ('D', 'Giảng đường D', 3, 'Khu D – sát thư viện')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  floors = VALUES(floors),
  note = VALUES(note);

-- Dữ liệu mẫu danh mục dùng chung
INSERT INTO school_years (code, name, sort_order)
VALUES
  ('2025', '2025-2026', 1),
  ('2026', '2026-2027', 2),
  ('2027', '2027-2028', 3)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  sort_order = VALUES(sort_order);

INSERT INTO semesters (code, name, sort_order)
VALUES
  ('HK1', 'Kỳ 1', 1),
  ('HK2', 'Kỳ 2', 2),
  ('HKH', 'Kỳ hè', 3)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  sort_order = VALUES(sort_order);

INSERT INTO devices (code, name, sort_order)
VALUES
  ('PRJ', 'Máy chiếu', 1),
  ('AIR', 'Điều hòa', 2),
  ('MIC', 'Micro', 3),
  ('SPK', 'Loa', 4),
  ('IWB', 'Bảng tương tác', 5),
  ('PC', 'Máy tính giảng viên', 6)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  sort_order = VALUES(sort_order);

-- Dữ liệu mẫu môn học dùng cho màn hình No8.
INSERT INTO subjects (
  name, teacher_name, credits, student_count, exam_type, description,
  school_year_code, semester_code
)
SELECT seed.name, seed.teacher_name, seed.credits, seed.student_count, seed.exam_type,
  seed.description, seed.school_year_code, seed.semester_code
FROM (
  SELECT 'Đại số tuyến tính' COLLATE utf8mb4_unicode_ci AS name,
    'Nguyễn Văn An' COLLATE utf8mb4_unicode_ci AS teacher_name, 3 AS credits,
    60 AS student_count, 1 AS exam_type,
    'Môn học cơ sở về đại số tuyến tính.' COLLATE utf8mb4_unicode_ci AS description,
    '2025' COLLATE utf8mb4_unicode_ci AS school_year_code,
    'HK1' COLLATE utf8mb4_unicode_ci AS semester_code
  UNION ALL SELECT 'Cơ sở dữ liệu' COLLATE utf8mb4_unicode_ci,
    'Trần Thị Bình' COLLATE utf8mb4_unicode_ci, 3, 80, 2,
    'Thiết kế, truy vấn và quản trị cơ sở dữ liệu.' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HK2' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Lập trình Web' COLLATE utf8mb4_unicode_ci,
    'Lê Văn Cường' COLLATE utf8mb4_unicode_ci, 3, 100, 3,
    'Phát triển ứng dụng web hiện đại.' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HKH' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Cấu trúc dữ liệu' COLLATE utf8mb4_unicode_ci,
    'Phạm Thị Dung' COLLATE utf8mb4_unicode_ci, 4, 120, 4,
    'Các cấu trúc dữ liệu và thuật toán cơ bản.' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HK1' COLLATE utf8mb4_unicode_ci
) AS seed
WHERE NOT EXISTS (
  SELECT 1 FROM subjects s
  WHERE s.name = seed.name
    AND s.teacher_name = seed.teacher_name
    AND s.school_year_code = seed.school_year_code
    AND s.semester_code = seed.semester_code
);

INSERT IGNORE INTO subject_devices (subject_id, device_code)
SELECT s.id, seed.device_code
FROM (
  SELECT 'Đại số tuyến tính' COLLATE utf8mb4_unicode_ci AS name,
    '2025' COLLATE utf8mb4_unicode_ci AS school_year_code,
    'HK1' COLLATE utf8mb4_unicode_ci AS semester_code,
    'PRJ' COLLATE utf8mb4_unicode_ci AS device_code
  UNION ALL SELECT 'Đại số tuyến tính' COLLATE utf8mb4_unicode_ci,
    '2025' COLLATE utf8mb4_unicode_ci, 'HK1' COLLATE utf8mb4_unicode_ci,
    'IWB' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Cơ sở dữ liệu' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HK2' COLLATE utf8mb4_unicode_ci,
    'PRJ' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Cơ sở dữ liệu' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HK2' COLLATE utf8mb4_unicode_ci,
    'SPK' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Lập trình Web' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HKH' COLLATE utf8mb4_unicode_ci,
    'PRJ' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Lập trình Web' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HKH' COLLATE utf8mb4_unicode_ci,
    'MIC' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Cấu trúc dữ liệu' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HK1' COLLATE utf8mb4_unicode_ci,
    'PRJ' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Cấu trúc dữ liệu' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HK1' COLLATE utf8mb4_unicode_ci,
    'AIR' COLLATE utf8mb4_unicode_ci
  UNION ALL SELECT 'Cấu trúc dữ liệu' COLLATE utf8mb4_unicode_ci,
    '2026' COLLATE utf8mb4_unicode_ci, 'HK1' COLLATE utf8mb4_unicode_ci,
    'PC' COLLATE utf8mb4_unicode_ci
) AS seed
JOIN subjects s
  ON s.name = seed.name
  AND s.school_year_code = seed.school_year_code
  AND s.semester_code = seed.semester_code
JOIN devices d ON d.code = seed.device_code;

-- Dữ liệu mẫu phòng học (bao gồm một phòng không khả dụng để kiểm thử bộ lọc).
INSERT INTO classrooms (room_no, building_id, seats, available_flag)
SELECT 'A101', b.id, 40, 1 FROM buildings b WHERE b.code = 'A'
ON DUPLICATE KEY UPDATE
  building_id = VALUES(building_id),
  seats = VALUES(seats),
  available_flag = VALUES(available_flag);

INSERT INTO classrooms (room_no, building_id, seats, available_flag)
SELECT 'B101', b.id, 60, 1 FROM buildings b WHERE b.code = 'B'
ON DUPLICATE KEY UPDATE
  building_id = VALUES(building_id),
  seats = VALUES(seats),
  available_flag = VALUES(available_flag);

INSERT INTO classrooms (room_no, building_id, seats, available_flag)
SELECT 'C101', b.id, 80, 1 FROM buildings b WHERE b.code = 'C'
ON DUPLICATE KEY UPDATE
  building_id = VALUES(building_id),
  seats = VALUES(seats),
  available_flag = VALUES(available_flag);

INSERT INTO classrooms (room_no, building_id, seats, available_flag)
SELECT 'D101', b.id, 100, 1 FROM buildings b WHERE b.code = 'D'
ON DUPLICATE KEY UPDATE
  building_id = VALUES(building_id),
  seats = VALUES(seats),
  available_flag = VALUES(available_flag);

INSERT INTO classrooms (room_no, building_id, seats, available_flag)
SELECT 'A201', b.id, 30, 0 FROM buildings b WHERE b.code = 'A'
ON DUPLICATE KEY UPDATE
  building_id = VALUES(building_id),
  seats = VALUES(seats),
  available_flag = VALUES(available_flag);

INSERT IGNORE INTO classroom_devices (classroom_id, device_code)
SELECT c.id, seed.device_code
FROM (
  SELECT 'A101' AS room_no, 'PRJ' AS device_code
  UNION ALL SELECT 'A101', 'AIR'
  UNION ALL SELECT 'B101', 'PRJ'
  UNION ALL SELECT 'B101', 'MIC'
  UNION ALL SELECT 'C101', 'AIR'
  UNION ALL SELECT 'C101', 'MIC'
  UNION ALL SELECT 'D101', 'PRJ'
  UNION ALL SELECT 'D101', 'AIR'
  UNION ALL SELECT 'D101', 'SPK'
  UNION ALL SELECT 'D101', 'IWB'
  UNION ALL SELECT 'A201', 'PRJ'
) AS seed
JOIN classrooms c ON c.room_no = seed.room_no
JOIN devices d ON d.code = seed.device_code;
