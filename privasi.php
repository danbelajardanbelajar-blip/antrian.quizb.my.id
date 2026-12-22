<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/layout.php';
kepala('Kebijakan privasi', '', true);
?>
<article class="kartu artikel"><h1>Kebijakan privasi</h1>
<h2>Data yang disimpan</h2><ul><li>Pemilik usaha: nama, email, dan alamat foto profil dari akun Google.</li><li>Pelanggan: nama, nomor WhatsApp bila diisi, layanan yang dipilih, dan waktu antrean atau booking.</li><li>Kode acak yang dihitung dari alamat jaringan, untuk mencegah pengambilan nomor berlebihan.</li></ul>
<h2>Siapa yang bisa melihat</h2><ul><li>Nama dan nomor WhatsApp pelanggan hanya terlihat oleh usaha yang dituju.</li><li>Layar antrean dan halaman publik hanya menampilkan nomor, tanpa nama.</li><li>Link tiket bisa dibuka siapa pun yang memegangnya, dan menampilkan nama serta layanan pada tiket itu.</li></ul>
<h2>Cookie</h2><p>Satu cookie menjaga Anda tetap masuk, dan satu lagi mengingat tiket Anda di HP sampai harinya lewat. Tidak ada cookie iklan.</p>
<h2>Pihak lain</h2><p>Login dengan Google diproses Google. Pembayaran langganan diproses Midtrans, yang menerima nama dan email pemilik akun. Pesan WhatsApp dikirim dari WhatsApp petugas sendiri.</p>
<h2>Menghapus data</h2><p>Pemilik usaha bisa meminta seluruh datanya dihapus lewat kontak di halaman depan. Pelanggan bisa meminta usaha yang dituju menghapus datanya, atau menghubungi kami.</p></article>
<?php kaki();
