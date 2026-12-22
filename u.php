<?php
// Halaman pelanggan: ambil nomor atau booking, tanpa akun.
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
$slug = is_string($_GET['k'] ?? null) ? $_GET['k'] : '';
$x = muatUsaha('slug', $slug) ?? berhenti(404, 'Usaha ini tidak ditemukan. Periksa lagi linknya.');
$alamat = 'u.php?k=' . $x['slug'];
$booking = $x['terima_booking'] && (isset($_GET['tgl']) || !$x['terima_antre']);
$tgl = bacaTanggal($_GET['tgl'] ?? '');
if ($booking) {
    $tanggal = array_values(array_filter(tanggalBooking($x), fn($t) => jamBuka($x, $t) && !kuotaHabis($x, $t) && array_filter(slotBooking($x, $t))));
    $tgl = in_array($tgl, $tanggal, true) ? $tgl : ($tanggal[0] ?? null);
}
// Tiket terakhir dari HP ini, supaya halaman yang tertutup bisa dibuka lagi.
$kuki = 'tiket_' . $x['id'];
$punya = is_string($_COOKIE[$kuki] ?? null) ? baris("SELECT * FROM antrean WHERE token = ? AND usaha_id = ? AND tanggal >= ? AND status IN ('menunggu','dipanggil')", [$_COOKIE[$kuki], $x['id'], date('Y-m-d')]) : null;
$gagal = '';
// Tanpa token CSRF: tidak ada akun yang bisa disalahgunakan, dan halaman ini sering terbuka lama di HP pelanggan.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $isi = ['nama' => teks('nama', 60), 'no_wa' => rapikanWa($_POST['no_wa'] ?? ''), 'layanan' => teks('layanan', 60)];
    if ($booking) {
        $isi += ['tanggal' => (string) $tgl, 'jam' => teks('jam', 5)];
    }
    // Tombol tertekan dua kali: buka tiket yang sudah ada.
    if ($punya && $punya['nama'] === $isi['nama'] && $punya['jam'] === ($isi['jam'] ?? null) && $punya['tanggal'] === ($isi['tanggal'] ?? date('Y-m-d'))) {
        ke('tiket.php?t=' . $punya['token']);
    }
    try {
        if ($booking && ($_GET['tgl'] ?? $tgl) !== $tgl) {
            throw new DomainException('Tanggal itu sudah penuh. Pilih tanggal lain.');
        }
        $a = tambahAntrean($x, $isi, false, substr(hash('sha256', $x['id'] . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16));
        setcookie($kuki, $a['token'], ['expires' => strtotime($a['tanggal'] . ' +1 day'), 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => str_starts_with(env('APP_URL'), 'https://')]);
        ke('tiket.php?t=' . $a['token']);
    } catch (DomainException $e) {
        $gagal = $e->getMessage();
    }
}
$info = function () use ($x) {
    $isi = dilayani($x);
    [$depan, $menit] = perkiraan($x);
    ?><dl class="kondisi"><div><dt>Sedang dilayani</dt><dd><?= $isi ? implode(', ', array_map('kode', $isi)) : '–' ?></dd></div><div><dt>Menunggu</dt><dd><?= $depan ?> orang</dd></div><div><dt>Perkiraan tunggu</dt><dd><?= $menit ? "± $menit menit" : 'Langsung' ?></dd></div></dl><?php
};
bagianHidup($info);
$alasan = $booking ? '' : alasanTutup($x);
$j = jamBuka($x, date('Y-m-d'));
kepala($x['nama'], 'pelanggan', true);
?>
<header class="usaha"><h1><?= h($x['nama']) ?></h1><p><?php if ($x['alamat']): ?><?= h($x['alamat']) ?><br><?php endif ?><?= $j ? "Hari ini buka $j[0] sampai $j[1]" : 'Hari ini libur' ?></p></header>
<?php if ($punya): ?><div class="pesan info"><span>Nomor Anda <strong><?= kode($punya) ?></strong> masih aktif<?= $punya['jam'] ? ', ' . hariTgl($punya['tanggal']) . ' jam ' . $punya['jam'] : '' ?>.</span><a class="tombol kecil utama" href="tiket.php?t=<?= $punya['token'] ?>">Lihat nomor saya</a></div><?php endif ?>
<?php if ($x['terima_antre'] && $x['terima_booking']): ?><nav class="pilih-cara" aria-label="Pilihan"><a href="<?= $alamat ?>"<?= $booking ? '' : ' aria-current="page"' ?>>Antre sekarang</a><a href="<?= $alamat ?>&amp;tgl="<?= $booking ? ' aria-current="page"' : '' ?>>Booking jam</a></nav><?php endif ?>
<section class="kartu">
<?php if ($gagal): ?><p class="pesan gagal" role="alert"><?= h($gagal) ?></p><?php endif ?>
<?php if ($booking && !$tgl): hampa('kalender', 'Belum ada jam kosong', 'Semua jam yang dibuka sudah terisi. Coba lagi besok, atau hubungi langsung.');
elseif ($booking): ?>
<div class="tanggal" role="group" aria-label="Tanggal"><?php foreach ($tanggal as $t): ?><a href="<?= $alamat ?>&amp;tgl=<?= $t ?>"<?= $t === $tgl ? ' aria-current="date"' : '' ?>><?= $t === date('Y-m-d') ? 'Hari ini' : HARI[(int) date('N', strtotime($t))] ?><strong><?= (int) substr($t, 8) ?></strong><?= mb_substr(BULAN[(int) substr($t, 5, 2)], 0, 3) ?></a><?php endforeach ?></div>
<form method="post" action="<?= $alamat ?>&amp;tgl=<?= $tgl ?>" class="isian satu" data-sekali><?php pilihJam(slotBooking($x, $tgl)); pilihLayanan($x) ?>
<label>Nama<input name="nama" required maxlength="60" autocomplete="name" value="<?= h(teks('nama', 60)) ?>"></label>
<label>Nomor WhatsApp<input name="no_wa" type="tel" inputmode="tel" required maxlength="20" autocomplete="tel" placeholder="0812 3456 7890" value="<?= h(teks('no_wa', 20)) ?>"><small>Hanya dilihat oleh <?= h($x['nama']) ?>.</small></label>
<button class="utama besar">Booking <?= hariTgl($tgl) ?></button></form>
<?php elseif ($alasan !== ''): hampa('jam', $alasan, $x['terima_booking'] ? 'Anda tetap bisa booking jam untuk nanti.' : ($j && date('H:i') < $j[0] ? "Nomor bisa diambil mulai jam $j[0]." : 'Silakan datang lagi saat jam buka.'), $x['terima_booking'] ? '<a class="tombol utama" href="' . $alamat . '&amp;tgl=">Booking jam</a>' : '');
else: hidup(15, $info) ?>
<form method="post" action="<?= $alamat ?>" class="isian satu" data-sekali><label>Nama<input name="nama" required maxlength="60" autocomplete="name" value="<?= h(teks('nama', 60)) ?>"></label><?php pilihLayanan($x) ?>
<label>Nomor WhatsApp (boleh kosong)<input name="no_wa" type="tel" inputmode="tel" maxlength="20" autocomplete="tel" value="<?= h(teks('no_wa', 20)) ?>"><small>Supaya petugas bisa mengabari saat giliran Anda dekat.</small></label>
<button class="utama besar">Ambil nomor</button></form>
<?php endif ?></section>
<p class="luar"><a href="privasi.php">Privasi</a> · Dibuat dengan <a href="index.php"><?= APP_NAMA ?></a></p>
<?php kaki();
