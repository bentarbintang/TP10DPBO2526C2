# Janji 

Saya Bentar Bintang Umeir dengan NIM 2509865 mengerjakan UAS dalam mata kuliah DPBO untuk 
keberkahanNya maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin

# Aksara Library

Aplikasi pengelolaan perpustakaan menggunakan PHP Native dengan pola Model-View-ViewModel (MVVM). Antarmuka menggunakan template HTML murni; ViewModel mengambil data, mengisi placeholder, dan melakukan escaping sebelum template ditampilkan.

## Fitur

- CRUD kategori, anggota, buku, dan peminjaman.
- Relasi buku-kategori serta peminjaman-anggota dan peminjaman-buku.
- Validasi input, prepared statement PDO, escaping HTML, dan perlindungan CSRF untuk perubahan data.
- Penghapusan kategori, anggota, atau buku yang masih dipakai data lain ditolak oleh foreign key.

## Persyaratan

- PHP 8.0+ dengan ekstensi PDO MySQL dan mbstring.
- MySQL/MariaDB (misalnya melalui XAMPP).

## Menjalankan aplikasi

1. Salin folder proyek ke `C:\xampp\htdocs\Dpbo\TP10DPBO2526C2`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin, lalu impor `database/library.sql`. Skrip membuat basis data `aksara_library` beserta data contoh.
4. Sesuaikan koneksi pada `config/database.php` melalui environment variable `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` jika konfigurasi MySQL berbeda. Nilai bawaan memakai `localhost`, `aksara_library`, `root`, dan password kosong.
5. Buka `http://localhost/Dpbo/TP10DPBO2526C2/`.

## Struktur MVVM

- `Models/`: operasi data PDO untuk setiap tabel.
- `ViewModels/`: aturan input, mengambil data Model, dan mengikat hasilnya ke HTML.
- `Views/`: layout dan formulir/daftar HTML murni tanpa kode PHP.
- `config/`: koneksi basis data.
- `database/library.sql`: definisi tabel, relasi, dan data contoh.
- `dokumentasi/`: panduan ringkas untuk menyiapkan bukti demonstrasi.

## Skema

| Tabel | Kolom utama | Relasi |
|---|---|---|
| `categories` | nama, deskripsi | Satu kategori memiliki banyak buku |
| `books` | kategori, judul, penulis, ISBN, tahun, eksemplar | `category_id` → `categories.id` |
| `members` | nama, email, telepon | Satu anggota dapat memiliki beberapa peminjaman |
| `loans` | anggota, buku, tanggal pinjam/kembali, status | `member_id` → `members.id`, `book_id` → `books.id` |

Tampilan dan uraian bukti tugas dapat dilengkapi pada folder `dokumentasi/` setelah aplikasi dijalankan secara lokal.
