<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/antrean.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/demo.php';
if (pengguna()) {
    ke('dashboard.php');
}
$gagal = '';
$google = env('GOOGLE_CLIENT_ID') !== '';
function ambilJson(string $alamat, array $opsi): array
{
    $ch = curl_init($alamat);
    curl_setopt_array($ch, $opsi + [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    return json_decode((string) curl_exec($ch), true) ?: [];
}
if (isset($_GET['code'])) {
    $state = $_GET['state'] ?? '';
    $cocok = is_string($state) && !empty($_SESSION['oauth']) && hash_equals($_SESSION['oauth'], $state);
    unset($_SESSION['oauth']);
    if ($cocok) {
        $t = ambilJson('https://oauth2.googleapis.com/token', [CURLOPT_POSTFIELDS => http_build_query([
            'code' => (string) $_GET['code'], 'client_id' => env('GOOGLE_CLIENT_ID'), 'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect_uri' => url('login.php'), 'grant_type' => 'authorization_code'])]);
        $g = isset($t['access_token']) ? ambilJson('https://openidconnect.googleapis.com/v1/userinfo',
            [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $t['access_token']]]) : [];
        // Email menentukan siapa admin, jadi harus sudah diverifikasi Google.
        if (!empty($g['sub']) && !empty($g['email']) && !empty($g['email_verified'])) {
            $email = strtolower($g['email']);
            $nama = mb_substr($g['name'] ?? $email, 0, 150);
            $uid = nilai('SELECT id FROM users WHERE google_id = ?', [$g['sub']]);
            if ($uid) {
                q('UPDATE users SET email = ?, nama = ?, avatar = ? WHERE id = ?', [$email, $nama, $g['picture'] ?? null, $uid]);
            } else {
                q('INSERT INTO users (google_id, email, nama, avatar, dibuat) VALUES (?,?,?,?,?)',
                    [$g['sub'], $email, $nama, $g['picture'] ?? null, sekarang()]);
                $uid = db()->lastInsertId();
            }
            if (env('ADMIN_EMAIL') !== '' && $email === strtolower(env('ADMIN_EMAIL'))) {
                q('UPDATE users SET is_admin = 1 WHERE id = ?', [$uid]);
            }
            mulaiSesi((int) $uid);
        }
        error_log('Login Google gagal: ' . ($t['error'] ?? 'profil tidak lengkap'));
    }
    $gagal = 'Gagal masuk dengan Google. Silakan coba lagi.';
}
$kirim = dikirim();
if ($kirim && ($_POST['aksi'] ?? '') === 'demo') {
    try {
        mulaiSesi(buatAkunDemo());
    } catch (DomainException $e) {
        $gagal = $e->getMessage();
    }
} elseif ($kirim && $google) {
    $_SESSION['oauth'] = bin2hex(random_bytes(16));
    ke('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => env('GOOGLE_CLIENT_ID'), 'redirect_uri' => url('login.php'),
        'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $_SESSION['oauth'], 'prompt' => 'select_account']));
}
kepala('Masuk', 'masuk', true);
?>
<section class="kartu"><img src="assets/ikon.svg" alt="" width="52" height="52"><h1>Masuk ke <?= APP_NAMA ?></h1><p class="antar">Atur antrean dan booking dari satu layar.</p>
<?php if ($gagal): ?><p class="pesan gagal" role="alert"><?= h($gagal) ?></p><?php endif ?>
<?php if ($google): ?><form method="post" action="login.php"><?= csrf() ?><button class="google lebar-penuh"><svg class="ikon-google" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.500c3.540 0 6.710 1.220 9.210 3.600l6.850-6.850C35.900 2.380 30.470 0 24 0 14.620 0 6.510 5.380 2.560 13.220l7.980 6.190C12.430 13.720 17.740 9.500 24 9.500z"/><path fill="#4285F4" d="M46.980 24.550c0-1.570-.15-3.090-.38-4.550H24v9.020h12.940c-.58 2.960-2.260 5.480-4.780 7.180l7.730 6c4.510-4.180 7.090-10.360 7.090-17.650z"/><path fill="#FBBC05" d="M10.530 28.590c-.48-1.450-.76-2.990-.76-4.590s.27-3.140.76-4.590l-7.980-6.190C.92 16.460 0 20.120 0 24c0 3.880.92 7.540 2.560 10.780l7.970-6.190z"/><path fill="#34A853" d="M24 48c6.480 0 11.930-2.130 15.890-5.810l-7.730-6c-2.150 1.450-4.920 2.300-8.160 2.300-6.260 0-11.570-4.220-13.470-9.910l-7.980 6.190C6.510 42.620 14.620 48 24 48z"/></svg>Masuk dengan Google</button></form>
<?php else: ?><p class="pesan gagal">Login Google belum diatur. Hubungi pengelola situs.</p><?php endif ?>
<div class="atau">atau</div>
<form method="post" action="login.php"><?= csrf() ?><button class="lebar-penuh" name="aksi" value="demo">Coba akun demo</button><small>Berisi data contoh, tanpa akun Google.</small></form>
<p class="catatan">Untuk pemilik usaha. Akun baru dibuat otomatis. Dengan masuk, Anda menyetujui <a href="syarat.php">syarat layanan</a> dan <a href="privasi.php">kebijakan privasi</a>.</p></section>
<p class="luar"><a href="index.php">Kembali ke halaman depan</a></p>
<?php kaki();
