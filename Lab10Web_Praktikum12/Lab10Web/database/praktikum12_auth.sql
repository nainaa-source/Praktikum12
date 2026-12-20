-- Jalankan SETELAH database/latihan_oop.sql.
-- Tabel akun (login, register, role) dipisahkan dari tabel users latihan Praktikum 10.
USE latihan_oop;

CREATE TABLE IF NOT EXISTS api_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Akun demo (kedua akun memakai password: praktikum12).
--   admin@lab10web.test  -> role admin (boleh POST, PUT, PATCH, DELETE)
--   user@lab10web.test   -> role user  (hanya boleh POST; PUT/PATCH/DELETE = 403)
INSERT INTO api_users (nama, email, password_hash, role) VALUES
('Administrator Praktikum', 'admin@lab10web.test', '$2y$10$pe61sF8BhbrD.sr1Mie.7ur/T2/yR9JCdJ2JHWTgVKFf2.t7RV3e.', 'admin'),
('User Praktikum', 'user@lab10web.test', '$2y$10$pe61sF8BhbrD.sr1Mie.7ur/T2/yR9JCdJ2JHWTgVKFf2.t7RV3e.', 'user')
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    password_hash = VALUES(password_hash),
    role = VALUES(role);
