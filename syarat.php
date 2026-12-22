<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/layout.php';
kepala('Syarat layanan', '', true);
?>
<article class="kartu artikel"><h1>Syarat layanan dan pengembalian dana</h1>
<h2>Layanan</h2><p><?= APP_NAMA ?> adalah alat untuk mengatur antrean dan booking. Pelayanan kepada pelanggan sepenuhnya tanggung jawab usaha yang memakainya. Perkiraan waktu tunggu dihitung otomatis dan bisa meleset.</p>
<p>Jangan memakai <?= APP_NAMA ?> untuk keadaan darurat medis.</p>
<h2>Tanggung jawab pemilik usaha</h2><p>Pemilik usaha bertanggung jawab atas jam buka yang diisinya dan atas pemakaian data pelanggannya.</p>
<h2>Harga</h2><ul><li>Gratis sampai <?= BATAS_GRATIS ?> antrean dan booking per hari.</li><?php foreach (PAKET as $p): ?><li><?= $p['nama'] ?>: <?= rp($p['harga']) ?> untuk <?= $p['hari'] ?> hari.</li><?php endforeach ?></ul>
<p>Paket tidak diperpanjang otomatis. Setelah masa aktif habis, batas gratis berlaku lagi dan data tetap bisa dibuka.</p>
<h2>Pengembalian dana</h2><p>Pengembalian dana bisa diminta dalam 7 hari sejak pembayaran bila fitur Pro tidak bisa dipakai karena gangguan dari kami, atau bila terjadi pembayaran ganda. Hubungi kontak di halaman depan dengan menyertakan nomor pesanan.</p></article>
<?php kaki();
