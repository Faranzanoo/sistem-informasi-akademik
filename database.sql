-- Skema database SIAK (Pemrograman Web II)
-- Aman dijalankan ulang: memakai IF NOT EXISTS dan tidak berisi data/akun asli.
-- Akun login dibuat lewat:  php tools/buat_admin.php buat <username> <email>

CREATE DATABASE IF NOT EXISTS siak CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siak;

CREATE TABLE IF NOT EXISTS m_users (
  id_user       INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,           -- hasil password_hash(), BUKAN password asli
  email         VARCHAR(100) NOT NULL UNIQUE,
  role          ENUM('SuperAdmin','Kurikulum','Guru','Siswa','Orang_Tua','Keuangan') NULL,
  is_active     TINYINT(1)   NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS m_siswa (
  id_siswa            INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_user             INT          NULL,
  nisn                CHAR(10)     NOT NULL UNIQUE,
  nis                 VARCHAR(20)  NULL UNIQUE,
  nama_lengkap        VARCHAR(150) NOT NULL,
  jenis_kelamin       ENUM('L','P') NULL,
  tempat_lahir        VARCHAR(50)  NULL,
  tgl_lahir           DATE         NULL,
  alamat_jalan        TEXT         NULL,
  id_wilayah          CHAR(10)     NULL,
  nama_ayah           VARCHAR(100) NULL,
  nik_ayah            CHAR(16)     NULL,
  nama_ibu            VARCHAR(100) NULL,
  nik_ibu             CHAR(16)     NULL,
  no_hp_ortu          VARCHAR(20)  NULL,
  no_ijazah_smp       VARCHAR(50)  NULL,
  penerima_kps_kip    TINYINT(1)   NULL DEFAULT 0,
  alat_transportasi   ENUM('Jalan Kaki','Motor','Mobil','Angkutan Umum','Jemputan') NULL,
  jarak_ke_sekolah_km DECIMAL(5,2) NULL,
  koordinat_rumah     VARCHAR(100) NULL,
  deleted_at          TIMESTAMP    NULL,          -- soft delete: data "dihapus" hanya ditandai
  KEY idx_siswa_user (id_user),
  KEY idx_siswa_wilayah (id_wilayah),
  CONSTRAINT fk_siswa_user FOREIGN KEY (id_user) REFERENCES m_users (id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS biodata (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_mahasiswa  VARCHAR(100) NOT NULL,
  jenis_kelamin   VARCHAR(10)  NOT NULL,
  nomor_handphone VARCHAR(15)  NOT NULL,
  alamat          TEXT         NOT NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ===== Tabel akademik =====
CREATE TABLE IF NOT EXISTS m_pegawai (
  id_pegawai          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_user             INT          NULL,
  nip                 VARCHAR(20)  NULL UNIQUE,
  nuptk               CHAR(16)     NULL UNIQUE,
  nik                 CHAR(16)     NOT NULL UNIQUE,
  nama_lengkap        VARCHAR(150) NOT NULL,
  jenis_kelamin       ENUM('L','P') NULL,
  tgl_lahir           DATE         NULL,
  id_wilayah          CHAR(10)     NULL,
  no_hp               VARCHAR(20)  NULL,
  npwp                VARCHAR(20)  NULL,
  pendidikan_terakhir ENUM('D3','S1','S2','S3') NULL,
  tmt_pangkat         DATE         NULL,
  status_sertifikasi  TINYINT(1)   NULL DEFAULT 0,
  KEY idx_pegawai_user (id_user),
  KEY idx_pegawai_wilayah (id_wilayah),
  CONSTRAINT fk_pegawai_user FOREIGN KEY (id_user) REFERENCES m_users (id_user)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS m_tahun_ajaran (
  id_tahun   INT         NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_tahun VARCHAR(10) NOT NULL,
  semester   ENUM('Ganjil','Genap') NULL,
  is_active  TINYINT(1)  NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS m_kelas (
  id_kelas      INT         NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_kelas    VARCHAR(50) NOT NULL,
  tingkat       INT         NULL,
  id_wali_kelas INT         NULL,
  id_tahun      INT         NULL,
  KEY idx_kelas_wali (id_wali_kelas),
  KEY idx_kelas_tahun (id_tahun),
  CONSTRAINT fk_kelas_wali  FOREIGN KEY (id_wali_kelas) REFERENCES m_pegawai (id_pegawai),
  CONSTRAINT fk_kelas_tahun FOREIGN KEY (id_tahun) REFERENCES m_tahun_ajaran (id_tahun)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS m_mapel (
  id_mapel       INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode_mapel     VARCHAR(10)  NULL UNIQUE,
  nama_mapel     VARCHAR(100) NOT NULL,
  kelompok_mapel ENUM('Nasional','Kewilayahan','Peminatan','Kejuruan') NULL,
  kkm            INT          NULL DEFAULT 75,
  is_praktek     TINYINT(1)   NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS t_jadwal (
  id_jadwal   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_kelas    INT NULL,
  id_mapel    INT NULL,
  id_guru     INT NULL,
  hari        ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NULL,
  jam_mulai   TIME NULL,
  jam_selesai TIME NULL,
  KEY idx_jadwal_kelas (id_kelas),
  KEY idx_jadwal_mapel (id_mapel),
  KEY idx_jadwal_guru (id_guru),
  CONSTRAINT fk_jadwal_kelas FOREIGN KEY (id_kelas) REFERENCES m_kelas (id_kelas),
  CONSTRAINT fk_jadwal_mapel FOREIGN KEY (id_mapel) REFERENCES m_mapel (id_mapel),
  CONSTRAINT fk_jadwal_guru  FOREIGN KEY (id_guru)  REFERENCES m_pegawai (id_pegawai)
) ENGINE=InnoDB;

-- Catatan: kolom lain pada t_registrasi_kelas milik Anda tidak dipakai aplikasi ini.
CREATE TABLE IF NOT EXISTS t_registrasi_kelas (
  id_reg   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_siswa INT NULL,
  id_kelas INT NULL,
  id_tahun INT NULL,
  KEY idx_reg_siswa (id_siswa),
  KEY idx_reg_kelas (id_kelas),
  KEY idx_reg_tahun (id_tahun),
  CONSTRAINT fk_reg_siswa FOREIGN KEY (id_siswa) REFERENCES m_siswa (id_siswa),
  CONSTRAINT fk_reg_kelas FOREIGN KEY (id_kelas) REFERENCES m_kelas (id_kelas),
  CONSTRAINT fk_reg_tahun FOREIGN KEY (id_tahun) REFERENCES m_tahun_ajaran (id_tahun)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS t_nilai (
  id_nilai    BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_reg      INT NULL,
  id_mapel    INT NULL,
  nilai_tugas DECIMAL(5,2) NULL,
  nilai_uts   DECIMAL(5,2) NULL,
  nilai_uas   DECIMAL(5,2) NULL,
  nilai_akhir DECIMAL(5,2) NULL,
  predikat    CHAR(1) NULL,
  KEY idx_nilai_reg (id_reg),
  KEY idx_nilai_mapel (id_mapel),
  CONSTRAINT fk_nilai_reg   FOREIGN KEY (id_reg)   REFERENCES t_registrasi_kelas (id_reg),
  CONSTRAINT fk_nilai_mapel FOREIGN KEY (id_mapel) REFERENCES m_mapel (id_mapel)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS t_absensi (
  id_absensi   BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_siswa     INT NULL,
  id_jadwal    INT NULL,
  tanggal      DATE NULL,
  status_hadir ENUM('Hadir','Sakit','Izin','Alpa','Terlambat') NULL,
  keterangan   TEXT NULL,
  KEY idx_absensi_siswa (id_siswa),
  KEY idx_absensi_jadwal (id_jadwal),
  CONSTRAINT fk_absensi_siswa  FOREIGN KEY (id_siswa)  REFERENCES m_siswa (id_siswa),
  CONSTRAINT fk_absensi_jadwal FOREIGN KEY (id_jadwal) REFERENCES t_jadwal (id_jadwal)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS t_pembayaran_spp (
  id_bayar     INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_siswa     INT NULL,
  bulan_spp    INT NULL,
  tahun_spp    INT NULL,
  jumlah_bayar DECIMAL(15,2) NULL,
  tgl_bayar    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  metode       ENUM('Cash','Transfer') NULL,
  KEY idx_spp_siswa (id_siswa),
  CONSTRAINT fk_spp_siswa FOREIGN KEY (id_siswa) REFERENCES m_siswa (id_siswa)
) ENGINE=InnoDB;

-- Pencatatan login gagal (pembatasan brute force)
CREATE TABLE IF NOT EXISTS login_attempts (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip       VARCHAR(45)  NOT NULL,
  username VARCHAR(50)  NOT NULL,
  waktu    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_waktu (ip, waktu)
) ENGINE=InnoDB;
