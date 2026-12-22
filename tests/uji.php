<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
// Uji aturan antrean. Jalankan: php tests/uji.php  (memakai SQLite sementara, tidak menyentuh data asli)
$f = tempnam(sys_get_temp_dir(), 'anuji');
putenv('DB_DRIVER=sqlite');
putenv("DB_SQLITE=$f");
putenv('MIDTRANS_SERVER_KEY=kunci-uji');
putenv('APP_URL=https://contoh.test');
foreach (['app', 'antrean', 'midtrans', 'demo'] as $n) {
    require __DIR__ . "/../includes/$n.php";
}
$n = $gagal = 0;
function cek(string $apa, mixed $dapat, mixed $harap): void
{
    global $n, $gagal;
    $n++;
    if ($dapat !== $harap) {
        $gagal++;
        echo "GAGAL $apa: dapat " . json_encode($dapat) . ', seharusnya ' . json_encode($harap) . "\n";
    }
}
function tolak(callable $f): string { try { $f(); return ''; } catch (DomainException $e) { return $e->getMessage(); } }

foreach ([1, 2] as $u) {
    q('INSERT INTO users (google_id, email, nama, dibuat) VALUES (?,?,?,?)', ["$u", "u$u@contoh.test", "U$u", sekarang()]);
    q('INSERT INTO usaha (pemilik_id, nama, slug, petugas, menit, jam, dibuat) VALUES (?,?,?,2,30,?,?)',
        [$u, "Usaha $u", buatSlug("Usaha $u"), json_encode(array_fill_keys(range(1, 7), ['00:00', '23:59'])), sekarang()]);
}
$muat = fn() => muatUsaha('id', 1);
$ambil = fn(string $nama, bool $petugas = false) => tambahAntrean(muatUsaha('id', 1), ['nama' => $nama, 'no_wa' => '', 'layanan' => ''], $petugas);
$ini = date('Y-m-d');
$besok = date('Y-m-d', strtotime('+1 day'));
$book = fn(string $jam, ?string $tgl = null, string $wa = '6281200000000', bool $petugas = false) => tambahAntrean(muatUsaha('id', 1), ['nama' => 'Bo', 'no_wa' => $wa, 'layanan' => '', 'tanggal' => $tgl ?? date('Y-m-d', strtotime('+1 day')), 'jam' => $jam], $petugas);
$x = $muat();

// Nomor dan pemanggilan
$a = array_map($ambil, ['Satu', 'Dua', 'Tiga', 'Empat']);
cek('nomor berurutan', array_map('kode', $a), ['A1', 'A2', 'A3', 'A4']);
cek('nama kosong ditolak', tolak(fn() => $ambil('')) !== '', true);
cek('perkiraan: dua loket kosong', perkiraan($x, $a[1]), [1, 0]);
cek('perkiraan: orang ketiga', perkiraan($x, $a[2]), [2, 30]);
cek('panggil 1', kode(panggil($x, 1, 0)), 'A1');
cek('panggil 2', kode(panggil($x, 2, 0)), 'A2');
cek('tombol tertekan dua kali', tolak(fn() => panggil($x, 1, 0)) !== '', true);
cek('dua kali tidak melompati', count(menunggu($x)), 2);
cek('panggil 3 menyelesaikan 1', kode(panggil($x, 1, (int) $a[0]['id'])), 'A3');
cek('status 1 selesai', nilai('SELECT status FROM antrean WHERE id = ?', [$a[0]['id']]), 'selesai');
cek('loket tidak ada', tolak(fn() => panggil($x, 3, 0)) !== '', true);
cek('tidak hadir', ubahStatus($x, (int) $a[1]['id'], 'lewat'), true);
cek('tidak hadir dua kali', ubahStatus($x, (int) $a[1]['id'], 'lewat'), false);
cek('dimasukkan lagi jadi terdepan', [ubahStatus($x, (int) $a[1]['id'], 'kembali'), kode(menunggu($x)[0])], [true, 'A2']);
cek('usaha lain tidak bisa mengubah', ubahStatus(muatUsaha('id', 2), (int) $a[1]['id'], 'batal'), false);
cek('batal', ubahStatus($x, (int) $a[1]['id'], 'batal'), true);
cek('yang dilayani tidak bisa dibatalkan pelanggan', ubahStatus($x, (int) $a[2]['id'], 'batal'), false);
cek('nomor batal tidak dipakai ulang', kode($ambil('Lima')), 'A5');
cek('panggil langsung', kode(panggil($x, 2, 0, (int) baris("SELECT id FROM antrean WHERE nama = 'Lima'")['id'])), 'A5');

// Booking
cek('slot besok', [count(slotBooking($x, $besok)), slotBooking($x, $besok)['10:00']], [47, 2]);
cek('booking', kode($book('10:00')), 'B1');
cek('slot berkurang', slotBooking($x, $besok)['10:00'], 1);
$b2 = $book('10:00');
cek('slot penuh ditolak', tolak(fn() => $book('10:00')) !== '', true);
cek('batal membuka slot', [ubahStatus($x, (int) $b2['id'], 'batal'), slotBooking($x, $besok)['10:00']], [true, 1]);
cek('jam di luar slot', tolak(fn() => $book('10:07')) !== '', true);
cek('tanggal lampau', tolak(fn() => $book('10:00', date('Y-m-d', strtotime('-1 day')))) !== '', true);
cek('terlalu jauh', tolak(fn() => $book('10:00', date('Y-m-d', strtotime('+8 days')))) !== '', true);
cek('booking wajib WA', tolak(fn() => $book('11:00', null, '')) !== '', true);
cek('petugas boleh tanpa WA', kode($book('11:00', null, '', true)), 'B3');
$jadwal = json_decode($x['jam'], true);
unset($jadwal[date('N', strtotime($besok))]);
q('UPDATE usaha SET jam = ? WHERE id = 1', [json_encode($jadwal)]);
cek('hari libur tanpa slot', slotBooking($muat(), $besok), []);
q('UPDATE usaha SET jam = ? WHERE id = 1', [$x['jam']]);

// Urutan: booking yang jamnya tiba didahulukan, booking nanti tidak dipanggil
q("INSERT INTO antrean (usaha_id, tanggal, jenis, nomor, jam, nama, token, dibuat) VALUES (1,?,'booking',1,'00:00','Tiba','ta',?)", [$ini, date('Y-m-d H:i:s')]);
q("INSERT INTO antrean (usaha_id, tanggal, jenis, nomor, jam, nama, token, dibuat) VALUES (1,?,'booking',2,'23:59','Nanti','tb',?)", [$ini, date('Y-m-d H:i:s')]);
cek('urutan panggil', array_map('kode', menunggu($x)), date('H:i') === '23:59' ? ['B1', 'B2', 'A4'] : ['B1', 'A4', 'B2']);

// Kuota gratis: dihitung per hari, tanpa yang batal
while (terpakai(1, $ini) < BATAS_GRATIS) {
    $ambil('Isi');
}
cek('kuota habis untuk pelanggan', tolak(fn() => $ambil('Lebih')), 'Nomor antrean hari ini sudah habis.');
cek('kuota habis untuk petugas', str_contains(tolak(fn() => $ambil('Lebih', true)), 'Aktifkan Pro'), true);
cek('besok tetap bisa', kode($book('12:00')), 'B4');
cek('usaha lain tidak terpengaruh', terpakai(2, $ini), 0);
tambahPro(1, 30);
cek('Pro tanpa batas', kode($ambil('Lebih'))[0], 'A');

// Jeda, tutup, dan layanan
q('UPDATE usaha SET jeda = 1 WHERE id = 1');
cek('dijeda', tolak(fn() => $ambil('J')) !== '', true);
cek('petugas tetap bisa saat dijeda', kode($ambil('J', true))[0], 'A');
q("UPDATE usaha SET jeda = 0, jam = '{}' WHERE id = 1");
cek('tutup', tolak(fn() => $ambil('T')), 'Sekarang sedang tutup.');
q("UPDATE usaha SET jam = ?, layanan = 'Potong\nCuci' WHERE id = 1", [$x['jam']]);
cek('layanan wajib dipilih', tolak(fn() => $ambil('L')), 'Pilih layanan dulu.');
cek('layanan tersimpan', tambahAntrean($muat(), ['nama' => 'L', 'no_wa' => '', 'layanan' => 'Cuci'])['layanan'], 'Cuci');
$y = muatUsaha('id', 2);
q('UPDATE users SET pro_sampai = ? WHERE id = 2', [sekarang(86400)]);
$y = muatUsaha('id', 2);
for ($i = 0; $i < MAKS_PER_IP; $i++) {
    tambahAntrean($y, ['nama' => 'Ip', 'no_wa' => '', 'layanan' => ''], false, 'abc');
}
cek('batas per jaringan', str_starts_with(tolak(fn() => tambahAntrean($y, ['nama' => 'Ip', 'no_wa' => '', 'layanan' => ''], false, 'abc')), 'Terlalu banyak'), true);
cek('jaringan lain tetap bisa', tambahAntrean($y, ['nama' => 'Ip', 'no_wa' => '', 'layanan' => ''], false, 'xyz')['nomor'] == MAKS_PER_IP + 1, true);

// Alamat, zona waktu, WA
cek('slug', [buatSlug('Klinik dr. Ani & Co'), buatSlug('??') !== '', str_starts_with(buatSlug('Usaha 1'), 'usaha-1-')], ['klinik-dr-ani-co', true, true]);
cek('nomor WA', [rapikanWa('0812-3456-7890'), rapikanWa('+62 812 3456 7890'), rapikanWa('123')], ['6281234567890', '6281234567890', '']);
$wib = sekarang();
q("UPDATE usaha SET zona = 'WIT' WHERE id = 2");
muatUsaha('id', 2);
cek('jam usaha mengikuti zona', (int) round((strtotime(date('Y-m-d H:i:s') . ' UTC') - strtotime("$wib UTC")) / 3600), 2);
cek('waktu akun tetap WIB', substr(sekarang(), 0, 13), substr($wib, 0, 13));
$muat();

// Langganan
q("INSERT INTO langganan_bayar (user_id, order_id, paket, hari, jumlah, dibuat) VALUES (2,'GL-1','bulanan',30,15000,?)", [sekarang()]);
q('UPDATE users SET pro_sampai = NULL WHERE id = 2');
$b = baris("SELECT * FROM langganan_bayar WHERE order_id = 'GL-1'");
$d = ['order_id' => 'GL-1', 'status_code' => '200', 'gross_amount' => '15000.00', 'transaction_status' => 'settlement'];
cek('tanda tangan', [tandaTanganSah($d + ['signature_key' => hash('sha512', 'GL-120015000.00kunci-uji')]), tandaTanganSah($d + ['signature_key' => 'x'])], [true, false]);
cek('nominal salah ditolak', terapkanStatus($b, ['gross_amount' => '1.00'] + $d), 'UNPAID');
cek('lunas', terapkanStatus($b, $d), 'PAID');
$p = nilai('SELECT pro_sampai FROM users WHERE id = 2');
terapkanStatus($b, $d);
cek('notifikasi ulang tidak menambah', nilai('SELECT pro_sampai FROM users WHERE id = 2'), $p);
cek('Pro 30 hari', substr($p, 0, 10), date('Y-m-d', strtotime('+30 days')));

// Demo
$demo = muatUsaha('pemilik_id', buatAkunDemo());
cek('demo berisi', [count(dilayani($demo)), count(menunggu($demo)) >= 3, $demo['pro'], sedangBuka($demo)], [2, true, true, date('H:i') < '23:59']);
q("UPDATE users SET dibuat = '2020-01-01 00:00:00' WHERE id = ?", [$demo['pemilik_id']]);
buatAkunDemo();
cek('demo lama terhapus beserta antreannya', [baris('SELECT 1 FROM users WHERE id = ?', [$demo['pemilik_id']]), (int) nilai('SELECT COUNT(*) FROM antrean WHERE usaha_id = ?', [$demo['id']])], [null, 0]);

echo $gagal ? "$gagal dari $n uji gagal\n" : "Semua $n uji lulus\n";
exit($gagal ? 1 : 0);
