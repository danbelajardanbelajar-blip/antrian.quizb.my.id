<?php
// Akun demo: setiap pengunjung mendapat usaha contoh sendiri, yang dihapus setelah JAM_DEMO.
declare(strict_types=1);

const MAKS_DEMO = 200;

/** Membuat akun demo beserta isinya dan mengembalikan id-nya; DomainException bila demo sedang penuh. */
function buatAkunDemo(): int
{
    q("DELETE FROM users WHERE google_id LIKE 'demo-%' AND dibuat < ?", [sekarang(-JAM_DEMO * 3600)]);
    if ((int) nilai("SELECT COUNT(*) FROM users WHERE google_id LIKE 'demo-%'") >= MAKS_DEMO) {
        throw new DomainException('Demo sedang ramai. Coba lagi nanti, atau masuk dengan Google.');
    }
    return transaksi(function () {
        // Bukan id Google asli, jadi akun ini hanya bisa dibuka dari sesi yang membuatnya.
        q('INSERT INTO users (google_id, email, nama, pro_sampai, dibuat) VALUES (?,?,?,?,?)', ['demo-' . token(), '', 'Pemilik Demo', sekarang((JAM_DEMO + 1) * 3600), sekarang()]);
        $uid = (int) db()->lastInsertId();
        // Buka sepanjang hari, supaya demo bisa dicoba jam berapa pun.
        q('INSERT INTO usaha (pemilik_id, nama, slug, alamat, sebutan, petugas, menit, layanan, jam, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$uid, 'Barbershop Contoh', 'demo-' . substr(token(), 0, 8), 'Data contoh, bukan usaha sungguhan', 'Kursi', 2, 30, "Potong rambut\nCukur jenggot\nPotong dan cuci",
                json_encode(array_fill_keys(range(1, 7), ['00:00', '23:59'])), sekarang()]);
        $id = (int) db()->lastInsertId();
        $lalu = fn(int $menit) => date('Y-m-d H:i:s', max(strtotime('today'), time() - $menit * 60));
        $n = ['antre' => 0, 'booking' => 0];
        // Nomor WA sengaja kosong: nomor karangan bisa saja milik orang sungguhan.
        $isi = function (string $tgl, ?string $jam, string $nama, string $layanan, string $status = 'menunggu', ?int $loket = null, int $datang = 0, int $panggil = 0, int $selesai = 0) use ($id, $lalu, &$n) {
            $jenis = $jam ? 'booking' : 'antre';
            q('INSERT INTO antrean (usaha_id, tanggal, jenis, nomor, jam, nama, layanan, status, loket, token, dipanggil, selesai, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$id, $tgl, $jenis, ++$n[$jenis], $jam, $nama, $layanan, $status, $loket, token(), $panggil ? $lalu($panggil) : null, $selesai ? $lalu($selesai) : null, $lalu($datang)]);
        };
        $ini = date('Y-m-d');
        $isi($ini, null, 'Budi', 'Potong rambut', 'selesai', 1, 95, 80, 52);
        $isi($ini, null, 'Joko', 'Cukur jenggot', 'selesai', 2, 90, 72, 40);
        $isi($ini, null, 'Agus', 'Potong rambut', 'lewat', 1, 70, 52, 49);
        $isi($ini, null, 'Hendra', 'Potong dan cuci', 'dipanggil', 1, 60, 18);
        $isi($ini, null, 'Yanto', 'Potong rambut', 'dipanggil', 2, 44, 6);
        $isi($ini, null, 'Rizal', 'Potong rambut', datang: 31);
        $isi($ini, null, 'Dimas', 'Cukur jenggot', datang: 22);
        $isi($ini, null, 'Fajar', 'Potong dan cuci', datang: 9);
        $nanti = date('H', time() + 7200) . ':00';
        if ($nanti > date('H:i')) {
            $isi($ini, $nanti, 'Bayu', 'Potong dan cuci', datang: 200);
        }
        $n['booking'] = 0;
        $besok = date('Y-m-d', strtotime('+1 day'));
        $isi($besok, '10:00', 'Andi', 'Potong rambut', datang: 30);
        $isi($besok, '10:30', 'Slamet', 'Potong rambut', datang: 25);
        return $uid;
    });
}
