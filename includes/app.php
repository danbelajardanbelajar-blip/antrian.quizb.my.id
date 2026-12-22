<?php
// Titik masuk bersama: konfigurasi, database, sesi, dan fungsi umum.
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

const APP_NAMA = 'Giliran';
const BATAS_GRATIS = 10; // antrean dan booking per hari
const JAM_DEMO = 24;
const PAKET = [
    'bulanan' => ['nama' => 'Pro Bulanan', 'harga' => 15000, 'hari' => 30],
];
const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
    'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const ZONA = ['WIB' => 'Asia/Jakarta', 'WITA' => 'Asia/Makassar', 'WIT' => 'Asia/Jayapura'];
const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

function env(string $k, string $bawaan = ''): string
{
    static $env = null;
    if ($env === null) {
        $env = [];
        $berkas = __DIR__ . '/../.env';
        foreach (is_file($berkas) ? file($berkas, FILE_IGNORE_NEW_LINES) : [] as $baris) {
            $baris = trim($baris);
            if ($baris === '' || $baris[0] === '#' || !str_contains($baris, '=')) {
                continue;
            }
            [$n, $v] = explode('=', $baris, 2);
            $env[trim($n)] = trim(trim($v), "\"'");
        }
    }
    $v = getenv($k);
    if ($v === false) {
        $v = $env[$k] ?? '';
    }
    return $v === '' ? $bawaan : $v;
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e . "\n");
        exit(1);
    }
    berhenti(500, 'Terjadi gangguan. Silakan coba lagi sebentar lagi.');
});

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $opsi = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (env('DB_DRIVER', 'mysql') === 'sqlite') {
        $berkas = env('DB_SQLITE', __DIR__ . '/../data/antrian.sqlite');
        $pdo = new PDO('sqlite:' . $berkas, null, null, $opsi);
        $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
        if (!$pdo->query("SELECT 1 FROM sqlite_master WHERE name = 'users'")->fetch()) {
            $pdo->exec(skemaSqlite());
        }
    } else {
        $pdo = new PDO('mysql:host=' . env('DB_HOST', 'localhost') . ';dbname=' . env('DB_NAME') . ';charset=utf8mb4',
            env('DB_USER'), env('DB_PASS'), $opsi + [PDO::MYSQL_ATTR_FOUND_ROWS => true]);
    }
    return $pdo;
}

/** Skema MySQL adalah sumber tunggal; ini menerjemahkannya untuk percobaan lokal. */
function skemaSqlite(): string
{
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    return preg_replace([
        '/INT UNSIGNED AUTO_INCREMENT PRIMARY KEY/', '/\) ENGINE=[^;]+;/', '/\n\s+INDEX \([^)]*\),?/',
        '/INT UNSIGNED/', '/,(\s*)\);/',
    ], ['INTEGER PRIMARY KEY AUTOINCREMENT', ');', '', 'INTEGER', '$1);'], $sql);
}

function q(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s;
}
function baris(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function semua(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function nilai(string $sql, array $p = []): mixed { return q($sql, $p)->fetchColumn(); }

function transaksi(callable $f): mixed
{
    db()->beginTransaction();
    try {
        $hasil = $f();
        db()->commit();
        return $hasil;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

// ---------- Tampilan ----------
function h(mixed $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rp(int|string|null $n): string
{
    $n = (int) $n;
    return ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.');
}
function tgl(?string $d): string
{
    if (!$d) {
        return '-';
    }
    $t = strtotime($d);
    return (int) date('j', $t) . ' ' . BULAN[(int) date('n', $t)] . ' ' . date('Y', $t);
}
/** "Selasa, 22 Desember" */
function hariTgl(string $d): string
{
    $t = strtotime($d);
    return HARI[(int) date('N', $t)] . ', ' . (int) date('j', $t) . ' ' . BULAN[(int) date('n', $t)];
}
/** Ikon garis 24x24; hiasan saja, jadi disembunyikan dari pembaca layar. */
function ikon(string $nama): string
{
    static $gambar = [
        'bawah' => '<path d="m6 9 6 6 6-6"/>', 'kiri' => '<path d="m15 18-6-6 6-6"/>', 'kanan' => '<path d="m9 18 6-6-6-6"/>',
        'tambah' => '<path d="M12 5v14M5 12h14"/>', 'tutup' => '<path d="M6 6l12 12M18 6 6 18"/>', 'cek' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'unduh' => '<path d="M12 4v11m-5-5 5 5 5-5M4 20h16"/>',
        'pesan' => '<path d="M20.5 11.5a8 8 0 0 1-11.7 7.1L4 20l1.4-4.6A8 8 0 1 1 20.5 11.5Z"/>',
        'cetak' => '<path d="M7 9V4h10v5M7 17H4v-7h16v7h-3M7 14h10v6H7z"/>',
        'orang' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.5 2.5-6 6-6s6 2.5 6 6M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5c2 .8 3 2.8 3 5.5"/>',
        'layar' => '<path d="M3 5h18v11H3zM8 20h8M12 16v4"/>', 'kalender' => '<path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4"/>',
        'jam' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/>', 'bunyi' => '<path d="M4 10v4h3l5 4V6l-5 4zM16 9a4 4 0 0 1 0 6M18.5 6.500a8 8 0 0 1 0 11"/>',
        'tiket' => '<path d="M4 6h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4zM14 6v2M14 11v2M14 16v2"/>',
        'jeda' => '<path d="M9 6v12M15 6v12"/>', 'lanjut' => '<path d="M8 5.500v13l10-6.500z"/>', 'buku' => '<path d="M5 4h14v16H5zM9 4v16M12.500 9H16M12.500 13H16"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . $gambar[$nama] . '</svg>';
}
function url(string $jalur): string { return rtrim(env('APP_URL', 'http://localhost:8089'), '/') . '/' . $jalur; }
/** Waktu akun dan langganan, selalu WIB. Jam antrean memakai date(), yang mengikuti zona usaha (lihat muatUsaha). */
function sekarang(int $geser = 0): string
{
    return (new DateTime('@' . (time() + $geser)))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('Y-m-d H:i:s');
}
function token(): string { return bin2hex(random_bytes(16)); }

function berhenti(int $kode, string $pesan): never
{
    http_response_code($kode);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . APP_NAMA . '</title><link rel="icon" href="assets/ikon.svg" type="image/svg+xml"><link rel="stylesheet" href="assets/app.css?v=' . filemtime(__DIR__ . '/../assets/app.css') . '"></head>'
        . '<body><main class="gerbang"><section class="kartu"><img src="assets/ikon.svg" alt="" width="52" height="52"><h1>' . h($pesan)
        . '</h1><p class="antar">Kode ' . $kode . '</p><a class="tombol utama" href="index.php">Kembali ke halaman utama</a></section></main></body></html>';
    exit;
}

// ---------- Masukan ----------
function bacaTanggal(mixed $s): ?string
{
    $d = is_string($s) ? DateTime::createFromFormat('!Y-m-d', $s) : false;
    return $d && $d->format('Y-m-d') === $s && $s >= '2000-01-01' ? $s : null;
}
function teks(string $k, int $maks): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $maks) : '';
}
/** 0812…, 812…, +62 812… menjadi 62812…; kosong bila tidak sah. */
function rapikanWa(mixed $s): string
{
    $n = preg_replace('/\D/', '', (string) $s);
    if (str_starts_with($n, '0')) {
        $n = '62' . substr($n, 1);
    } elseif (str_starts_with($n, '8')) {
        $n = '62' . $n;
    }
    return preg_match('/^62\d{8,13}$/', $n) ? $n : '';
}
function tautanWa(string $nomor, string $pesan): string
{
    return 'https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan);
}

// ---------- Sesi dan keamanan ----------
if (PHP_SAPI !== 'cli') {
    $https = str_starts_with(env('APP_URL'), 'https://');
    session_name('giliran');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => '/']);
    session_start();
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://*.googleusercontent.com; frame-ancestors 'none'; base-uri 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
/** True untuk POST yang sah; POST dengan token salah dihentikan. */
function dikirim(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        berhenti(403, 'Halaman sudah kedaluwarsa. Muat ulang lalu coba lagi.');
    }
    return true;
}
function pesan(string $jenis, string $isi): void { $_SESSION['pesan'][] = [$jenis, $isi]; }
function ke(string $jalur): never
{
    header('Location: ' . $jalur);
    exit;
}

function mulaiSesi(int $uid): never
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => $uid];
    ke('dashboard.php');
}

function pengguna(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : baris('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
    }
    return $u;
}
/** Akun demo ditandai di google_id; id Google asli selalu berupa angka. */
function akunDemo(array $u): bool { return str_starts_with($u['google_id'] ?? '', 'demo-'); }
function tolakDemo(array $u, string $kembali): void
{
    if (akunDemo($u)) {
        pesan('gagal', 'Fitur ini tidak tersedia di akun demo. Masuk dengan Google untuk memakainya.');
        ke($kembali);
    }
}
function wajibMasuk(): array { return pengguna() ?? ke('login.php'); }

function proAktif(array $u): bool { return ($u['pro_sampai'] ?? '') > sekarang(); }

/** Satu usaha beserta status paket pemiliknya. Zona waktu PHP ikut disetel ke zona usaha. */
function muatUsaha(string $kolom, int|string $nilai): ?array
{
    $x = baris("SELECT s.*, p.pro_sampai FROM usaha s JOIN users p ON p.id = s.pemilik_id WHERE s.$kolom = ?", [$nilai]);
    if ($x) {
        date_default_timezone_set(ZONA[$x['zona']] ?? 'Asia/Jakarta');
        $x['pro'] = proAktif($x);
    }
    return $x;
}
function usaha(): array
{
    static $x = null;
    return $x ??= muatUsaha('pemilik_id', wajibMasuk()['id']) ?? ke('pengaturan.php');
}
function tautanUsaha(array $x): string { return url('?' . $x['slug']); }
