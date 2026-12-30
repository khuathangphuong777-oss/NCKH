-- CSDL dự án Đường Tránh Ngập. Import bằng phpMyAdmin (tab "Nhập / Import").
-- CHÚ Ý: file này XÓA các bảng cũ rồi tạo lại, chỉ import khi cài mới hoặc muốn làm lại từ đầu.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS duong_tranh_ngap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE duong_tranh_ngap;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS admin_logs, report_status_history, user_notifications, broadcasts, votes, reports, user_locations, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  label VARCHAR(60) NOT NULL,
  address VARCHAR(255) NOT NULL DEFAULT '',
  lat DECIMAL(9,6) NOT NULL,
  lng DECIMAL(9,6) NOT NULL,
  radius_m INT NOT NULL DEFAULT 1000,
  min_level TINYINT NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  lat DECIMAL(9,6) NOT NULL,
  lng DECIMAL(9,6) NOT NULL,
  level TINYINT NOT NULL COMMENT '1 nhẹ, 2 trung bình, 3 nghiêm trọng',
  description VARCHAR(500) NOT NULL,
  address VARCHAR(255) NOT NULL DEFAULT '',
  image VARCHAR(100) NULL,
  status ENUM('pending','verified','rejected','hidden','resolved') NOT NULL DEFAULT 'pending',
  is_sample TINYINT(1) NOT NULL DEFAULT 0,
  observed_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status, expires_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE votes (
  report_id INT NOT NULL,
  user_id INT NOT NULL,
  vote ENUM('flooded','cleared') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (report_id, user_id),
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  location_id INT NOT NULL,
  report_id INT NOT NULL,
  level TINYINT NOT NULL,
  distance_m INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY chong_trung (location_id, report_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (location_id) REFERENCES user_locations(id) ON DELETE CASCADE,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE broadcasts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NULL,
  title VARCHAR(150) NOT NULL,
  area VARCHAR(150) NOT NULL,
  level TINYINT NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE report_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_id INT NOT NULL,
  old_status VARCHAR(20) NOT NULL,
  new_status VARCHAR(20) NOT NULL,
  changed_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE admin_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NULL,
  action VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- DỮ LIỆU MẪU (is_sample = 1): chỉ để trình diễn, KHÔNG phải tình trạng ngập thật.
INSERT INTO reports (lat,lng,level,description,address,status,is_sample,observed_at,expires_at) VALUES
(21.038100,105.782600,2,'Nước ngập nửa bánh xe máy','Khu vực đường Xuân Thủy, Cầu Giấy','verified',1,NOW(),'2035-01-01'),
(21.038500,105.783400,3,'Ngập sâu, xe máy chết máy','Khu vực đường Xuân Thủy, Cầu Giấy','verified',1,NOW(),'2035-01-01'),
(21.046200,105.797900,1,'Đọng nước ven đường','Khu vực Nghĩa Đô, Cầu Giấy','pending',1,NOW(),'2035-01-01'),
(21.001800,105.815600,3,'Ngập qua yên xe','Khu vực Ngã Tư Sở','verified',1,NOW(),'2035-01-01'),
(21.015900,105.781100,2,'Ngập một đoạn, ô tô đi chậm','Khu vực Đại lộ Thăng Long','pending',1,NOW(),'2035-01-01'),
(20.993900,105.806500,1,'Nước rút chậm','Khu vực Nguyễn Trãi, Thanh Xuân','verified',1,NOW(),'2035-01-01');
