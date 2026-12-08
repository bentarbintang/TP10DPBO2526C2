# Aksara Library — TP10 DPBO (MVVM PHP Native)

> Saya Bentar Bintang Umeir dengan NIM 2509865 mengerjakan TP10 dalam mata kuliah DPBO untuk keberkahanNya maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin

---

## 1. Deskripsi Singkat

**Aksara Library** adalah aplikasi web pengelolaan perpustakaan yang dibangun dengan **PHP Native** dan arsitektur **Model-View-ViewModel (MVVM)**. Aplikasi ini menyediakan operasi **CRUD** (Create, Read, Update, Delete) untuk empat entitas: **kategori**, **buku**, **anggota**, dan **peminjaman**.

Ciri utama sesuai spesifikasi modul:

- **View berupa HTML murni** (`Views/*.html`) tanpa satu pun tag `<?php ... ?>`.
- **Data binding** memakai placeholder `{{...}}` yang diisi oleh ViewModel lewat `file_get_contents()` dan `str_replace()`.
- **Sanitasi** semua data dengan `htmlspecialchars()` sebelum masuk ke template.
- Akses basis data memakai **PDO prepared statement**.

Tema: perpustakaan (berbeda dari contoh modul, yaitu Rental Kendaraan).

---

## 2. Kesesuaian dengan Spesifikasi Tugas

| Ketentuan | Pemenuhan |
|---|---|
| Minimal 4 tabel | 4 tabel: `categories`, `members`, `books`, `loans` |
| Tiap tabel minimal 2 kolom | Semua tabel punya ≥ 3 kolom |
| Minimal 2 relasi PK–FK | 3 relasi: `books→categories`, `loans→members`, `loans→books` |
| CRUD untuk semua tabel | Tersedia pada keempat entitas (list, add, edit/update, delete) |
| Struktur MVVM | `config/`, `Models/`, `ViewModels/`, `Views/`, `index.php` |
| View HTML murni + `{{...}}` | `Views/*.html`, di-bind via `file_get_contents()` + `str_replace()` |
| Sanitasi `htmlspecialchars()` | `BaseViewModel::escape()` |
| Struktur repo | `project/`, `dokumentasi/`, `README.md` |

---

## 3. Desain Program

### 3.1 Arsitektur MVVM

```mermaid
flowchart LR
    U[Pengguna / Browser] -->|request ?entity=&action=| R[index.php<br/>Router]
    R --> VM[ViewModel]
    VM -->|query / simpan data| M[Model]
    M -->|PDO| DB[(MySQL<br/>aksara_library)]
    M -->|data| VM
    VM -->|file_get_contents + str_replace<br/>+ htmlspecialchars| V[Views/*.html<br/>template murni]
    V -->|HTML hasil render| U
```

| Lapisan | Folder | Tanggung jawab |
|---|---|---|
| **Model** | `Models/` | Query SQL dan CRUD langsung ke database (PDO). Tidak mengenal tampilan. |
| **ViewModel** | `ViewModels/` | Mengambil data dari Model, validasi input, memformat dan meng-escape data, lalu mengikatnya ke placeholder template. |
| **View** | `Views/` | Template HTML murni berisi struktur tampilan dan placeholder `{{...}}`, tanpa logika PHP. |
| **Config** | `config/` | Koneksi database PDO. |
| **Router** | `index.php` | Entry point: membaca `entity` dan `action`, memilih ViewModel, memproses CSRF dan redirect. |

### 3.2 Struktur Folder

```
TP10DPBO2526C2/
├── project/
│   ├── config/
│   │   └── database.php
│   ├── database/
│   │   └── library.sql
│   ├── Models/
│   │   ├── CategoryModel.php
│   │   ├── MemberModel.php
│   │   ├── BookModel.php
│   │   └── LoanModel.php
│   ├── ViewModels/
│   │   ├── BaseViewModel.php
│   │   ├── CategoryViewModel.php
│   │   ├── MemberViewModel.php
│   │   ├── BookViewModel.php
│   │   └── LoanViewModel.php
│   ├── Views/
│   │   ├── layout.html
│   │   ├── category_list.html   / category_form.html
│   │   ├── member_list.html     / member_form.html
│   │   ├── book_list.html       / book_form.html
│   │   └── loan_list.html       / loan_form.html
│   └── index.php
├── dokumentasi/
└── README.md
```

### 3.3 Desain Basis Data

Nama database: `aksara_library` (engine InnoDB, charset `utf8mb4`).

```mermaid
erDiagram
    categories ||--o{ books : "memiliki"
    members    ||--o{ loans : "melakukan"
    books      ||--o{ loans : "dipinjam"

    categories {
        INT id PK
        VARCHAR name
        VARCHAR description
    }
    members {
        INT id PK
        VARCHAR full_name
        VARCHAR email UK
        VARCHAR phone
    }
    books {
        INT id PK
        INT category_id FK
        VARCHAR title
        VARCHAR author
        VARCHAR isbn UK
        SMALLINT published_year
        INT copies
    }
    loans {
        INT id PK
        INT member_id FK
        INT book_id FK
        DATE loan_date
        DATE due_date
        ENUM status
    }
```

| Tabel | Kolom | Keterangan |
|---|---|---|
| `categories` | `id`, `name`, `description` | Kategori buku. |
| `members` | `id`, `full_name`, `email` (unik), `phone` | Anggota perpustakaan. |
| `books` | `id`, `category_id`, `title`, `author`, `isbn` (unik), `published_year`, `copies` | Koleksi buku. |
| `loans` | `id`, `member_id`, `book_id`, `loan_date`, `due_date`, `status` (`borrowed`/`returned`) | Transaksi peminjaman. |

**Relasi (Foreign Key):**

| Relasi | Aturan |
|---|---|
| `books.category_id` → `categories.id` | `ON UPDATE CASCADE`, `ON DELETE RESTRICT` |
| `loans.member_id` → `members.id` | `ON UPDATE CASCADE`, `ON DELETE RESTRICT` |
| `loans.book_id` → `books.id` | `ON UPDATE CASCADE`, `ON DELETE RESTRICT` |

Karena memakai `ON DELETE RESTRICT`, kategori, anggota, atau buku yang masih dipakai data lain **tidak dapat dihapus**. Aplikasi menampilkan pesan yang aman kepada pengguna.

### 3.4 Desain Data Binding

Template hanya berisi placeholder. Contoh `Views/book_list.html`:

```html
<tbody>{{book_rows}}</tbody>
```

ViewModel menyiapkan data lalu mengikatnya:

```php
$content = str_replace(array_keys($bindings), array_values($bindings), $viewContent);
```

Daftar placeholder penting:

| Placeholder | Dipakai di | Fungsi |
|---|---|---|
| `{{page_title}}`, `{{content}}`, `{{flash_message}}` | `layout.html` | Judul halaman, isi halaman, dan pesan sementara |
| `{{*_rows}}` | `*_list.html` | Baris tabel daftar data |
| `{{form_title}}`, `{{form_action}}`, `{{id_field}}`, `{{csrf_token}}` | `*_form.html` | Judul, tujuan, ID tersembunyi, dan token CSRF form |
| `{{category_options}}`, `{{member_options}}`, `{{book_options}}` | form buku dan peminjaman | Pilihan dropdown dari tabel terkait (relasi FK) |
| `{{title}}`, `{{author}}`, `{{isbn}}`, dst. | form | Nilai awal field (kosong saat tambah, terisi saat ubah) |

### 3.5 Fitur Keamanan dan Validasi

- **PDO prepared statement** (`ATTR_EMULATE_PREPARES => false`) mencegah SQL Injection.
- **`htmlspecialchars()`** pada `BaseViewModel::escape()` mencegah XSS.
- **Token CSRF** per sesi untuk semua aksi `save`, `update`, dan `delete`.
- **Aksi perubahan data hanya lewat POST**.
- **Validasi input** di ViewModel: wajib isi, panjang maksimal, angka positif, format email, format tanggal, dan nilai status.
- **Pesan flash** (session) setelah redirect agar form tidak terkirim ulang (pola Post/Redirect/Get).

---

## 4. Penjelasan Alur Program

### 4.1 Alur Umum Request

```mermaid
sequenceDiagram
    actor User as Pengguna
    participant R as index.php (Router)
    participant VM as ViewModel
    participant M as Model
    participant DB as MySQL
    participant V as Views/*.html

    User->>R: GET index.php?entity=books&action=list
    R->>R: session_start() dan buat token CSRF
    R->>VM: pilih BookViewModel, panggil renderList()
    VM->>M: getAll()
    M->>DB: SELECT ... JOIN categories
    DB-->>M: baris data
    M-->>VM: array data
    VM->>VM: escape data dan susun baris tabel
    VM->>V: file_get_contents(book_list.html + layout.html)
    VM->>VM: str_replace placeholder {{...}}
    VM-->>R: string HTML
    R-->>User: tampilkan halaman
```

### 4.2 Langkah Rinci `index.php`

1. **Mulai sesi** dan buat token CSRF jika belum ada.
2. **Muat** `config/database.php`, seluruh Model, dan seluruh ViewModel.
3. **Daftarkan ViewModel** untuk tiap entitas: `books`, `categories`, `members`, `loans`.
4. **Baca parameter URL**: `entity` (default `books`) dan `action` (default `list`). Entitas tidak dikenal menghasilkan **404**.
5. **Percabangan aksi:**

| `action` | Metode | Proses |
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

Dropdown kategori ditabel koleksi buku sebenarnya ada tapi tidak muncul di hasil recordnya, sama juga dengan dropdown buku dan anggota di tabel peminjaman

### Tabel Koleksi buku
#### Tambah koleksi buku 

https://github.com/user-attachments/assets/6dceb39c-577f-425a-a582-27ba6af9c150

#### Ubah koleksi buku

https://github.com/user-attachments/assets/d8da94ab-05aa-4cf8-bea6-e1e43797d801

#### Hapus koleksi buku 

https://github.com/user-attachments/assets/eb26fefc-a096-440f-819f-20a5a31592d5

### Tabel Kategori
#### Tambah kategori

https://github.com/user-attachments/assets/ad7f13ad-8a1d-4372-83f0-efca90788a2b

#### Ubah kategori

https://github.com/user-attachments/assets/d791542d-1e60-40c2-b116-ce1dba6b3e5f

#### Hapus kategori

https://github.com/user-attachments/assets/906f8431-bd7d-4898-8a6d-4d40d01ac111

### Tabel anggota
#### Tambah anggota

https://github.com/user-attachments/assets/0538582a-82c0-44b5-9190-0aa698ca0398

#### Ubah anggota

https://github.com/user-attachments/assets/7b291a83-4d0e-43b3-b274-4be37d534a9c

#### Hapus anggota

https://github.com/user-attachments/assets/836fdb57-a55d-4e73-a2b8-864de0855995

### Tabel peminjaman
#### Tambah peminjaman

https://github.com/user-attachments/assets/bf69b7e3-0107-4052-b5ac-f006186da2b3

#### Ubah Peminjaman

https://github.com/user-attachments/assets/db9f2c88-a9e2-4517-ae7c-5abcd239a92e

#### Hapus Peminjaman

https://github.com/user-attachments/assets/b42cff95-439d-41bf-8d1f-430434046b73

---
