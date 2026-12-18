CREATE DATABASE IF NOT EXISTS final_course
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE final_course;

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
INSERT INTO users (email, password, name, avatar, status, activation_token, token_expired)
VALUES
  ('user01@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'user001', '', 1, NULL, NULL),
  ('user02@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'Nguyễn Văn B', '', 1, NULL, NULL),
  ('pending@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'Trần Văn Chờ', '', 0, 'sample_activation_token_pending_001', DATE_ADD(NOW(), INTERVAL 24 HOUR)),
  ('locked@example.com', '$2y$12$y0BKRKb6FzRiYJW.xbT1tOSFdtuHzTGJg5d/4at7i1JFA2ivMJNCi', 'Lê Thị Khóa', '', 2, NULL, NULL)
ON DUPLICATE KEY UPDATE
  password = VALUES(password),
  name = VALUES(name),
  status = VALUES(status);
