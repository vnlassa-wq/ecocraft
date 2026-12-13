<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_login']) && !empty($_SESSION['user_login'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_user = trim($_POST['nama_user'] ?? '');
    $password  = trim($_POST['password'] ?? '');

    if ($nama_user === '') {
        $error = 'Silakan masukkan nama pengguna bebas.';
    } elseif ($password === '' || !preg_match('/^[0-9]+$/', $password)) {
        $error = 'Password bebas, tetapi harus berupa angka saja (contoh: 123, 2026, 888).';
    } else {
        $nama_aman = mysqli_real_escape_string($conn, $nama_user);
        $pin_aman  = mysqli_real_escape_string($conn, $password);

        $cek = mysqli_query($conn, "SELECT id, nama_pengguna FROM users WHERE nama_pengguna = '$nama_aman' LIMIT 1");
        if ($cek && mysqli_num_rows($cek) > 0) {
            mysqli_query($conn, "UPDATE users SET pin_angka = '$pin_aman' WHERE nama_pengguna = '$nama_aman'");
        } else {
            mysqli_query($conn, "INSERT INTO users (nama_pengguna, pin_angka, role_label) VALUES ('$nama_aman', '$pin_aman', 'Pengelola Sampah')");
        }

        $_SESSION['user_login'] = $nama_user;
        $_SESSION['pin_login']  = $password;

        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — EcoCraft Sampah & Kerajinan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg">
                EC
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-900">EcoCraft Dash</h1>
                <p class="text-xs text-slate-500">Pengelolaan Sampah Organik & Anorganik</p>
            </div>
        </div>

        <div class="mb-5 p-3.5 rounded-xl bg-indigo-50 border border-indigo-100 text-xs text-indigo-800">
            <strong>Akses Terbuka:</strong> Siapa saja boleh masuk dengan nama bebas, dan password bebas menggunakan <strong>angka apa saja</strong>.
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-700">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pengguna (Bebas)</label>
                <input
                    type="text"
                    name="nama_user"
                    required
                    placeholder="Contoh: Raka Pratama atau Tamu 01"
                    value="<?= htmlspecialchars($_POST['nama_user'] ?? '') ?>"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password (Bebas Angka Apa Saja)</label>
                <input
                    type="password"
                    name="password"
                    inputmode="numeric"
                    pattern="[0-9]+"
                    required
                    placeholder="Contoh: 12345"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm"
                >
            </div>

            <button
                type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm transition cursor-pointer"
            >
                Masuk ke Dashboard
            </button>
        </form>
    </div>
</body>
</html>
