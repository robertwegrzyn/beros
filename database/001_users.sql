-- Migracja 001: Tabela użytkowników i ról dostępowych (admin / editor / viewer)
-- Uruchom raz w phpMyAdmin lub kliencie MySQL na bazie projektu Beros Menu.

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(255) NOT NULL,
  role ENUM('admin', 'editor', 'viewer') NOT NULL DEFAULT 'viewer',
  name VARCHAR(255) NULL DEFAULT NULL,
  avatar_url VARCHAR(512) NULL DEFAULT NULL,
  google_sub VARCHAR(64) NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_active_role (is_active, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Po utworzeniu tabeli dodaj swój adres Gmail jako pierwszego administratora:
-- INSERT INTO users (email, role, is_active)
-- VALUES ('twoj.adres@gmail.com', 'admin', 1);
