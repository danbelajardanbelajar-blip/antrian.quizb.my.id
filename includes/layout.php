<?php
declare(strict_types=1);

function kepala(string $judul, string $menu = '', bool $publik = false): void
{
    $u = $publik ? null : pengguna();
    $x = $u && $menu !== 'baru' ? usaha() : null;
    $nav = ['dashboard' => 'Antrean', 'jadwal' => 'Jadwal', 'bagikan' => 'Link dan QR', 'pengaturan' => 'Pengaturan'];
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ($publik): ?><meta name="robots" content="noindex"><?php endif ?>
<title><?= h($judul) ?> · <?= APP_NAMA ?></title>
<link rel="icon" href="assets/ikon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/../assets/app.css') ?>">
<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>" defer></script>
</head>
<body<?= $menu === 'layar' ? ' class="tv"' : '' ?>>
<?php if ($menu === 'layar') { return; }
if ($x): ?>
<header class="atas">
    <a class="merek" href="dashboard.php"><img src="assets/ikon.svg" alt="" width="30" height="30"><span><?= h($x['nama']) ?></span></a>
    <details class="akun">
        <summary><span class="inisial" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($u['nama'], 0, 1))) ?></span><span class="nama"><?= h($u['nama']) ?></span><?= ikon('bawah') ?></summary>
        <div>
            <a href="billing.php">Langganan</a>
            <?php if ($u['is_admin']): ?><a href="admin.php">Panel admin</a><?php endif ?>
            <form method="post" action="logout.php"><?= csrf() ?><button>Keluar</button></form>
        </div>
    </details>
</header>
<nav class="menu" aria-label="Menu utama"><?php foreach ($nav as $f => $n): ?><a href="<?= $f ?>.php"<?= $f === $menu ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endforeach ?></nav>
<?php elseif ($menu !== 'masuk' && $menu !== 'pelanggan'): ?>
<header class="atas garis"><a class="merek" href="index.php"><img src="assets/ikon.svg" alt="" width="30" height="30"><span><?= APP_NAMA ?></span></a>
<?php if ($u): ?><form method="post" action="logout.php"><?= csrf() ?><button class="kecil">Keluar</button></form><?php endif ?></header>
<?php endif ?>
<main<?= $menu === 'masuk' ? ' class="gerbang"' : ($menu === 'pelanggan' ? ' class="pelanggan"' : ($publik || $menu === 'baru' ? ' class="sempit"' : '')) ?>>
<?php
    if ($u && akunDemo($u)): ?>
        <form method="post" action="logout.php" class="pesan info"><?= csrf() ?><span>Ini akun demo berisi data contoh, dan dihapus otomatis setelah <?= JAM_DEMO ?> jam.</span><button class="kecil" name="masuk" value="1">Pakai akun sendiri</button></form>
    <?php endif;
    foreach ($_SESSION['pesan'] ?? [] as [$j, $isi]) {
        echo '<p class="pesan ' . h($j) . '" role="status">' . h($isi) . '</p>';
    }
    unset($_SESSION['pesan']);
}

function kaki(): void { echo '</main></body></html>'; }

/**
 * Bagian yang memperbarui diri: JavaScript meminta alamat halaman ini dengan &bagian=1 dan mengganti isinya.
 * Panggil sebelum kepala(); permintaan bagian dijawab lalu dihentikan di sini.
 */
function bagianHidup(callable $f): void
{
    if (isset($_GET['bagian'])) {
        $f();
        exit;
    }
}
function hidup(int $detik, callable $f, string $kelas = ''): void
{
    echo '<div data-segar="' . $detik . '" class="' . $kelas . '">';
    $f();
    echo '</div><p class="putus" role="status" hidden>Koneksi terputus. Data di layar ini mungkin belum terbaru.</p>';
}

/** Membuka modal; tombolnya memakai data-modal="id". */
function modalBuka(string $id, string $judul): void
{
    ?><dialog class="modal" id="<?= h($id) ?>" aria-labelledby="<?= h($id) ?>-judul">
<div class="modal-atas"><h2 id="<?= h($id) ?>-judul"><?= h($judul) ?></h2><button type="button" class="tutup" data-tutup aria-label="Tutup"><?= ikon('tutup') ?></button></div>
<?php
}
function modalTutup(): void { echo '</dialog>'; }

/** Tempat kosong: ikon, judul, penjelasan, lalu tombol (HTML) bila ada. */
function hampa(string $ikon, string $judul, string $isi, string $tombol = ''): void
{
    echo '<div class="hampa">' . ikon($ikon) . '<strong>' . h($judul) . '</strong><p>' . h($isi) . "</p>$tombol</div>";
}

/** Pilihan layanan; kosong bila usaha tidak mengisinya. */
function pilihLayanan(array $x): void
{
    if ($l = daftarLayanan($x)) {
        echo '<label>Layanan<select name="layanan" required><option value="">Pilih layanan</option>';
        foreach ($l as $n) {
            echo '<option' . (($_POST['layanan'] ?? '') === $n ? ' selected' : '') . '>' . h($n) . '</option>';
        }
        echo '</select></label>';
    }
}
/** Pilihan jam booking untuk satu tanggal. */
function pilihJam(array $slot): void
{
    echo '<fieldset class="lebar"><legend>Jam</legend><div class="jam">';
    foreach ($slot as $s => $sisa) {
        echo '<label><input type="radio" name="jam" value="' . $s . '" required' . ($sisa ? '' : ' disabled') . (($_POST['jam'] ?? '') === $s ? ' checked' : '') . '><span>' . $s . ($sisa ? '' : '<small>Penuh</small>') . '</span></label>';
    }
    echo '</div></fieldset>';
}
function qr(string $isi): string
{
    require_once __DIR__ . '/../vendor/autoload.php';
    return (new chillerlan\QRCode\QRCode(new chillerlan\QRCode\QROptions(['addQuietzone' => true, 'quietzoneSize' => 2])))->render($isi);
}
