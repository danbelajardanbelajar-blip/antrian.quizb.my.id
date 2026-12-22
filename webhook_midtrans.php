<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/midtrans.php';
header('Content-Type: application/json');
$d = json_decode((string) file_get_contents('php://input'), true);
$jawab = function (int $kode, string $pesan): never {
    http_response_code($kode);
    echo json_encode(['pesan' => $pesan]);
    exit;
};
if (!is_array($d) || !is_string($d['order_id'] ?? null)) {
    $jawab(400, 'data tidak sah');
}
$b = baris('SELECT * FROM langganan_bayar WHERE order_id = ?', [$d['order_id']]) ?? $jawab(404, 'pesanan tidak ada');
if (tandaTanganSah($d)) {
    terapkanStatus($b, $d);
    $jawab(200, 'ok');
}
// Kunci server bercakupan terbatas memakai tanda tangan lain; pastikan langsung ke Midtrans.
$asli = midtransSiap() ? midtransPanggil(rawurlencode($b['order_id']) . '/status') : null;
if (($asli['order_id'] ?? '') !== $b['order_id']) {
    $jawab(403, 'tidak terverifikasi');
}
terapkanStatus($b, $asli);
$jawab(200, 'ok');
