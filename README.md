# EcoCraft — Sistem Pengelolaan Sampah Organik & Anorganik menjadi Kerajinan Tangan

## Isi Paket
- `database.sql` — Skema database MySQL (`ecocraft_db`) dan data awal contoh.
- `koneksi.php` — Koneksi PHP ke MySQL (`mysqli`) dan manajemen session.
- `index.php` — Pengalihan otomatis ke `dashboard.php` (jika sudah login) atau `login.php`.
- `login.php` — Login bebas untuk siapa saja dengan password angka apa saja.
- `logout.php` — Menghapus session dan kembali ke `login.php`.
- `dashboard.php` — Dashboard utama dengan grafik tren bulanan, kategori terlaris, pencarian, tambah transaksi, dan ekspor laporan CSV.

## Cara Menjalankan di XAMPP
1. Ekstrak file ZIP ini ke folder `C:\xampp\htdocs\ecocraft\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu jalankan/impor isi file `database.sql`.
4. Buka `http://localhost/ecocraft/index.php` di browser.
