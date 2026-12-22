<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
$x = usaha();
$link = tautanUsaha($x);
$bisa = $x['terima_antre'] && $x['terima_booking'] ? 'mengambil nomor antrean atau booking' : ($x['terima_booking'] ? 'booking jam' : 'mengambil nomor antrean');
kepala('Link dan QR', 'bagikan');
?>
<div class="judul"><h1>Link dan QR</h1><div><button data-cetak><?= ikon('cetak') ?>Cetak poster</button></div></div>
<div class="bagi"><section class="kartu poster"><p class="nama-usaha"><?= h($x['nama']) ?></p><h2><?= $x['terima_antre'] ? 'Ambil nomor antrean di sini' : 'Booking di sini' ?></h2><img src="<?= qr($link) ?>" alt="QR menuju <?= h($link) ?>" width="280" height="280"><p>Arahkan kamera HP ke kode ini.<br>Tidak perlu memasang aplikasi.</p><p class="alamat-link"><?= h(preg_replace('#^https?://#', '', $link)) ?></p></section>
<div class="tanpa-cetak"><section class="kartu"><h2>Link untuk pelanggan</h2><p class="redup">Kirim lewat WhatsApp atau pasang di bio Instagram. Pelanggan bisa <?= $bisa ?>.</p><div class="salin"><input readonly value="<?= h($link) ?>" aria-label="Link pelanggan"><button data-salin>Salin</button></div><a class="tombol kecil" href="<?= h($link) ?>" target="_blank">Lihat sebagai pelanggan</a></section>
<section class="kartu"><h2>Layar antrean</h2><p class="redup">Buka alamat ini di browser TV atau tablet, lalu tekan "Mulai" supaya panggilannya berbunyi. Tidak perlu masuk akun.</p><div class="salin"><input readonly value="<?= h(url('layar.php?u=' . $x['slug'])) ?>" aria-label="Link layar antrean"><button data-salin>Salin</button></div><a class="tombol kecil" href="layar.php?u=<?= h($x['slug']) ?>" target="_blank"><?= ikon('layar') ?>Buka layar</a></section></div></div>
<?php kaki();
