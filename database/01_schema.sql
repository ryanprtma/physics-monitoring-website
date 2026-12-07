-- Skema database Physics Monitoring (Lab. Oseanografi Fisis & Sains Atmosfir) — PostgreSQL
-- Aman dijalankan berulang (IF NOT EXISTS).

CREATE TABLE IF NOT EXISTS tbl_user (
  id       SERIAL PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS tbl_useradmin (
  id       SERIAL PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS tbl_suhu (
  id      SERIAL PRIMARY KEY,
  tanggal DATE NOT NULL,
  waktu   TIME NOT NULL,
  suhu    NUMERIC(5,2) NOT NULL
);
COMMENT ON COLUMN tbl_suhu.suhu IS 'derajat Celcius';

CREATE TABLE IF NOT EXISTS tbl_kelembaban (
  id         SERIAL PRIMARY KEY,
  tanggal    DATE NOT NULL,
  waktu      TIME NOT NULL,
  kelembaban NUMERIC(5,2) NOT NULL
);
COMMENT ON COLUMN tbl_kelembaban.kelembaban IS 'persen RH';

CREATE TABLE IF NOT EXISTS tbl_air (
  id      SERIAL PRIMARY KEY,
  tanggal DATE NOT NULL,
  waktu   TIME NOT NULL,
  air     NUMERIC(6,2) NOT NULL
);
COMMENT ON COLUMN tbl_air.air IS 'ketinggian air hujan (cm)';

-- Satu pembacaan per waktu: dipakai worker untuk insert idempotent (ON CONFLICT DO NOTHING).
CREATE UNIQUE INDEX IF NOT EXISTS uq_suhu_waktu       ON tbl_suhu (tanggal, waktu);
CREATE UNIQUE INDEX IF NOT EXISTS uq_kelembaban_waktu ON tbl_kelembaban (tanggal, waktu);
CREATE UNIQUE INDEX IF NOT EXISTS uq_air_waktu        ON tbl_air (tanggal, waktu);
