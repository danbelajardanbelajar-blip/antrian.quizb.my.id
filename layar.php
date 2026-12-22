<?php
// Layar antrean untuk TV atau tablet. Hanya menampilkan nomor, tanpa nama, jadi boleh dibuka tanpa akun.
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
$x = muatUsaha('slug', is_string($_GET['u'] ?? null) ? $_GET['u'] : '') ?? berhenti(404, 'Layar ini tidak ditemukan. Periksa lagi linknya.');
$papan = function () use ($x) {
    $isi = dilayani($x);
    $baru = array_reduce($isi, fn($c, $a) => !$c || $a['dipanggil'] > $c['dipanggil'] ? $a : $c);
    $siap = array_values(array_filter(menunggu($x), fn($a) => !belumWaktunya($a)));
    ?><div class="tv-loket n<?= min(4, max(1, (int) $x['petugas'])) ?>"><?php for ($l = 1; $l <= max([(int) $x['petugas'], ...array_keys($isi)]); $l++): $a = $isi[$l] ?? null ?>
<section class="<?= $a ? ($a['id'] === $baru['id'] ? 'baru' : '') : 'kosong' ?>"<?php if ($a): ?> data-panggilan="<?= h($a['id'] . '|' . $a['dipanggil']) ?>" data-ucap="<?= h('Nomor antrean, ' . $a['jenis'][0] . ', ' . $a['nomor'] . ', silakan ke ' . tempat($x, $l)) ?>"<?php endif ?>><h2><?= h(tempat($x, $l)) ?></h2><p><?= $a ? kode($a) : '–' ?></p></section><?php endfor ?></div>
<div class="tv-nanti"><h2><?= $siap ? 'Berikutnya' : 'Tidak ada yang menunggu' ?></h2><?php foreach (array_slice($siap, 0, 6) as $a): ?><span><?= kode($a) ?></span><?php endforeach ?><?php if (count($siap) > 6): ?><small>+<?= count($siap) - 6 ?> lagi</small><?php endif ?></div><?php
};
bagianHidup($papan);
kepala('Layar ' . $x['nama'], 'layar', true);
?>
<header><h1><?= h($x['nama']) ?></h1><time data-jam="<?= ZONA[$x['zona']] ?>"><?= date('H:i') ?></time></header>
<main><?php hidup(3, $papan, 'tv-papan') ?></main>
<footer><img src="<?= qr(tautanUsaha($x)) ?>" alt=""><p><strong><?= $x['terima_antre'] ? 'Ambil nomor dari HP' : 'Booking dari HP' ?></strong><br><?= h(preg_replace('#^https?://#', '', tautanUsaha($x))) ?></p><button data-mulai><?= ikon('bunyi') ?>Mulai layar penuh dan suara</button></footer>
</body></html>
