-- Skema database Physics Monitoring (Lab. Oseanografi Fisis & Sains Atmosfir)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_user (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_useradmin (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_useradmin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_suhu (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tanggal DATE  NOT NULL,
  waktu   TIME  NOT NULL,
  suhu    DECIMAL(5,2) NOT NULL COMMENT 'derajat Celcius',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_kelembaban (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tanggal    DATE  NOT NULL,
  waktu      TIME  NOT NULL,
  kelembaban DECIMAL(5,2) NOT NULL COMMENT 'persen RH',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_air (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tanggal DATE  NOT NULL,
  waktu   TIME  NOT NULL,
  air     DECIMAL(6,2) NOT NULL COMMENT 'ketinggian air (cm)',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
