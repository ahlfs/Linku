# Linku (PHP Native Bookmark Manager)

Linku adalah pengelola bookmark dan tautan web premium yang dideploy secara lokal. Sistem ini dibuat menggunakan **PHP Native** murni dengan arsitektur file datar (*flat file structure*) yang sederhana, andal, mudah dideploy pada XAMPP, dan memiliki performa sangat cepat.

---

## 🚀 Fitur Utama

- **Authentication & Workspace:** Manajemen registrasi, login, logout, dan pembuatan workspace personal otomatis.
- **Physical Folder Design:** Desain visual folder seperti map folder sungguhan dengan tab warna dinamis (sesuai pilihan warna) dan seluruh bagian folder dapat diklik untuk navigasi.
- **Link Metadata Scraping:** Menangkap judul web dan favicon secara otomatis seketika saat Anda memasukkan tautan baru (tanpa preview screenshot untuk menghemat memori).
- **Label / Tags:** Tandai bookmark dengan tag kustom menggunakan input relasi instan (autocomplete support).
- **Recent, Favorites, Archive & Trash:** Kelola riwayat tautan Anda dengan layout multi-fitur (Grid vs. List) dan soft delete.
- **Dynamic Search:** Cari folder, tautan, atau tag di seluruh workspace secara instan dengan pencarian cepat berbasis klausa LIKE Medoo.
- **Stats Tracking (Dikunjungi vs Dibuka):** 
  - *Dikunjungi:* Berapa kali tombol "Buka Website" diklik (diarahkan melalui API perantara untuk mencatat kunjungan).
  - *Dibuka:* Berapa kali halaman detail bookmark diakses di aplikasi.
- **Zona Waktu WIB:** Waktu sistem telah disesuaikan secara default ke Waktu Indonesia Barat (WIB / Asia/Jakarta).

---

## 📦 Library & Dependency yang Digunakan

Proyek PHP Native ini menggunakan beberapa library eksternal yang diinstal melalui **Composer** untuk membantu performa backend dan keamanan database:

1. **`catfan/medoo` (^2.1)**
   - **Fungsi:** Database query builder yang sangat ringan dan aman. Memudahkan manipulasi data (CRUD) dengan PDO dan mencegah celah keamanan SQL Injection melalui *prepared statements* secara otomatis.
2. **`vlucas/phpdotenv` (^5.6)**
   - **Fungsi:** Membaca variabel konfigurasi lingkungan dari file `.env`. Menjaga data sensitif (seperti kredensial database) tetap aman di luar kode program.
3. **`guzzlehttp/guzzle` (^7.8)**
   - **Fungsi:** HTTP client standar industri untuk PHP. Digunakan oleh modul pencakar metadata (`scraper.php`) untuk melakukan request secara asinkronus dan aman.

---

## 🛠️ Cara Instalasi & Menjalankan

1. **Persiapan Database:**
   - Buat database baru di MySQL (misal: `linku`).
   - Impor file database **`database.sql`** yang disediakan langsung ke dalam database tersebut melalui phpMyAdmin / MySQL CLI.

2. **Konfigurasi Lingkungan (`.env`):**
   - Salin file `.env` dan sesuaikan kredensial database Anda:
     ```env
     APP_NAME=Linku
     APP_ENV=local
     APP_DEBUG=true
     APP_URL=http://localhost/Linku/

     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=linku
     DB_USERNAME=root
     DB_PASSWORD=
     ```

3. **Instalasi Dependency:**
   - Jalankan perintah berikut di root folder proyek (`c:\xampp\htdocs\Linku`):
     ```bash
     composer install
     ```

4. **Jalankan Aplikasi:**
   - Pindahkan folder proyek ke direktori `htdocs` di XAMPP Anda.
   - Buka Apache & MySQL di control panel XAMPP Anda.
   - Akses aplikasi melalui browser di alamat: `http://localhost/Linku/` (atau jalankan server internal PHP dengan `php -S localhost:8000`).

---

## 📂 Struktur Direktori Proyek

```text
Linku/
├── assets/                  # CSS, JS, Ikon, dan Media Visual
│   ├── icons/               # Ikon logo aplikasi (linku-icon.png)
│   └── images/              # Media pendukung lainnya
├── includes/                # Komponen Layout HTML Reusable
│   ├── header.php           # Header Layout, Favicon, Tailwind Play CDN & SweetAlert
│   ├── sidebar.php          # Sidebar & Navbar Top (Logo Brand Linku)
│   └── footer.php           # Modals Global, JS Handlers, & Footer Layout
├── storage/logs/            # Folder Logs Aplikasi
├── vendor/                  # Folder Composer Dependencies (Auto-generated)
├── api.php                  # Controller AJAX & Aksi Form (Termasuk Redirection Kunjungan)
├── archive.php              # View Arsip Tautan
├── composer.json            # Daftar Library Dependencies
├── database.sql             # Skema Struktur Database MySQL (Untuk Impor Manual)
├── dashboard.php            # View Beranda Utama (Workspace Drive)
├── db.php                   # Bootstrapper, Zona Waktu WIB & Koneksi Database (Medoo)
├── favicon.ico              # Favicon resmi aplikasi Linku
├── favorites.php            # View Tautan Favorit
├── folder.php               # View Detail Folder (Subfolder & Tautan)
├── index.php                # View Landing Page Utama
├── link.php                 # View Detail Tautan (Catatan, Statistik & Tags)
├── login.php                # View & Logic Form Masuk
├── logout.php               # Logic Keluar Sistem
├── recent.php               # View Tautan Baru Diakses
├── register.php             # View & Logic Form Daftar
├── scraper.php              # Modul Pencakar Metadata Web (Judul & Favicon)
└── trash.php                # View Manajemen Tempat Sampah
```
