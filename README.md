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
| `list` | GET | `renderList()` menampilkan tabel data |
| `add` | GET | `renderForm(null)` menampilkan form kosong |
| `edit` | GET | `renderForm($id)` menampilkan form terisi data lama |
| `save` | POST | Verifikasi CSRF → `save($_POST, null)` (INSERT) |
| `update` | POST | Verifikasi CSRF → `save($_POST, $id)` (UPDATE) |
| `delete` | POST | Verifikasi CSRF → `delete($id)` (DELETE) |

6. Setelah `save`, `update`, atau `delete` berhasil, router menyimpan pesan flash lalu **redirect** ke halaman daftar.
7. **Penanganan error:**
   - `InvalidArgumentException` (validasi gagal): pesan disimpan di flash, pengguna dikembalikan ke form atau daftar.
   - `PDOException` (misalnya hapus data yang masih dipakai FK): pesan aman ditampilkan, detail teknis hanya dicatat di log.

### 4.3 Alur Tambah dan Ubah Data

```mermaid
flowchart TD
    A[Klik Tambah / Ubah] --> B[GET action=add / edit]
    B --> C[ViewModel.renderForm]
    C --> D[Isi dropdown relasi + nilai awal + token CSRF]
    D --> E[Form tampil di browser]
    E --> F[Submit form: POST action=save / update]
    F --> G{Token CSRF valid?}
    G -- Tidak --> H[403 Permintaan tidak valid]
    G -- Ya --> I[ViewModel.save: validasi input]
    I -- Gagal --> J[Flash pesan error + redirect ke form]
    I -- Lulus --> K[Model.create / update via PDO]
    K --> L[Flash berhasil + redirect ke daftar]
```

### 4.4 Alur Hapus Data

```mermaid
flowchart TD
    A[Klik Hapus + konfirmasi] --> B[POST action=delete]
    B --> C{Token CSRF valid?}
    C -- Tidak --> D[403]
    C -- Ya --> E[ViewModel.delete -> Model.delete]
    E --> F{Dipakai tabel lain via FK?}
    F -- Ya --> G[PDOException: pesan aman, data tidak terhapus]
    F -- Tidak --> H[Data terhapus, redirect ke daftar]
```

### 4.5 Alur per Entitas

| Entitas | ViewModel | Model | Keterangan khusus |
|---|---|---|---|
| Kategori | `CategoryViewModel` | `CategoryModel` | CRUD sederhana (nama, deskripsi). |
| Anggota | `MemberViewModel` | `MemberModel` | Validasi format email; email harus unik. |
| Buku | `BookViewModel` | `BookModel` + `CategoryModel` | Dropdown kategori; daftar memakai `JOIN` ke kategori; tahun terbit tidak boleh melebihi tahun berjalan. |
| Peminjaman | `LoanViewModel` | `LoanModel` + `BookModel` + `MemberModel` | Dropdown anggota dan buku; validasi tanggal (batas kembali tidak sebelum tanggal pinjam); status `borrowed`/`returned`. |

---


## 5. Dokumentasi


---

