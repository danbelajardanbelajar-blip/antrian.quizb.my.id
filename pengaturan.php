<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
$u = wajibMasuk();
$x = muatUsaha('pemilik_id', $u['id']);
$sebutan = ['Loket', 'Kursi', 'Ruang', 'Meja', 'Bay', 'Teknisi'];
$isian = $x;
if (dikirim()) {
    $jam = $salah = [];
    foreach (HARI as $n => $hari) {
        if (empty($_POST['hari'][$n])) {
            continue;
        }
        $j = [$_POST['buka'][$n] ?? '', $_POST['tutup'][$n] ?? ''];
        if (preg_grep('/^([01]\d|2[0-3]):[0-5]\d$/', array_filter($j, 'is_string')) !== $j || $j[0] >= $j[1]) {
            $salah[] = "Jam tutup hari $hari harus setelah jam buka.";
        }
        $jam[$n] = $j;
    }
    $baru = ['nama' => teks('nama', 100), 'alamat' => teks('alamat', 255), 'zona' => teks('zona', 4), 'sebutan' => teks('sebutan', 20),
        'petugas' => (int) ($_POST['petugas'] ?? 0), 'menit' => (int) ($_POST['menit'] ?? 0), 'hari_booking' => (int) ($_POST['hari_booking'] ?? 0),
        'layanan' => implode("\n", array_slice(array_unique(array_filter(array_map(fn($l) => mb_substr(trim($l), 0, 60), explode("\n", teks('layanan', 2000))), 'strlen')), 0, 30)),
        'jam' => json_encode($jam, JSON_FORCE_OBJECT), 'terima_antre' => isset($_POST['terima_antre']) ? 1 : 0, 'terima_booking' => isset($_POST['terima_booking']) ? 1 : 0];
    if ($baru['nama'] === '') { $salah[] = 'Nama usaha harus diisi.'; }
    if (!$jam) { $salah[] = 'Pilih minimal satu hari buka.'; }
    if (!isset(ZONA[$baru['zona']]) || !in_array($baru['sebutan'], $sebutan, true)) { $salah[] = 'Pilihan tidak dikenal.'; }
    if ($baru['petugas'] < 1 || $baru['petugas'] > 20) { $salah[] = 'Jumlah tempat layanan antara 1 dan 20.'; }
    if ($baru['menit'] < 5 || $baru['menit'] > 240) { $salah[] = 'Lama layanan antara 5 dan 240 menit.'; }
    if ($baru['hari_booking'] < 0 || $baru['hari_booking'] > 60) { $salah[] = 'Booking bisa dibuka 0 sampai 60 hari ke depan.'; }
    if ($salah) {
        foreach (array_unique($salah) as $s) { pesan('gagal', $s); }
        $isian = $baru;
    } elseif ($x) {
        q('UPDATE usaha SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($baru))) . ' WHERE id = ?', [...array_values($baru), $x['id']]);
        pesan('sukses', 'Pengaturan disimpan.');
        ke('pengaturan.php');
    } else {
        $baru += ['pemilik_id' => $u['id'], 'slug' => buatSlug($baru['nama']), 'dibuat' => sekarang()];
        q('INSERT INTO usaha (' . implode(', ', array_keys($baru)) . ') VALUES (' . implode(',', array_fill(0, count($baru), '?')) . ')', array_values($baru));
        pesan('sukses', 'Antrean siap dipakai. Pasang QR ini di tempat usaha Anda.');
        ke('bagikan.php');
    }
}
$isian ??= ['nama' => '', 'alamat' => '', 'zona' => 'WIB', 'sebutan' => 'Loket', 'petugas' => 1, 'menit' => 30, 'hari_booking' => 7, 'layanan' => '',
    'jam' => json_encode(array_fill_keys(range(1, 6), ['09:00', '17:00'])), 'terima_antre' => 1, 'terima_booking' => 1];
$jam = json_decode($isian['jam'], true);
kepala($x ? 'Pengaturan' : 'Buat antrean', $x ? 'pengaturan' : 'baru');
?>
<h1><?= $x ? 'Pengaturan' : 'Buat antrean' ?></h1>
<?php if (!$x): ?><p class="antar">Isi sekali. Semuanya bisa diubah nanti.</p><?php endif ?>
<form method="post"><?= csrf() ?>
<section class="kartu"><h2>Usaha</h2><div class="isian">
    <label>Nama usaha<input name="nama" required maxlength="100" placeholder="Barbershop Jaya" value="<?= h($isian['nama']) ?>"></label>
    <label>Alamat (boleh kosong)<input name="alamat" maxlength="255" value="<?= h($isian['alamat']) ?>"></label>
    <label>Zona waktu<select name="zona"><?php foreach (ZONA as $z => $_): ?><option<?= $z === $isian['zona'] ? ' selected' : '' ?>><?= $z ?></option><?php endforeach ?></select></label>
</div></section>
<section class="kartu"><h2>Pelayanan</h2><div class="isian">
    <label>Tempat layanan disebut<select name="sebutan"><?php foreach ($sebutan as $s): ?><option<?= $s === $isian['sebutan'] ? ' selected' : '' ?>><?= $s ?></option><?php endforeach ?></select><small>Muncul di panggilan, misalnya "A5, silakan ke Kursi 2".</small></label>
    <label>Jumlah tempat layanan<input type="number" name="petugas" min="1" max="20" required value="<?= h($isian['petugas']) ?>"><small>Berapa pelanggan yang bisa dilayani bersamaan.</small></label>
    <label>Lama satu layanan (menit)<input type="number" name="menit" min="5" max="240" required value="<?= h($isian['menit']) ?>"><small>Untuk perkiraan waktu tunggu dan jarak antarjam booking.</small></label>
    <label>Daftar layanan (boleh kosong)<textarea name="layanan" rows="3" maxlength="2000" placeholder="Satu layanan per baris"><?= h($isian['layanan']) ?></textarea></label>
</div></section>
<section class="kartu"><h2>Jam buka</h2><div class="jam-buka"><?php foreach (HARI as $n => $hari): $j = $jam[$n] ?? null ?>
    <div><label class="centang"><input type="checkbox" name="hari[<?= $n ?>]" value="1"<?= $j ? ' checked' : '' ?>> <?= $hari ?></label><span><input type="time" name="buka[<?= $n ?>]" value="<?= h($j[0] ?? '09:00') ?>" aria-label="<?= $hari ?> buka"> sampai <input type="time" name="tutup[<?= $n ?>]" value="<?= h($j[1] ?? '17:00') ?>" aria-label="<?= $hari ?> tutup"></span></div><?php endforeach ?></div></section>
<section class="kartu"><h2>Yang bisa dilakukan pelanggan dari link</h2><div class="isian">
    <label class="centang lebar"><input type="checkbox" name="terima_antre"<?= $isian['terima_antre'] ? ' checked' : '' ?>> Mengambil nomor antrean saat jam buka</label>
    <label class="centang lebar"><input type="checkbox" name="terima_booking"<?= $isian['terima_booking'] ? ' checked' : '' ?>> Booking jam</label>
    <label>Booking dibuka berapa hari ke depan<input type="number" name="hari_booking" min="0" max="60" required value="<?= h($isian['hari_booking']) ?>"><small>Isi 0 bila hanya untuk hari ini.</small></label>
</div></section>
<button class="utama"><?= $x ? 'Simpan pengaturan' : 'Buat antrean' ?></button></form>
<?php kaki();
