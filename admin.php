<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/midtrans.php';
$u = wajibMasuk();
if (!$u['is_admin']) {
    berhenti(403, 'Halaman ini hanya untuk admin.');
}
if (dikirim()) {
    $id = (int) ($_POST['id'] ?? 0);
    $hari = (int) ($_POST['hari'] ?? 0);
    if ($hari >= 1 && $hari <= 730 && baris('SELECT id FROM users WHERE id = ?', [$id])) {
        tambahPro($id, $hari);
        pesan('sukses', "Masa Pro ditambah $hari hari.");
    } else {
        pesan('gagal', 'Isi jumlah hari antara 1 dan 730.');
    }
    ke('admin.php');
}
$cari = is_string($_GET['cari'] ?? null) ? trim($_GET['cari']) : '';
$users = semua('SELECT u.*, s.nama AS usaha, s.slug, (SELECT COUNT(*) FROM antrean a WHERE a.usaha_id = s.id) AS jumlah FROM users u LEFT JOIN usaha s ON s.pemilik_id = u.id
    WHERE u.google_id NOT LIKE \'demo-%\' AND (u.email LIKE ? OR u.nama LIKE ?) ORDER BY u.id DESC LIMIT 200', ["%$cari%", "%$cari%"]);
$bayar = semua('SELECT b.*, u.email FROM langganan_bayar b JOIN users u ON u.id = b.user_id ORDER BY b.id DESC LIMIT 50');
kepala('Admin', 'admin');
?>
<h1>Panel admin</h1>
<dl class="ringkas"><div><dt>Pengguna</dt><dd><?= nilai("SELECT COUNT(*) FROM users WHERE google_id NOT LIKE 'demo-%'") ?></dd></div><div><dt>Pro aktif</dt><dd><?= nilai("SELECT COUNT(*) FROM users WHERE google_id NOT LIKE 'demo-%' AND pro_sampai > ?", [sekarang()]) ?></dd></div>
<div><dt>Pendapatan bulan ini</dt><dd><?= rp(nilai("SELECT COALESCE(SUM(jumlah),0) FROM langganan_bayar WHERE status = 'PAID' AND dibayar >= ?", [date('Y-m-01')])) ?></dd></div><div><dt>Total pendapatan</dt><dd><?= rp(nilai("SELECT COALESCE(SUM(jumlah),0) FROM langganan_bayar WHERE status = 'PAID'")) ?></dd></div></dl>
<section class="kartu"><h2>Pengguna</h2><form class="saring"><label class="longgar">Cari nama atau email <input type="search" name="cari" value="<?= h($cari) ?>"></label><button>Cari</button></form>
<div class="gulir"><table><thead><tr><th>Pengguna</th><th>Usaha</th><th>Pro sampai</th><th>Tambah Pro</th></tr></thead><tbody><?php foreach ($users as $x): ?><tr><td><strong><?= h($x['nama']) ?></strong><br><small class="redup"><?= h($x['email']) ?></small></td><td><?= h($x['usaha'] ?? '-') ?><br><small class="redup"><?= (int) $x['jumlah'] ?> antrean</small></td><td><?= tgl($x['pro_sampai']) ?></td>
<td><form method="post" class="baris"><?= csrf() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><input type="number" name="hari" min="1" max="730" value="30" aria-label="Jumlah hari"><button class="kecil">Tambah</button></form></td></tr><?php endforeach ?></tbody></table></div></section>
<section class="kartu"><h2>Pembayaran terbaru</h2><?php if (!$bayar): ?><?php hampa('buku', 'Belum ada pembayaran', 'Pembayaran langganan akan muncul di sini.') ?><?php else: ?><div class="gulir"><table><tbody><?php foreach ($bayar as $b): ?><tr><td><?= tgl($b['dibuat']) ?></td><td><?= h($b['email']) ?><br><small class="redup"><?= h($b['order_id']) ?></small></td><td class="kanan"><?= rp($b['jumlah']) ?></td><td class="kanan"><span class="lencana<?= $b['status'] === 'PAID' ? ' hijau' : '' ?>"><?= h($b['status']) ?></span></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<?php kaki();
