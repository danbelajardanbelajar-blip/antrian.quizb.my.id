<?php
declare(strict_types=1);

function midtransSiap(): bool { return env('MIDTRANS_SERVER_KEY') !== ''; }

function midtransPanggil(string $jalur, ?array $isi = null, bool $snap = false): ?array
{
    $sb = env('MIDTRANS_MODE', 'sandbox') === 'production' ? '' : 'sandbox.';
    $ch = curl_init(($snap ? "https://app.{$sb}midtrans.com/snap/v1/" : "https://api.{$sb}midtrans.com/v2/") . $jalur);
    $header = ['Accept: application/json', 'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode(env('MIDTRANS_SERVER_KEY') . ':')];
    if ($isi) {
        // Akun Midtrans yang sama bisa dipakai beberapa aplikasi; notifikasi ini harus ke sini.
        $header[] = 'X-Override-Notification: ' . url('webhook_midtrans.php');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($isi)]);
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_HTTPHEADER => $header]);
    $r = curl_exec($ch);
    if ($r === false) {
        error_log('Midtrans: ' . curl_error($ch));
    }
    $d = json_decode((string) $r, true);
    return is_array($d) ? $d : null;
}

/** Membuat tagihan langganan; mengembalikan alamat halaman bayar, atau null bila gagal. */
function buatCheckout(array $u, string $kode): ?string
{
    $p = PAKET[$kode];
    $order = 'GL-' . $u['id'] . '-' . time() . '-' . random_int(100, 999);
    // Dicatat dulu, supaya notifikasi yang datang cepat tetap menemukan pesanannya.
    q('INSERT INTO langganan_bayar (user_id, order_id, paket, hari, jumlah, dibuat) VALUES (?,?,?,?,?,?)',
        [$u['id'], $order, $kode, $p['hari'], $p['harga'], sekarang()]);
    $r = midtransPanggil('transactions', [
        'transaction_details' => ['order_id' => $order, 'gross_amount' => $p['harga']],
        'item_details' => [['id' => $kode, 'price' => $p['harga'], 'quantity' => 1, 'name' => APP_NAMA . ' ' . $p['nama']]],
        'customer_details' => ['first_name' => $u['nama']] + ($u['email'] !== '' ? ['email' => $u['email']] : []),
        'callbacks' => ['finish' => url('billing.php')],
    ], true);
    if (empty($r['redirect_url'])) {
        error_log('Midtrans checkout: ' . json_encode($r));
        q("UPDATE langganan_bayar SET status = 'FAILED' WHERE order_id = ?", [$order]);
        return null;
    }
    q('UPDATE langganan_bayar SET checkout_url = ? WHERE order_id = ?', [$r['redirect_url'], $order]);
    return $r['redirect_url'];
}

function tandaTanganSah(array $d): bool
{
    $s = fn($k) => is_scalar($d[$k] ?? null) ? (string) $d[$k] : '';
    return midtransSiap() && hash_equals(
        hash('sha512', $s('order_id') . $s('status_code') . $s('gross_amount') . env('MIDTRANS_SERVER_KEY')), $s('signature_key'));
}

/** Menerapkan status terverifikasi. Aman dipanggil berulang: masa Pro hanya bertambah sekali. */
function terapkanStatus(array $b, array $d): string
{
    $s = strtolower((string) ($d['transaction_status'] ?? ''));
    $fraud = strtolower((string) ($d['fraud_status'] ?? 'accept'));
    $baru = match (true) {
        $s === 'settlement', $s === 'capture' && $fraud === 'accept' => 'PAID',
        $s === 'expire' => 'EXPIRED',
        in_array($s, ['cancel', 'deny', 'failure'], true) => 'FAILED',
        $s === 'refund' => 'REFUND',
        default => null,
    };
    if (!$baru) {
        return $b['status'];
    }
    if ($baru === 'PAID') {
        if ((int) round((float) ($d['gross_amount'] ?? 0)) !== (int) $b['jumlah']) {
            error_log("Midtrans: nominal {$b['order_id']} tidak cocok");
            return $b['status'];
        }
        transaksi(function () use ($b, $d) {
            $n = q("UPDATE langganan_bayar SET status = 'PAID', metode = ?, dibayar = ? WHERE id = ? AND status NOT IN ('PAID','REFUND')",
                [substr((string) ($d['payment_type'] ?? ''), 0, 40), sekarang(), $b['id']])->rowCount();
            if ($n === 1) {
                tambahPro((int) $b['user_id'], (int) $b['hari']);
            }
        });
    } elseif ($baru === 'REFUND') {
        q("UPDATE langganan_bayar SET status = 'REFUND' WHERE id = ?", [$b['id']]);
    } else {
        q("UPDATE langganan_bayar SET status = ? WHERE id = ? AND status = 'UNPAID'", [$baru, $b['id']]);
    }
    return (string) nilai('SELECT status FROM langganan_bayar WHERE id = ?', [$b['id']]);
}

/** Masa Pro disambung dari sisa masa Pro, jadi membayar lebih awal tidak merugikan. */
function tambahPro(int $uid, int $hari): void
{
    $u = baris('SELECT pro_sampai FROM users WHERE id = ?', [$uid]);
    $mulai = max(sekarang(), $u['pro_sampai'] ?? '');
    q('UPDATE users SET pro_sampai = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime("$mulai +$hari days")), $uid]);
}

function cekKeMidtrans(array $b): string
{
    $d = midtransPanggil(rawurlencode($b['order_id']) . '/status');
    return $d && ($d['order_id'] ?? '') === $b['order_id'] ? terapkanStatus($b, $d) : $b['status'];
}
