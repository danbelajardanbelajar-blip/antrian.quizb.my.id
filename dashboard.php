<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
$x = usaha();
if (dikirim()) {
    $aksi = is_string($_POST['aksi'] ?? null) ? $_POST['aksi'] : '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($aksi === 'jeda') {
            q('UPDATE usaha SET jeda = 1 - jeda WHERE id = ?', [$x['id']]);
        } elseif ($aksi === 'tambah') {
            $a = tambahAntrean($x, ['nama' => teks('nama', 60), 'no_wa' => rapikanWa($_POST['no_wa'] ?? ''), 'layanan' => teks('layanan', 60)], true);
            pesan('sukses', kode($a) . ' untuk ' . $a['nama'] . ' masuk antrean.');
        } elseif ($aksi === 'panggil') {
            panggil($x, (int) ($_POST['loket'] ?? 0), (int) ($_POST['kini'] ?? 0));
        } elseif ($aksi === 'langsung') {
            $isi = dilayani($x);
            $kosong = current(array_filter(range(1, (int) $x['petugas']), fn($l) => !isset($isi[$l])));
            if (!$kosong) {
                throw new DomainException('Semua ' . mb_strtolower($x['sebutan']) . ' sedang melayani. Selesaikan salah satu dulu.');
            }
            panggil($x, $kosong, 0, $id);
        } elseif (in_array($aksi, ['selesai', 'lewat', 'ulang', 'batal', 'kembali'], true) && !ubahStatus($x, $id, $aksi)) {
            throw new DomainException('Nomor itu sudah berubah lebih dulu. Periksa daftar terbaru.');
        }
    } catch (DomainException $e) {
        pesan('gagal', $e->getMessage());
    }
    ke('dashboard.php');
}

function lamanya(string $sejak): string
{
    $m = max(0, intdiv(time() - strtotime($sejak), 60));
    return $m < 1 ? 'baru saja' : ($m < 60 ? "$m menit" : intdiv($m, 60) . ' jam ' . $m % 60 . ' menit');
}
$papan = function () use ($x) {
    $ini = date('Y-m-d');
    $isi = dilayani($x);
    $tunggu = menunggu($x);
    $siap = array_filter($tunggu, fn($a) => !belumWaktunya($a));
    $lewat = semua("SELECT * FROM antrean WHERE usaha_id = ? AND tanggal = ? AND status = 'lewat' ORDER BY selesai DESC", [$x['id'], $ini]);
    $pakai = terpakai((int) $x['id'], $ini);
    $selesai = nilai("SELECT COUNT(*) FROM antrean WHERE usaha_id = ? AND tanggal = ? AND status = 'selesai'", [$x['id'], $ini]);
    if (!$x['pro'] && $pakai >= BATAS_GRATIS): ?>
<div class="pesan awas"><span>Kuota gratis hari ini (<?= BATAS_GRATIS ?> antrean) sudah habis. Pelanggan belum bisa mengambil nomor lagi sampai besok.</span><a class="tombol kecil" href="billing.php">Aktifkan Pro</a></div>
<?php endif ?>
<div class="loket"><?php for ($l = 1; $l <= max([(int) $x['petugas'], ...array_keys($isi)]); $l++): $a = $isi[$l] ?? null ?>
<section class="kartu<?= $a ? ' isi' : '' ?>"><h2><?= h(tempat($x, $l)) ?></h2>
<?php if ($a): ?><p class="nomor"><?= kode($a) ?></p><p class="siapa"><strong><?= h($a['nama']) ?></strong><br><span class="redup"><?= h(implode(' · ', array_filter([$a['layanan'], 'dipanggil ' . (($t = lamanya($a['dipanggil'])) === 'baru saja' ? $t : "$t lalu")]))) ?></span></p>
<form method="post" class="aksi"><?= csrf() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="kecil" name="aksi" value="ulang"><?= ikon('bunyi') ?>Panggil ulang</button><button class="kecil" name="aksi" value="selesai">Selesai</button><button class="kecil" name="aksi" value="lewat">Tidak hadir</button></form>
<?php else: ?><p class="nomor kosong" aria-hidden="true">–</p><p class="siapa redup">Belum melayani siapa pun</p><?php endif ?>
<?php if ($l <= $x['petugas']): ?><form method="post"><?= csrf() ?><input type="hidden" name="loket" value="<?= $l ?>"><input type="hidden" name="kini" value="<?= (int) ($a['id'] ?? 0) ?>"><button class="utama besar lebar-penuh" id="panggil-<?= $l ?>" name="aksi" value="panggil"<?= $siap ? '' : ' disabled' ?>><?= $siap ? 'Panggil berikutnya: ' . kode(reset($siap)) : 'Tidak ada yang menunggu' ?></button></form><?php endif ?>
</section><?php endfor ?></div>
<dl class="ringkas"><div><dt>Menunggu</dt><dd><?= count($siap) ?></dd></div><div><dt>Booking nanti</dt><dd><?= count($tunggu) - count($siap) ?></dd></div><div><dt>Selesai hari ini</dt><dd><?= $selesai ?></dd></div><div><dt>Terpakai hari ini</dt><dd><?= $pakai . ($x['pro'] ? '' : ' dari ' . BATAS_GRATIS) ?></dd></div></dl>
<section class="kartu"><h2>Daftar tunggu</h2>
<?php if (!$tunggu): hampa('orang', 'Belum ada yang menunggu', 'Nomor baru muncul di sini begitu pelanggan mengambilnya.', '<a class="tombol" href="bagikan.php">Buka link dan QR</a>'); else: ?>
<ul class="daftar"><?php foreach ($tunggu as $a): ?><li><span class="kode"><?= kode($a) ?></span><div><strong><?= h($a['nama']) ?></strong><?php if ($a['jam']): ?> <span class="lencana<?= belumWaktunya($a) ? '' : ' ungu' ?>">Booking <?= $a['jam'] ?></span><?php endif ?><br><small class="redup"><?= h(implode(' · ', array_filter([$a['layanan'], $a['jam'] ? '' : 'menunggu ' . lamanya($a['dibuat'])]))) ?></small></div>
<form method="post" class="aksi"><?= csrf() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><?php if ($a['no_wa']): ?><a class="tombol kecil" data-terkirim target="_blank" rel="noopener" href="<?= h(tautanWa($a['no_wa'], pesanWa($x, $a))) ?>"><?= ikon('pesan') ?>Kabari</a><?php endif ?><button class="kecil" name="aksi" value="langsung">Panggil</button><button class="kecil bahaya" name="aksi" value="batal" data-yakin="Batalkan <?= kode($a) ?>? <?= h($a['nama']) ?> akan keluar dari antrean." data-tombol="Batalkan nomor">Batal</button></form></li><?php endforeach ?></ul>
<?php endif ?></section>
<?php if ($lewat): ?><section class="kartu"><h2>Tidak hadir saat dipanggil</h2><ul class="daftar"><?php foreach ($lewat as $a): ?><li><span class="kode redup"><?= kode($a) ?></span><div><strong><?= h($a['nama']) ?></strong><br><small class="redup"><?= h($a['layanan']) ?></small></div><form method="post" class="aksi"><?= csrf() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="kecil" name="aksi" value="kembali">Masukkan lagi</button></form></li><?php endforeach ?></ul></section><?php endif;
};
bagianHidup($papan);
kepala('Antrean', 'dashboard');
$j = jamBuka($x, date('Y-m-d'));
?>
<div class="judul"><div class="tumpuk"><h1>Antrean hari ini</h1><p class="redup"><?= $x['jeda'] ? 'Dijeda: pelanggan belum bisa mengambil nomor' : (sedangBuka($x) ? "Buka sampai $j[1]" : ($j && date('H:i') < $j[0] ? "Buka jam $j[0]" : 'Sedang tutup')) ?></p></div>
<div><form method="post"><?= csrf() ?><button name="aksi" value="jeda"><?= $x['jeda'] ? ikon('lanjut') . 'Buka lagi' : ikon('jeda') . 'Jeda' ?></button></form><a class="tombol" href="layar.php?u=<?= h($x['slug']) ?>" target="_blank"><?= ikon('layar') ?>Layar TV</a><button class="utama" data-modal="tambah"><?= ikon('tambah') ?>Tambah</button></div></div>
<?php hidup(5, $papan);
modalBuka('tambah', 'Tambah ke antrean') ?>
<form method="post" class="isian satu"><?= csrf() ?><input type="hidden" name="aksi" value="tambah">
<label>Nama<input name="nama" required maxlength="60" autocomplete="off"></label><?php pilihLayanan($x) ?>
<label>Nomor WA (boleh kosong)<input name="no_wa" type="tel" inputmode="tel" maxlength="20" autocomplete="off"><small>Untuk mengabari saat gilirannya dekat.</small></label>
<button class="utama">Tambah ke antrean</button></form>
<p class="redup catatan-bawah">Untuk pelanggan yang datang tanpa HP. Booking lewat telepon ditambah dari halaman <a href="jadwal.php">Jadwal</a>.</p>
<?php modalTutup();
kaki();
