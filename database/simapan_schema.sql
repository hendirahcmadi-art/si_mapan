-- =====================================================
-- SI MAPAN - Kabupaten Karimun
-- Jalankan di phpMyAdmin > tab SQL
-- =====================================================

CREATE DATABASE IF NOT EXISTS simapan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE simapan;

-- -----------------------------------------------------
-- Kecamatan
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS kecamatan (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama  VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kecamatan_nama (nama)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Kelurahan / Desa
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS kelurahan (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kecamatan_id  INT UNSIGNED NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kelurahan_per_kecamatan (kecamatan_id, nama),
  CONSTRAINT fk_kelurahan_kecamatan
    FOREIGN KEY (kecamatan_id) REFERENCES kecamatan (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Users (admin & operator). kelurahan_id NULL untuk admin
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(30)  NOT NULL,
  password      VARCHAR(255) NOT NULL,
  role          ENUM('admin','operator') NOT NULL DEFAULT 'operator',
  kelurahan_id  INT UNSIGNED NULL,
  status        ENUM('pending','aktif','nonaktif') NOT NULL DEFAULT 'pending',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_kelurahan (kelurahan_id),
  CONSTRAINT fk_users_kelurahan
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Pendataan rumah
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS pendataan (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kelurahan_id      INT UNSIGNED NOT NULL,
  user_id           INT UNSIGNED NULL,

  nama_pemohon      VARCHAR(100) NOT NULL,
  jenis_kelamin     ENUM('L','P') NOT NULL,
  no_kk             CHAR(16) NOT NULL,
  no_ktp            CHAR(16) NOT NULL,
  alamat            TEXT NOT NULL,
  no_hp             VARCHAR(20) NOT NULL,

  status_tanah      ENUM('milik_sendiri','tanah_adat','sewa','menumpang') NOT NULL,
  kondisi_atap      ENUM('baik','rusak_ringan','rusak_berat') NOT NULL,
  kondisi_dinding   ENUM('tembok_layak','papan_semi_permanen','papan_rusak_belum_diplester','lainnya') NOT NULL,
  dinding_lainnya   VARCHAR(150) NULL,
  kondisi_lantai    ENUM('semen','keramik','lainnya') NOT NULL,

  latitude          DECIMAL(10,7) NULL,
  longitude         DECIMAL(10,7) NULL,

  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  UNIQUE KEY uq_pendataan_ktp (no_ktp),
  KEY idx_pendataan_kelurahan (kelurahan_id),
  KEY idx_pendataan_user (user_id),
  CONSTRAINT fk_pendataan_kelurahan
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_pendataan_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Foto rumah (5 posisi per pendataan)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS foto_rumah (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendataan_id   INT UNSIGNED NOT NULL,
  posisi         ENUM('depan','belakang','kanan','kiri','dalam') NOT NULL,
  nama_file      VARCHAR(150) NOT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_foto_posisi (pendataan_id, posisi),
  CONSTRAINT fk_foto_pendataan
    FOREIGN KEY (pendataan_id) REFERENCES pendataan (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- AKUN ADMIN
-- Username: admin | Password: admin123 (segera ganti setelah login)
-- -----------------------------------------------------
INSERT INTO users (nama, username, password, role, kelurahan_id, status)
VALUES ('Administrator', 'admin', '$2y$10$eWvTZiD1eGOAvYBRmmqC0.SnaLIxwyFLE.oYHPA.oeukFrLq47pp.', 'admin', NULL, 'aktif');