-- Optional: import in phpMyAdmin after creating database "entry_system"
-- (the app also creates this table automatically)
CREATE TABLE IF NOT EXISTS visitors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  floor TINYINT NOT NULL,
  purpose VARCHAR(150) DEFAULT NULL,
  photo VARCHAR(100) NOT NULL,
  visitor_profile_id INT DEFAULT NULL,
  public_consent TINYINT(1) NOT NULL DEFAULT 0,
  consent_at DATETIME DEFAULT NULL,
  entered_at DATETIME NOT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  INDEX idx_time (entered_at)
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS visitor_profiles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  created_at DATETIME NOT NULL,
  last_seen_at DATETIME NOT NULL,
  INDEX idx_phone (phone)
) CHARACTER SET utf8mb4;
