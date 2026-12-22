<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
$x = usaha();
$ini = date('Y-m-d');
$tgl = bacaTanggal($_GET['tgl'] ?? '') ?? $ini;
if (dikirim()) {
    try {
        if (($_POST['aksi'] ?? '') === 'batal') {
            if (!ubahStatus($x, (int) ($_POST['id'] ?? 0), 'batal')) {
                throw new DomainException('Booking itu sudah berubah lebih dulu.');
            }
            pesan('sukses', 'Booking dibatalkan. Jamnya terbuka lagi.');
        } else {
            $a = tambahAntrean($x, ['nama' => teks('nama', 60), 'no_wa' => rapikanWa($_POST['no_wa'] ?? ''), 'layanan' => teks('layanan', 60), 'tanggal' => $tgl, 'jam' => teks('jam', 5)], true);
            pesan('sukses', 'Booking ' . kode($a) . ' jam ' . $a['jam'] . ' untuk ' . $a['nama'] . ' tersimpan.');
        }
    } catch (DomainException $e) {
        pesan('gagal', $e->getMessage());
    }
    ke('jadwal.php?tgl=' . $tgl);
}
$semua = semua("SELECT * FROM antrean WHERE usaha_id = ? AND tanggal = ? ORDER BY CASE WHEN jam IS NULL THEN 1 ELSE 0 END, jam, nomor", [$x['id'], $tgl]);
$jumlah = array_count_values(array_column($semua, 'status'));
$tunggu = array_map(fn($a) => (strtotime($a['dipanggil']) - strtotime($a['dibuat'])) / 60, array_filter($semua, fn($a) => $a['jenis'] === 'antre' && $a['dipanggil']));
$slot = in_array($tgl, tanggalBooking($x), true) ? slotBooking($x, $tgl) : [];
$geser = fn(int $n) => 'jadwal.php?tgl=' . date('Y-m-d', strtotime("$tgl $n days"));
$warna = ['selesai' => ' hijau', 'dipanggil' => ' ungu', 'lewat' => ' merah'];
kepala('Jadwal', 'jadwal');
?>
<div class="judul"><h1>Jadwal</h1><?php if (array_filter($slot)): ?><div><button class="utama" data-modal="booking"><?= ikon('tambah') ?>Tambah booking</button></div><?php endif ?></div>
<div class="geser"><a href="<?= $geser(-1) ?>" aria-label="Hari sebelumnya"><?= ikon('kiri') ?></a><strong><?= $tgl === $ini ? 'Hari ini, ' . (int) date('j') . ' ' . BULAN[(int) date('n')] : hariTgl($tgl) ?></strong><a href="<?= $geser(1) ?>" aria-label="Hari berikutnya"><?= ikon('kanan') ?></a></div>
<?php if ($tgl <= $ini && $semua): ?><dl class="ringkas"><div><dt>Selesai</dt><dd><?= $jumlah['selesai'] ?? 0 ?></dd></div><div><dt>Tidak hadir</dt><dd><?= $jumlah['lewat'] ?? 0 ?></dd></div><div><dt>Batal</dt><dd><?= $jumlah['batal'] ?? 0 ?></dd></div><div><dt>Rata-rata menunggu</dt><dd><?= $tunggu ? round(array_sum($tunggu) / count($tunggu)) . ' menit' : '-' ?></dd></div></dl><?php endif ?>
<section class="kartu"><?php if (!$semua): hampa('kalender', jamBuka($x, $tgl) ? 'Belum ada antrean atau booking' : 'Libur di hari ini', $tgl >= $ini ? 'Booking dari pelanggan muncul di sini.' : 'Tidak ada catatan pada tanggal ini.'); else: ?>
<ul class="daftar"><?php foreach ($semua as $a): ?><li><span class="kode<?= $a['status'] === 'batal' ? ' redup' : '' ?>"><?= $a['jam'] ?? kode($a) ?></span><div><strong><?= h($a['nama']) ?></strong> <span class="lencana<?= $warna[$a['status']] ?? '' ?>"><?= $a['status'] === 'menunggu' && $tgl < $ini ? 'Tidak dipanggil' : ($a['status'] === 'menunggu' && $a['jam'] ? 'Terjadwal' : STATUS[$a['status']]) ?></span><br><small class="redup"><?= h(implode(' · ', array_filter([$a['jam'] ? 'Booking ' . kode($a) : 'Datang ' . substr($a['dibuat'], 11, 5), $a['layanan'], $a['no_wa'] ? '+' . $a['no_wa'] : '']))) ?></small></div>
<?php if ($a['status'] === 'menunggu' && $tgl >= $ini && $a['jam']): ?><form method="post" class="aksi"><?= csrf() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><?php if ($a['no_wa']): ?><a class="tombol kecil" data-terkirim target="_blank" rel="noopener" href="<?= h(tautanWa($a['no_wa'], pesanWa($x, $a))) ?>"><?= ikon('pesan') ?>Ingatkan</a><?php endif ?><button class="kecil bahaya" name="aksi" value="batal" data-yakin="Batalkan booking <?= h($a['nama']) ?> jam <?= $a['jam'] ?>? Jamnya akan terbuka lagi untuk orang lain." data-tombol="Batalkan booking">Batal</button></form><?php endif ?></li><?php endforeach ?></ul><?php endif ?></section>
<?php if (array_filter($slot)): modalBuka('booking', 'Booking ' . hariTgl($tgl)) ?>
<form method="post" class="isian satu"><?= csrf() ?><?php pilihJam($slot) ?><label>Nama<input name="nama" required maxlength="60" autocomplete="off"></label><?php pilihLayanan($x) ?>
<label>Nomor WA (boleh kosong)<input name="no_wa" type="tel" inputmode="tel" maxlength="20" autocomplete="off"></label><button class="utama">Simpan booking</button></form>
<?php modalTutup(); endif;
kaki();
