<?php
require __DIR__ . '/includes/app.php';
// Alamat pendek pelanggan: domain/?nama-usaha
$slug = (string) array_key_first($_GET);
if ($slug !== '' && $_GET[$slug] === '' && preg_match('/^[a-z0-9-]{3,60}$/', $slug)) {
    ke('u.php?k=' . $slug);
}
$masuk = pengguna() !== null;
$tujuan = $masuk ? 'dashboard.php' : 'login.php';
$wa = rapikanWa(env('KONTAK_WA'));
$p = PAKET['bulanan'];
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Giliran: antrean dan booking untuk usaha kecil</title>
<meta name="description" content="Pelanggan mengambil nomor antrean atau booking jam dari HP tanpa memasang aplikasi. Untuk barbershop, klinik, bengkel, dan salon. Gratis sampai <?= BATAS_GRATIS ?> antrean per hari.">
<link rel="icon" href="assets/ikon.svg" type="image/svg+xml"><link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>"></head>
<body class="depan">
<header class="atas garis"><a class="merek" href="index.php"><img src="assets/ikon.svg" alt="" width="30" height="30"><?= APP_NAMA ?></a><a class="tombol kecil" href="<?= $tujuan ?>"><?= $masuk ? 'Buka antrean' : 'Masuk' ?></a></header>
<main>
<section class="sampul"><div><h1>Pelanggan tahu kapan gilirannya</h1>
<p class="antar">Mereka mengambil nomor dari HP dan memantaunya dari mana saja. Anda cukup menekan "Panggil berikutnya".</p>
<div class="aksi"><a class="tombol utama" href="<?= $tujuan ?>"><?= $masuk ? 'Buka antrean' : 'Mulai gratis' ?></a><?php if (!$masuk): ?><form method="post" action="login.php"><?= csrf() ?><button name="aksi" value="demo">Coba akun demo</button></form><?php endif ?></div><p class="redup">Gratis untuk <?= BATAS_GRATIS ?> antrean per hari. Cukup masuk dengan akun Google.</p></div>
<div class="contoh-tiket" aria-label="Contoh nomor antrean pelanggan"><section class="tiket"><div class="tiket-atas"><p>Barbershop Contoh</p><p class="nomor">A7</p><p>Dimas · Cukur jenggot</p></div><div class="tiket-bawah"><h2>2 orang di depan Anda</h2><p>Perkiraan 30 menit lagi.</p></div></section></div></section>
<section class="bagian"><h2>Cara kerjanya</h2><div class="fitur"><div><?= ikon('tiket') ?><h3>Pelanggan memindai QR</h3><p>Isi nama, dapat nomor. Bisa juga booking jam untuk beberapa hari ke depan. Tidak ada aplikasi yang dipasang.</p></div>
<div><?= ikon('orang') ?><h3>Anda memanggil</h3><p>Satu tombol untuk tiap kursi, ruang, atau loket. Booking yang jamnya tiba otomatis didahulukan.</p></div>
<div><?= ikon('layar') ?><h3>Semua melihat</h3><p>Nomor tampil di TV atau tablet lengkap dengan suara, dan di HP pelanggan yang menunggu di luar.</p></div></div></section>
<section class="bagian" id="harga"><h2>Harga</h2>
<div class="dua harga"><section class="kartu"><h3>Gratis</h3><p class="angka">Rp0</p><p>selamanya</p><ul><li><?= ikon('cek') ?>Sampai <?= BATAS_GRATIS ?> antrean dan booking per hari</li><li><?= ikon('cek') ?>Link dan QR untuk pelanggan</li><li><?= ikon('cek') ?>Layar TV dengan suara</li><li><?= ikon('cek') ?>Pesan pengingat WhatsApp</li></ul><a class="tombol" href="<?= $tujuan ?>"><?= $masuk ? 'Buka antrean' : 'Mulai gratis' ?></a></section>
<section class="kartu unggul"><h3>Pro</h3><p class="angka"><?= rp($p['harga']) ?></p><p>untuk <?= $p['hari'] ?> hari</p><ul><li><?= ikon('cek') ?>Antrean dan booking tanpa batas</li><li><?= ikon('cek') ?>Semua fitur Gratis</li><li><?= ikon('cek') ?>Tidak ada penagihan otomatis</li></ul><a class="tombol utama" href="<?= $masuk ? 'billing.php' : 'login.php' ?>">Pilih Pro</a></section></div></section>
</main>
<footer><a href="syarat.php">Syarat dan pengembalian dana</a><a href="privasi.php">Privasi</a><?php if ($wa): ?><a href="https://wa.me/<?= $wa ?>">WhatsApp <?= h(env('KONTAK_WA')) ?></a><?php endif ?><?php if (env('KONTAK_EMAIL')): ?><a href="mailto:<?= h(env('KONTAK_EMAIL')) ?>"><?= h(env('KONTAK_EMAIL')) ?></a><?php endif ?></footer>
</body></html>
