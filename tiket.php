<?php
// Tiket pelanggan. Token di alamat adalah kuncinya.
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
$t = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
$ambil = fn() => baris('SELECT * FROM antrean WHERE token = ?', [$t]) ?? berhenti(404, 'Tiket ini tidak ditemukan.');
$a = $ambil();
$x = muatUsaha('id', $a['usaha_id']);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!ubahStatus($x, (int) $a['id'], 'batal')) {
        pesan('gagal', 'Nomor ini sudah tidak bisa dibatalkan.');
    }
    ke('tiket.php?t=' . $t);
}
$isi = function () use ($x, $a) {
    $ini = date('Y-m-d');
    $kode = kode($a);
    $s = $a['status'];
    $basi = $s === 'menunggu' && $a['tanggal'] < $ini;
    $nanti = $s === 'menunggu' && $a['jenis'] === 'booking' && ($a['tanggal'] > $ini || $a['jam'] > date('H:i'));
    ?><section class="tiket <?= $s ?>" data-status="<?= $s ?>" data-panggilan="<?= $s === 'dipanggil' ? h($a['id'] . '|' . $a['dipanggil']) : '' ?>" data-judul="<?= h($s === 'dipanggil' ? "Giliran Anda, $kode" : $kode) ?>">
<div class="tiket-atas"><p><?= h($x['nama']) ?></p><p class="nomor"><?= $kode ?></p><p><?= h(implode(' · ', array_filter([$a['nama'], $a['layanan']]))) ?></p></div>
<div class="tiket-bawah"><?php if ($s === 'dipanggil'): ?><h1>Giliran Anda</h1><p>Silakan ke <strong><?= h(tempat($x, $a['loket'])) ?></strong> sekarang.</p>
<?php elseif ($s === 'selesai'): ?><h1>Selesai</h1><p>Terima kasih sudah datang.</p>
<?php elseif ($s === 'lewat'): ?><h1>Nomor Anda sudah dipanggil</h1><p>Anda belum hadir saat dipanggil. Temui petugas supaya dimasukkan lagi.</p>
<?php elseif ($s === 'batal'): ?><h1>Dibatalkan</h1><p>Nomor ini sudah tidak berlaku.</p>
<?php elseif ($basi): ?><h1>Sudah lewat</h1><p>Nomor ini untuk <?= hariTgl($a['tanggal']) ?>.</p>
<?php elseif ($nanti): ?><h1><?= $a['tanggal'] === $ini ? 'Hari ini' : hariTgl($a['tanggal']) ?>, jam <?= $a['jam'] ?></h1><p>Datanglah sebelum jam <?= $a['jam'] ?>. Booking didahulukan begitu jamnya tiba.</p>
<?php else: [$depan, $menit] = perkiraan($x, $a) ?><h1><?= $depan ? "$depan orang di depan Anda" : 'Anda berikutnya' ?></h1><p><?= $menit ? "Perkiraan $menit menit lagi, bisa lebih cepat atau lambat." : 'Mohon bersiap di dekat tempat layanan.' ?></p>
<?php endif ?></div></section><?php
};
bagianHidup($isi);
kepala('Nomor ' . kode($a), 'pelanggan', true);
$aktif = in_array($a['status'], ['menunggu', 'dipanggil'], true) && $a['tanggal'] >= date('Y-m-d');
hidup(6, $isi);
if ($aktif): ?><div class="tiket-aksi"><button data-bunyi><?= ikon('bunyi') ?>Bunyikan saat dipanggil</button><p class="redup">Biarkan halaman ini terbuka supaya bisa berbunyi. Kalau tertutup, pindai lagi QR-nya dari HP ini.</p>
<?php if ($a['status'] === 'menunggu'): ?><form method="post"><button class="kecil bahaya" data-yakin="Batalkan nomor Anda? Kalau berubah pikiran, Anda harus mengambil nomor baru." data-tombol="Batalkan nomor">Batalkan nomor</button></form><?php endif ?></div>
<?php else: ?><p class="luar"><a class="tombol" href="u.php?k=<?= h($x['slug']) ?>">Ambil nomor baru</a></p><?php endif;
kaki();
