<?php
require_once 'koneksi.php';

if (!isset($_SESSION['user_login']) || empty($_SESSION['user_login'])) {
    header('Location: login.php');
    exit;
}

$nama_user = $_SESSION['user_login'];
$inisial   = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nama_user), 0, 2));
if ($inisial === '') {
    $inisial = 'US';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah_transaksi') {
    $penyetor  = mysqli_real_escape_string($conn, trim($_POST['nama_penyetor'] ?? 'Warga'));
    $jenis     = mysqli_real_escape_string($conn, $_POST['jenis_sampah'] ?? 'Anorganik');
    $kategori  = mysqli_real_escape_string($conn, $_POST['kategori_karya'] ?? 'Kerajinan Anorganik');
    $karya     = mysqli_real_escape_string($conn, trim($_POST['nama_karya'] ?? 'Karya Daur Ulang'));
    $berat     = floatval($_POST['berat_kg'] ?? 1);
    $nilai     = floatval($_POST['nilai_rupiah'] ?? 0);
    $tanggal   = mysqli_real_escape_string($conn, $_POST['tanggal_input'] ?? date('Y-m-d'));
    $bulan_ke  = intval(date('n', strtotime($tanggal)));
    $tahun_ke  = intval(date('Y', strtotime($tanggal)));
    $kode_trx  = 'TRX-' . date('Ymd-His') . '-' . rand(10, 99);

    if ($penyetor !== '' && $karya !== '' && $berat > 0 && $nilai >= 0) {
        mysqli_query($conn, "
            INSERT INTO transaksi_sampah
            (kode_transaksi, nama_penyetor, jenis_sampah, kategori_karya, nama_karya, berat_kg, nilai_rupiah, bulan_ke, tahun_ke, tanggal_input)
            VALUES
            ('$kode_trx', '$penyetor', '$jenis', '$kategori', '$karya', $berat, $nilai, $bulan_ke, $tahun_ke, '$tanggal')
        ");
    }
    header('Location: dashboard.php?tahun=' . $tahun_ke);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=laporan_sampah_kerajinan_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Transaksi', 'Penyetor', 'Jenis Sampah', 'Kategori Karya', 'Nama Karya', 'Berat (Kg)', 'Nilai (Rp)', 'Tanggal']);
    $res_csv = mysqli_query($conn, "SELECT kode_transaksi, nama_penyetor, jenis_sampah, kategori_karya, nama_karya, berat_kg, nilai_rupiah, tanggal_input FROM transaksi_sampah ORDER BY id DESC");
    while ($row = mysqli_fetch_assoc($res_csv)) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$tahun_aktif = intval($_GET['tahun'] ?? 2026);
$cari        = trim($_GET['q'] ?? '');
$menu_aktif  = $_GET['menu'] ?? 'ringkasan';

$where_tahun = "WHERE tahun_ke = $tahun_aktif";
if ($cari !== '') {
    $cari_esc = mysqli_real_escape_string($conn, $cari);
    $where_tahun .= " AND (nama_penyetor LIKE '%$cari_esc%' OR nama_karya LIKE '%$cari_esc%' OR kode_transaksi LIKE '%$cari_esc%' OR kategori_karya LIKE '%$cari_esc%')";
}

$q_sum = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(nilai_rupiah), 0) AS total_pendapatan,
        COUNT(*) AS total_pesanan,
        COUNT(DISTINCT nama_penyetor) AS pelanggan_aktif,
        COALESCE(SUM(berat_kg), 0) AS total_berat
    FROM transaksi_sampah
    $where_tahun
");
$kpi = mysqli_fetch_assoc($q_sum);

$total_pendapatan = floatval($kpi['total_pendapatan'] ?? 0);
$total_pesanan    = intval($kpi['total_pesanan'] ?? 0);
$pelanggan_aktif  = intval($kpi['pelanggan_aktif'] ?? 0);
$total_berat      = floatval($kpi['total_berat'] ?? 0);
$tingkat_konversi = $total_pesanan > 0 ? round(min(99.9, ($total_pesanan / max(1, $pelanggan_aktif)) * 1.45), 2) : 4.68;

$bulanan = array_fill(1, 12, 0.0);
$q_bulan = mysqli_query($conn, "
    SELECT bulan_ke, COALESCE(SUM(nilai_rupiah), 0) AS total_bulan
    FROM transaksi_sampah
    $where_tahun
    GROUP BY bulan_ke
");
while ($b = mysqli_fetch_assoc($q_bulan)) {
    $bulanan[intval($b['bulan_ke'])] = floatval($b['total_bulan']) / 1000000;
}

$kategori_map = [
    'Kerajinan Anorganik'    => 0,
    'Kompos & Pupuk Organik' => 0,
    'Dekorasi & Anyaman'     => 0,
];
$q_kat = mysqli_query($conn, "
    SELECT kategori_karya, COALESCE(SUM(nilai_rupiah), 0) AS total_kat
    FROM transaksi_sampah
    $where_tahun
    GROUP BY kategori_karya
");
while ($k = mysqli_fetch_assoc($q_kat)) {
    $nama_kat = $k['kategori_karya'];
    if (isset($kategori_map[$nama_kat])) {
        $kategori_map[$nama_kat] = floatval($k['total_kat']);
    }
}
$total_kat_nilai = array_sum($kategori_map);
if ($total_kat_nilai <= 0) {
    $total_kat_nilai = 1;
}

$q_list = mysqli_query($conn, "
    SELECT * FROM transaksi_sampah
    $where_tahun
    ORDER BY tanggal_input DESC, id DESC
    LIMIT 10
");
$daftar_transaksi = [];
while ($r = mysqli_fetch_assoc($q_list)) {
    $daftar_transaksi[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoCraft — Dashboard Pengelolaan Sampah & Kerajinan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex">

    <aside class="w-64 bg-white border-r border-slate-200 flex-shrink-0 hidden md:flex flex-col justify-between">
        <div>
            <div class="h-16 px-5 flex items-center gap-3 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold text-sm">
                    EC
                </div>
                <span class="font-bold text-lg tracking-tight text-slate-900">EcoCraft</span>
            </div>

            <div class="px-4 pt-5">
                <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase mb-2">Menu Utama</p>
                <nav class="space-y-1 text-sm">
                    <a href="dashboard.php?menu=ringkasan&tahun=<?= $tahun_aktif ?>" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium <?= $menu_aktif === 'ringkasan' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50' ?>">
                        <span>Beranda / Ringkasan</span>
                    </a>
                    <a href="dashboard.php?menu=penjualan&tahun=<?= $tahun_aktif ?>" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium <?= $menu_aktif === 'penjualan' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50' ?>">
                        <span>Penjualan</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 font-semibold">+12%</span>
                    </a>
                    <a href="dashboard.php?menu=produk&tahun=<?= $tahun_aktif ?>" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium <?= $menu_aktif === 'produk' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50' ?>">
                        <span>Produk Kerajinan</span>
                    </a>
                    <a href="dashboard.php?menu=pelanggan&tahun=<?= $tahun_aktif ?>" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium <?= $menu_aktif === 'pelanggan' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50' ?>">
                        <span>Penyetor & Mitra</span>
                    </a>
                    <a href="dashboard.php?export=csv" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-50">
                        <span>Laporan</span>
                    </a>
                </nav>

                <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase mt-7 mb-2">Sistem</p>
                <nav class="space-y-1 text-sm">
                    <a href="logout.php" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-rose-600 hover:bg-rose-50">
                        <span>Logout (Keluar)</span>
                    </a>
                </nav>
            </div>
        </div>

        <div class="p-4 border-t border-slate-100 text-xs text-slate-500">
            Organik & Anorganik → Karya bernilai jual.
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-8 flex items-center justify-between gap-4">
            <form method="GET" action="dashboard.php" class="flex-1 max-w-md">
                <input type="hidden" name="tahun" value="<?= $tahun_aktif ?>">
                <input
                    type="text"
                    name="q"
                    value="<?= htmlspecialchars($cari) ?>"
                    placeholder="Cari karya, penyetor, atau ID transaksi..."
                    class="w-full bg-slate-100 border border-transparent focus:border-indigo-300 focus:bg-white rounded-xl px-4 py-2 text-sm focus:outline-none"
                >
            </form>

            <div class="flex items-center gap-3">
                <a href="logout.php" class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:bg-slate-100 border border-slate-200">
                    Logout
                </a>
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-full bg-indigo-600 text-white font-semibold text-xs flex items-center justify-center">
                        <?= htmlspecialchars($inisial) ?>
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($nama_user) ?></div>
                        <div class="text-[11px] text-slate-400">Pengelola EcoCraft</div>
                    </div>
                </div>
            </div>
        </header>

        <main class="p-4 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Beranda / Ringkasan</h1>
                    <p class="text-sm text-slate-500">Pantau pengolahan sampah organik & anorganik menjadi produk kerajinan secara real-time.</p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="dashboard.php?export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-sm font-medium text-slate-700">
                        Unduh Laporan
                    </a>
                    <button
                        type="button"
                        onclick="document.getElementById('modalTransaksi').classList.remove('hidden')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-sm font-semibold text-white cursor-pointer"
                    >
                        + Transaksi Baru
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-medium text-slate-500">Total Pendapatan</span>
                        <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold">Rp</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 mb-2">
                        Rp <?= number_format($total_pendapatan / 1000000, 1, ',', '.') ?> Jt
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 font-semibold">↗ +14.2%</span>
                        <span class="text-slate-400">Hasil karya & kompos</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-medium text-slate-500">Total Batch / Karya</span>
                        <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center text-xs font-bold">Kg</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 mb-2">
                        <?= number_format($total_pesanan, 0, ',', '.') ?> <span class="text-sm font-medium text-slate-500">(<?= number_format($total_berat, 1, ',', '.') ?> kg)</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 font-semibold">↗ +8.4%</span>
                        <span class="text-slate-400">Sampah terkelola tahun <?= $tahun_aktif ?></span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-medium text-slate-500">Penyetor Aktif</span>
                        <span class="w-8 h-8 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center text-xs font-bold">Usr</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 mb-2">
                        <?= number_format($pelanggan_aktif, 0, ',', '.') ?>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 font-semibold">↗ +19.1%</span>
                        <span class="text-slate-400">Warga & pengrajin mitra</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-medium text-slate-500">Tingkat Konversi</span>
                        <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">%</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 mb-2">
                        <?= number_format($tingkat_konversi, 2, ',', '.') ?>%
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 font-semibold">↘ -0.4%</span>
                        <span class="text-slate-400">Target olahan: 5,00%</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Tren Penjualan Bulanan</h2>
                            <p class="text-xs text-slate-400">Perbandingan hasil olahan sampah menjadi karya (dalam Juta Rp)</p>
                        </div>
                        <form method="GET" action="dashboard.php">
                            <select name="tahun" onchange="this.form.submit()" class="text-xs font-medium border border-slate-200 rounded-lg px-3 py-1.5 bg-white">
                                <option value="2026" <?= $tahun_aktif === 2026 ? 'selected' : '' ?>>Tahun 2026</option>
                                <option value="2025" <?= $tahun_aktif === 2025 ? 'selected' : '' ?>>Tahun 2025</option>
                            </select>
                        </form>
                    </div>
                    <div class="h-64">
                        <canvas id="lineChart"></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6">
                    <h2 class="text-base font-bold text-slate-900">Kategori Terlaris</h2>
                    <p class="text-xs text-slate-400 mb-4">Distribusi hasil karya organik & anorganik</p>
                    <div class="h-44 flex items-center justify-center mb-4">
                        <canvas id="donutChart"></canvas>
                    </div>
                    <div class="space-y-2.5 text-xs">
                        <?php
                        $colors = ['#4f46e5', '#06b6d4', '#10b981'];
                        $idx = 0;
                        foreach ($kategori_map as $nama_k => $nilai_k):
                            $persen = round(($nilai_k / $total_kat_nilai) * 100);
                        ?>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: <?= $colors[$idx] ?>"></span>
                                    <span class="text-slate-600 font-medium"><?= htmlspecialchars($nama_k) ?></span>
                                </div>
                                <span class="font-bold text-slate-800"><?= $persen ?>%</span>
                            </div>
                        <?php
                            $idx++;
                        endforeach;
                        ?>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-6">
                <h2 class="text-base font-bold text-slate-900 mb-1">Data Pengelolaan Sampah & Hasil Kerajinan</h2>
                <p class="text-xs text-slate-400 mb-4">Catatan setoran sampah organik & anorganik beserta produk kerajinan yang dihasilkan.</p>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-xs text-slate-400 uppercase">
                                <th class="py-3 pr-4">Kode</th>
                                <th class="py-3 pr-4">Penyetor</th>
                                <th class="py-3 pr-4">Jenis</th>
                                <th class="py-3 pr-4">Hasil Karya / Olahan</th>
                                <th class="py-3 pr-4">Berat</th>
                                <th class="py-3 text-right">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (count($daftar_transaksi) === 0): ?>
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-slate-400">Belum ada data transaksi pada tahun ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar_transaksi as $trx): ?>
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 pr-4 font-mono text-xs text-slate-500"><?= htmlspecialchars($trx['kode_transaksi']) ?></td>
                                        <td class="py-3 pr-4 font-medium text-slate-800"><?= htmlspecialchars($trx['nama_penyetor']) ?></td>
                                        <td class="py-3 pr-4">
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $trx['jenis_sampah'] === 'Organik' ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' ?>">
                                                <?= htmlspecialchars($trx['jenis_sampah']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3 pr-4 text-slate-700"><?= htmlspecialchars($trx['nama_karya']) ?></td>
                                        <td class="py-3 pr-4 text-slate-600"><?= number_format($trx['berat_kg'], 1, ',', '.') ?> kg</td>
                                        <td class="py-3 text-right font-semibold text-slate-900">Rp <?= number_format($trx['nilai_rupiah'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div id="modalTransaksi" class="hidden fixed inset-0 bg-slate-900/40 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Tambah Olahan Sampah & Karya</h3>
                <button type="button" onclick="document.getElementById('modalTransaksi').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-sm cursor-pointer">Tutup</button>
            </div>

            <form method="POST" action="dashboard.php" class="space-y-3.5 text-sm">
                <input type="hidden" name="aksi" value="tambah_transaksi">

                <div>
                    <label class="block font-medium text-slate-700 mb-1">Nama Penyetor / Pengrajin</label>
                    <input type="text" name="nama_penyetor" required placeholder="Contoh: Raka Pratama" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Jenis Sampah</label>
                        <select name="jenis_sampah" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                            <option value="Anorganik">Anorganik</option>
                            <option value="Organik">Organik</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Berat Sampah (Kg)</label>
                        <input type="number" step="0.1" min="0.1" name="berat_kg" required value="5.0" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kategori Karya</label>
                    <select name="kategori_karya" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="Kerajinan Anorganik">Kerajinan Anorganik</option>
                        <option value="Kompos & Pupuk Organik">Kompos & Pupuk Organik</option>
                        <option value="Dekorasi & Anyaman">Dekorasi & Anyaman</option>
                    </select>
                </div>

                <div>
                    <label class="block font-medium text-slate-700 mb-1">Nama Hasil Karya / Produk</label>
                    <input type="text" name="nama_karya" required placeholder="Contoh: Tas Anyaman Botol Plastik" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nilai Jual (Rp)</label>
                        <input type="number" min="0" name="nilai_rupiah" required value="150000" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Tanggal</label>
                        <input type="date" name="tanggal_input" required value="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer">
                    Simpan ke Database
                </button>
            </form>
        </div>
    </div>

    <script>
        const lineCtx = document.getElementById('lineChart').getContext('2d');
        new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{
                    label: 'Pendapatan (Juta Rp)',
                    data: <?= json_encode(array_values($bulanan)) ?>,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#4f46e5',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: val => 'Rp ' + val + 'Jt' }
                    }
                }
            }
        });

        const donutCtx = document.getElementById('donutChart').getContext('2d');
        new Chart(donutCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($kategori_map)) ?>,
                datasets: [{
                    data: <?= json_encode(array_values($kategori_map)) ?>,
                    backgroundColor: ['#4f46e5', '#06b6d4', '#10b981'],
                    borderWidth: 0,
                    cutout: '72%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>
