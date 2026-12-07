-- Seeder data demo. Idempotent: aman dijalankan ulang (data sensor dikosongkan dulu).
-- Akun demo (password: admin123) — hash bcrypt dibuat dengan password_hash().
SET NAMES utf8mb4;

INSERT INTO tbl_user (username, password) VALUES
  ('admin',    '$2y$10$Y5OzDd8K3ASMjQ3y4NMeKu2MAgQ5SaBRWXA6APmGPuskiypmRbtVe'),
  ('mahasiswa','$2y$10$Y5OzDd8K3ASMjQ3y4NMeKu2MAgQ5SaBRWXA6APmGPuskiypmRbtVe')
ON DUPLICATE KEY UPDATE password = VALUES(password);

INSERT INTO tbl_useradmin (username, password) VALUES
  ('admin', '$2y$10$Y5OzDd8K3ASMjQ3y4NMeKu2MAgQ5SaBRWXA6APmGPuskiypmRbtVe')
ON DUPLICATE KEY UPDATE password = VALUES(password);

-- Data sensor: pembacaan per jam selama 14 hari terakhir hingga jam sekarang (336 baris per modul).
-- Pola harian realistis untuk Inderalaya: suhu puncak ~14:00, kelembaban berbanding terbalik.
TRUNCATE TABLE tbl_suhu;
TRUNCATE TABLE tbl_kelembaban;
TRUNCATE TABLE tbl_air;

SET @start := CAST(DATE_FORMAT(NOW() - INTERVAL 335 HOUR, '%Y-%m-%d %H:00:00') AS DATETIME);

INSERT INTO tbl_suhu (tanggal, waktu, suhu)
WITH RECURSIVE h (n) AS (SELECT 0 UNION ALL SELECT n + 1 FROM h WHERE n < 335)
SELECT DATE(@start + INTERVAL n HOUR),
       TIME(@start + INTERVAL n HOUR),
       ROUND(28.5 + 4.0 * SIN(2 * PI() * ((n % 24) - 8) / 24) + (RAND(n) - 0.5) * 1.2, 2)
FROM h ORDER BY n;

INSERT INTO tbl_kelembaban (tanggal, waktu, kelembaban)
WITH RECURSIVE h (n) AS (SELECT 0 UNION ALL SELECT n + 1 FROM h WHERE n < 335)
SELECT DATE(@start + INTERVAL n HOUR),
       TIME(@start + INTERVAL n HOUR),
       ROUND(LEAST(98, 78 - 14 * SIN(2 * PI() * ((n % 24) - 8) / 24) + (RAND(n + 1000) - 0.5) * 6), 2)
FROM h ORDER BY n;

INSERT INTO tbl_air (tanggal, waktu, air)
WITH RECURSIVE h (n) AS (SELECT 0 UNION ALL SELECT n + 1 FROM h WHERE n < 335)
SELECT DATE(@start + INTERVAL n HOUR),
       TIME(@start + INTERVAL n HOUR),
       ROUND(40 + 8 * SIN(2 * PI() * n / 168) + 3 * SIN(2 * PI() * n / 12.4) + (RAND(n + 2000) - 0.5) * 2, 2)
FROM h ORDER BY n;
