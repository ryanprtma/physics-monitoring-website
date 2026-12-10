-- Seeder data demo (PostgreSQL). Idempotent: aman dijalankan ulang (data sensor dikosongkan dulu).
-- Akun demo (password: admin123) — hash bcrypt dibuat dengan password_hash().

INSERT INTO tbl_user (username, password) VALUES
  ('admin',    '$2y$10$Y5OzDd8K3ASMjQ3y4NMeKu2MAgQ5SaBRWXA6APmGPuskiypmRbtVe'),
  ('mahasiswa','$2y$10$Y5OzDd8K3ASMjQ3y4NMeKu2MAgQ5SaBRWXA6APmGPuskiypmRbtVe')
ON CONFLICT (username) DO UPDATE SET password = EXCLUDED.password;

INSERT INTO tbl_useradmin (username, password) VALUES
  ('admin', '$2y$10$Y5OzDd8K3ASMjQ3y4NMeKu2MAgQ5SaBRWXA6APmGPuskiypmRbtVe')
ON CONFLICT (username) DO UPDATE SET password = EXCLUDED.password;

-- Data sensor: pembacaan per jam selama 14 hari terakhir hingga jam sekarang (336 baris per modul).
-- Pola harian realistis untuk Inderalaya: suhu puncak ~14:00, kelembaban berbanding terbalik.
-- Modul air = ketinggian air hujan (cm), sama dengan sumber data worker (Open-Meteo).
-- Noise deterministik dari hashtext() agar hasil seeder selalu sama.
TRUNCATE TABLE tbl_suhu, tbl_kelembaban, tbl_air RESTART IDENTITY;

-- WIB, agar konsisten walau server memakai UTC (mis. di hosting).
SET TIME ZONE 'Asia/Jakarta';

DROP TABLE IF EXISTS seed_jam;
CREATE TEMP TABLE seed_jam AS
SELECT n,
       ts,
       EXTRACT(HOUR FROM ts)::int AS jam,
       (abs(hashtext('suhu' || n)) % 10000) / 10000.0 AS r1,
       (abs(hashtext('rh'   || n)) % 10000) / 10000.0 AS r2,
       (abs(hashtext('rain' || n)) % 10000) / 10000.0 AS r3,
       (abs(hashtext('mm'   || n)) % 10000) / 10000.0 AS r4
FROM (
  SELECT n, date_trunc('hour', LOCALTIMESTAMP) - (335 - n) * INTERVAL '1 hour' AS ts
  FROM generate_series(0, 335) AS n
) jam;

INSERT INTO tbl_suhu (tanggal, waktu, suhu)
SELECT ts::date, ts::time,
       ROUND((28.5 + 4.0 * SIN(2 * PI() * (jam - 8) / 24) + (r1 - 0.5) * 1.2)::numeric, 2)
FROM seed_jam ORDER BY n;

INSERT INTO tbl_kelembaban (tanggal, waktu, kelembaban)
SELECT ts::date, ts::time,
       ROUND(LEAST(98, 78 - 14 * SIN(2 * PI() * (jam - 8) / 24) + (r2 - 0.5) * 6)::numeric, 2)
FROM seed_jam ORDER BY n;

INSERT INTO tbl_air (tanggal, waktu, air)
SELECT ts::date, ts::time,
       -- umumnya kering; hujan konvektif lebih sering pada sore hari
       ROUND((CASE WHEN r3 < (CASE WHEN jam BETWEEN 13 AND 20 THEN 0.35 ELSE 0.08 END)
                   THEN r4 * 1.5 ELSE 0 END)::numeric, 2)
FROM seed_jam ORDER BY n;

DROP TABLE IF EXISTS seed_jam;
