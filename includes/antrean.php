<?php
// Aturan antrean: jam buka, kuota, nomor, booking, dan pemanggilan.
declare(strict_types=1);

const MAKS_PER_IP = 15; // nomor dari satu jaringan per 10 menit; pelanggan di WiFi toko berbagi satu alamat
const STATUS = ['menunggu' => 'Menunggu', 'dipanggil' => 'Dilayani', 'selesai' => 'Selesai', 'lewat' => 'Tidak hadir', 'batal' => 'Batal'];

/** Jam buka pada tanggal itu, [buka, tutup], atau null bila libur. */
function jamBuka(array $x, string $tgl): ?array
{
    return json_decode($x['jam'], true)[date('N', strtotime($tgl))] ?? null;
}
function sedangBuka(array $x): bool
{
    $j = jamBuka($x, date('Y-m-d'));
    return $j && date('H:i') >= $j[0] && date('H:i') < $j[1];
}
function terpakai(int $uid, string $tgl): int
{
    return (int) nilai("SELECT COUNT(*) FROM antrean WHERE usaha_id = ? AND tanggal = ? AND status <> 'batal'", [$uid, $tgl]);
}
function kuotaHabis(array $x, string $tgl): bool
{
    return !$x['pro'] && terpakai((int) $x['id'], $tgl) >= BATAS_GRATIS;
}
function daftarLayanan(array $x): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string) $x['layanan'])), 'strlen'));
}
function kode(array $a): string { return ($a['jenis'] === 'booking' ? 'B' : 'A') . $a['nomor']; }
function tempat(array $x, int|string|null $loket): string { return $x['sebutan'] . ' ' . (int) $loket; }

function tanggalBooking(array $x): array
{
    $hasil = [];
    for ($i = 0; $i <= $x['hari_booking']; $i++) {
        $hasil[] = date('Y-m-d', strtotime("+$i days"));
    }
    return $hasil;
}
/** Jam yang bisa dibooking beserta sisa tempatnya: ['09:00' => 2, ...]. Jam yang sudah lewat tidak ikut. */
function slotBooking(array $x, string $tgl): array
{
    if (!($j = jamBuka($x, $tgl))) {
        return [];
    }
    $isi = array_column(semua("SELECT jam, COUNT(*) AS n FROM antrean WHERE usaha_id = ? AND tanggal = ? AND jenis = 'booking' AND status <> 'batal' GROUP BY jam",
        [$x['id'], $tgl]), 'n', 'jam');
    $menit = fn(string $s) => (int) substr($s, 0, 2) * 60 + (int) substr($s, 3);
    $slot = [];
    for ($m = $menit($j[0]); $m + $x['menit'] <= $menit($j[1]); $m += $x['menit']) {
        $s = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        if ("$tgl $s" > date('Y-m-d H:i')) {
            $slot[$s] = max(0, $x['petugas'] - ($isi[$s] ?? 0));
        }
    }
    return $slot;
}

/** Alasan pelanggan belum bisa mengambil nomor sekarang, atau '' bila bisa. */
function alasanTutup(array $x): string
{
    return match (true) {
        !$x['terima_antre'] => 'Antrean langsung tidak dibuka.',
        !sedangBuka($x) => 'Sekarang sedang tutup.',
        (bool) $x['jeda'] => 'Antrean sedang dijeda. Coba lagi sebentar lagi.',
        kuotaHabis($x, date('Y-m-d')) => 'Nomor antrean hari ini sudah habis.',
        default => '',
    };
}

/** Semua perubahan nomor dan panggilan satu usaha berjalan bergantian. Panggil lebih dulu di dalam transaksi. */
function kunciUsaha(array $x): void { q('UPDATE usaha SET urut = urut + 1 WHERE id = ?', [$x['id']]); }

/**
 * Menambah antrean atau booking. $isi: nama, no_wa, layanan, dan untuk booking tanggal serta jam.
 * Petugas boleh menambah saat antrean dijeda atau di luar jam buka; batas paket tetap berlaku.
 */
function tambahAntrean(array $x, array $isi, bool $petugas = false, string $ip = ''): array
{
    return transaksi(function () use ($x, $isi, $petugas, $ip) {
        kunciUsaha($x);
        $booking = isset($isi['jam']);
        $tgl = $booking ? $isi['tanggal'] : date('Y-m-d');
        $layanan = daftarLayanan($x);
        if ($isi['nama'] === '') {
            throw new DomainException('Isi nama dulu.');
        }
        if ($layanan && !in_array($isi['layanan'], $layanan, true)) {
            throw new DomainException('Pilih layanan dulu.');
        }
        if (!$booking && !$petugas && ($alasan = alasanTutup($x)) !== '') {
            throw new DomainException($alasan);
        }
        if (kuotaHabis($x, $tgl)) {
            throw new DomainException($petugas ? 'Paket gratis hanya untuk ' . BATAS_GRATIS . ' antrean per hari. Aktifkan Pro untuk menambah lagi.' : 'Antrean untuk tanggal ini sudah penuh.');
        }
        if ($booking) {
            if (!$petugas && !$x['terima_booking']) {
                throw new DomainException('Booking tidak dibuka.');
            }
            if (!$petugas && $isi['no_wa'] === '') {
                throw new DomainException('Isi nomor WhatsApp yang benar, contoh 0812 3456 7890.');
            }
            if (!in_array($tgl, tanggalBooking($x), true) || (slotBooking($x, $tgl)[$isi['jam']] ?? 0) < 1) {
                throw new DomainException('Jam itu baru saja terisi atau sudah lewat. Pilih jam lain.');
            }
        }
        if ($ip !== '' && nilai('SELECT COUNT(*) FROM antrean WHERE usaha_id = ? AND ip = ? AND dibuat > ?', [$x['id'], $ip, date('Y-m-d H:i:s', time() - 600)]) >= MAKS_PER_IP) {
            throw new DomainException('Terlalu banyak permintaan dari jaringan ini. Coba lagi 10 menit lagi, atau hubungi petugas.');
        }
        $jenis = $booking ? 'booking' : 'antre';
        $nomor = 1 + (int) nilai('SELECT MAX(nomor) FROM antrean WHERE usaha_id = ? AND tanggal = ? AND jenis = ?', [$x['id'], $tgl, $jenis]);
        q('INSERT INTO antrean (usaha_id, tanggal, jenis, nomor, jam, nama, no_wa, layanan, token, ip, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$x['id'], $tgl, $jenis, $nomor, $isi['jam'] ?? null, $isi['nama'], $isi['no_wa'], $layanan ? $isi['layanan'] : '', token(), $ip, date('Y-m-d H:i:s')]);
        return baris('SELECT * FROM antrean WHERE id = ?', [db()->lastInsertId()]);
    });
}

/** Antrean hari ini menurut urutan panggil: booking yang jamnya sudah tiba, antrean langsung, lalu booking nanti. */
function menunggu(array $x): array
{
    $semua = semua("SELECT * FROM antrean WHERE usaha_id = ? AND tanggal = ? AND status = 'menunggu'", [$x['id'], date('Y-m-d')]);
    $kini = date('H:i');
    $urutan = fn($a) => $a['jenis'] === 'antre' ? [1, '', (int) $a['nomor']] : [$a['jam'] <= $kini ? 0 : 2, $a['jam'], (int) $a['nomor']];
    usort($semua, fn($a, $b) => $urutan($a) <=> $urutan($b));
    return $semua;
}
function belumWaktunya(array $a): bool { return $a['jenis'] === 'booking' && $a['jam'] > date('H:i'); }

/** Yang sedang dilayani: [nomor loket => baris antrean]. */
function dilayani(array $x): array
{
    return array_column(semua("SELECT * FROM antrean WHERE usaha_id = ? AND tanggal = ? AND status = 'dipanggil' ORDER BY loket", [$x['id'], date('Y-m-d')]), null, 'loket');
}

/**
 * Memanggil ke satu loket; yang sedang dilayani di sana dianggap selesai.
 * $kini adalah id yang tampil di layar petugas: bila sudah berubah (tombol tertekan dua kali), tidak ada yang dipanggil.
 */
function panggil(array $x, int $loket, int $kini, ?int $id = null): array
{
    return transaksi(function () use ($x, $loket, $kini, $id) {
        kunciUsaha($x);
        if ($loket < 1 || $loket > $x['petugas']) {
            throw new DomainException($x['sebutan'] . ' tidak ditemukan.');
        }
        if ((int) (dilayani($x)[$loket]['id'] ?? 0) !== $kini) {
            throw new DomainException('Antrean baru saja berubah. Periksa nomor yang tampil, lalu tekan lagi.');
        }
        $calon = array_values(array_filter(menunggu($x), fn($a) => $id === null ? !belumWaktunya($a) : (int) $a['id'] === $id))[0]
            ?? throw new DomainException($id === null ? 'Tidak ada yang menunggu.' : 'Nomor itu sudah tidak menunggu.');
        $waktu = date('Y-m-d H:i:s');
        q("UPDATE antrean SET status = 'selesai', selesai = ? WHERE id = ?", [$waktu, $kini]);
        q("UPDATE antrean SET status = 'dipanggil', loket = ?, dipanggil = ? WHERE id = ?", [$loket, $waktu, $calon['id']]);
        return baris('SELECT * FROM antrean WHERE id = ?', [$calon['id']]);
    });
}

/** Mengubah status satu antrean milik usaha ini. Mengembalikan false bila statusnya sudah berubah lebih dulu. */
function ubahStatus(array $x, int $id, string $aksi): bool
{
    [$dari, $set] = match ($aksi) {
        'selesai' => ['dipanggil', "status = 'selesai', selesai = :w"],
        'lewat' => ['dipanggil', "status = 'lewat', selesai = :w"],
        'ulang' => ['dipanggil', 'dipanggil = :w'],
        'batal' => ['menunggu', "status = 'batal', selesai = :w"],
        'kembali' => ['lewat', "status = 'menunggu', loket = NULL, dipanggil = NULL, selesai = NULL"],
    };
    $p = ['id' => $id, 'u' => $x['id'], 's' => $dari, 't' => date('Y-m-d')] + (str_contains($set, ':w') ? ['w' => date('Y-m-d H:i:s')] : []);
    return q("UPDATE antrean SET $set WHERE id = :id AND usaha_id = :u AND status = :s AND tanggal >= :t", $p)->rowCount() === 1;
}

/** [orang di depan, perkiraan menit] untuk antrean yang akan masuk ($a null) atau yang sudah menunggu hari ini. */
function perkiraan(array $x, ?array $a = null): array
{
    $depan = 0;
    $nanti = [];
    foreach (menunggu($x) as $m) {
        if ($a && $m['id'] == $a['id']) {
            break;
        }
        if (belumWaktunya($m)) {
            $nanti[] = $m;
        } else {
            $depan++;
        }
    }
    $lama = function (int $depan) use ($x): int {
        $kosong = max(0, $x['petugas'] - count(dilayani($x)));
        return $depan < $kosong ? 0 : (intdiv($depan - $kosong, (int) $x['petugas']) + 1) * $x['menit'];
    };
    if (!$a || $a['jenis'] === 'antre') {
        // Booking yang jamnya tiba selagi menunggu akan dipanggil lebih dulu.
        $nanti = $a ? array_filter(menunggu($x), 'belumWaktunya') : $nanti;
        $batas = date('Y-m-d H:i', time() + $lama($depan) * 60);
        $depan += count(array_filter($nanti, fn($m) => $m['tanggal'] . ' ' . $m['jam'] < $batas));
    }
    return [$depan, $lama($depan)];
}

function pesanWa(array $x, array $a): string
{
    $isi = $a['jenis'] === 'booking'
        ? 'mengingatkan booking Anda di ' . $x['nama'] . ' pada ' . hariTgl($a['tanggal']) . ' jam ' . $a['jam'] . '.'
        : 'giliran Anda di ' . $x['nama'] . ' sebentar lagi. Mohon bersiap.';
    return "Halo {$a['nama']}, $isi\n\nNomor Anda: " . kode($a) . "\nPantau di sini: " . url('tiket.php?t=' . $a['token']);
}

function buatSlug(string $nama): string
{
    $dasar = trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($nama)), '-'), 0, 40), '-');
    $s = strlen($dasar) < 3 ? "usaha-$dasar" : $dasar;
    $s = trim($s, '-');
    while (nilai('SELECT 1 FROM usaha WHERE slug = ?', [$s])) {
        $s = trim($dasar, '-') . '-' . random_int(1000, 9999);
    }
    return trim($s, '-');
}
