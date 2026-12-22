-- Giliran: skema MySQL / MariaDB. Impor sekali.
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    google_id VARCHAR(64) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    avatar VARCHAR(500) NULL,
    is_admin TINYINT NOT NULL DEFAULT 0,
    pro_sampai DATETIME NULL,
    dibuat DATETIME NOT NULL,
    INDEX (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- jam: JSON {"1":["09:00","21:00"],...}, kunci 1 (Senin) sampai 7 (Minggu); hari tanpa kunci berarti tutup.
-- urut: hanya untuk mengunci baris, supaya dua orang tidak mendapat nomor yang sama.
CREATE TABLE usaha (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pemilik_id INT UNSIGNED NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    slug VARCHAR(60) NOT NULL UNIQUE,
    alamat VARCHAR(255) NOT NULL DEFAULT '',
    zona VARCHAR(4) NOT NULL DEFAULT 'WIB',
    sebutan VARCHAR(20) NOT NULL DEFAULT 'Loket',
    petugas INT UNSIGNED NOT NULL DEFAULT 1,
    menit INT UNSIGNED NOT NULL DEFAULT 30,
    layanan TEXT NULL,
    jam TEXT NOT NULL,
    terima_antre TINYINT NOT NULL DEFAULT 1,
    terima_booking TINYINT NOT NULL DEFAULT 1,
    hari_booking INT UNSIGNED NOT NULL DEFAULT 7,
    jeda TINYINT NOT NULL DEFAULT 0,
    urut INT UNSIGNED NOT NULL DEFAULT 0,
    dibuat DATETIME NOT NULL,
    FOREIGN KEY (pemilik_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- jenis: antre, booking. status: menunggu, dipanggil, selesai, lewat (tidak hadir), batal.
-- Semua waktu di tabel ini memakai zona waktu usahanya.
CREATE TABLE antrean (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usaha_id INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    jenis VARCHAR(8) NOT NULL,
    nomor INT UNSIGNED NOT NULL,
    jam VARCHAR(5) NULL,
    nama VARCHAR(60) NOT NULL,
    no_wa VARCHAR(20) NOT NULL DEFAULT '',
    layanan VARCHAR(60) NOT NULL DEFAULT '',
    status VARCHAR(10) NOT NULL DEFAULT 'menunggu',
    loket INT UNSIGNED NULL,
    token VARCHAR(40) NOT NULL UNIQUE,
    ip VARCHAR(16) NOT NULL DEFAULT '',
    dipanggil DATETIME NULL,
    selesai DATETIME NULL,
    dibuat DATETIME NOT NULL,
    UNIQUE (usaha_id, tanggal, jenis, nomor),
    FOREIGN KEY (usaha_id) REFERENCES usaha(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE langganan_bayar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_id VARCHAR(60) NOT NULL UNIQUE,
    paket VARCHAR(20) NOT NULL,
    hari INT NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'UNPAID',
    metode VARCHAR(40) NULL,
    checkout_url VARCHAR(500) NULL,
    dibayar DATETIME NULL,
    dibuat DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
