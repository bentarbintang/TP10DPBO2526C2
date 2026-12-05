<?php

declare(strict_types=1);

// Memulai sesi agar token keamanan dan pesan sementara tersedia antar-request.
session_start();

// Membuat token CSRF sekali per sesi untuk melindungi form yang mengubah data.
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Memuat koneksi basis data, seluruh Model, dan seluruh ViewModel yang digunakan router.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/Models/CategoryModel.php';
require_once __DIR__ . '/Models/MemberModel.php';
require_once __DIR__ . '/Models/BookModel.php';
require_once __DIR__ . '/Models/LoanModel.php';
require_once __DIR__ . '/ViewModels/BaseViewModel.php';
require_once __DIR__ . '/ViewModels/CategoryViewModel.php';
require_once __DIR__ . '/ViewModels/MemberViewModel.php';
require_once __DIR__ . '/ViewModels/BookViewModel.php';
require_once __DIR__ . '/ViewModels/LoanViewModel.php';

// Menyediakan pasangan Model dan ViewModel untuk setiap entitas yang dapat dikelola.
$viewModels = [
    'books' => new BookViewModel(new BookModel($pdo), new CategoryModel($pdo)),
    'categories' => new CategoryViewModel(new CategoryModel($pdo)),
    'members' => new MemberViewModel(new MemberModel($pdo)),
    'loans' => new LoanViewModel(new LoanModel($pdo), new BookModel($pdo), new MemberModel($pdo)),
];

// Membaca entitas dan aksi dari URL; halaman awal menampilkan daftar buku.
$entity = (string) ($_GET['entity'] ?? 'books');
$action = (string) ($_GET['action'] ?? 'list');

// Mengembalikan 404 jika URL meminta entitas yang tidak didaftarkan.
if (!isset($viewModels[$entity])) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

// Memilih ViewModel sesuai entitas dan mengambil ID dari URL atau data form.
$viewModel = $viewModels[$entity];
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);

try {
    // Aksi list meminta ViewModel mengambil data dan merender template daftar.
    if ($action === 'list') {
        echo $viewModel->renderList();
        exit;
    }

    // Aksi add/edit menampilkan form; ID hanya dikirim untuk mengambil data edit.
    if ($action === 'add' || $action === 'edit') {
        echo $viewModel->renderForm($action === 'edit' ? ($id ?: 0) : null);
        exit;
    }

    // Perubahan data hanya boleh memakai aksi yang dikenal dan metode POST.
    if (!in_array($action, ['save', 'update', 'delete'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(404);
        exit('Aksi tidak ditemukan.');
    }

    // Memastikan form berasal dari sesi pengguna saat ini sebelum memproses perubahan.
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    // Meneruskan operasi hapus atau simpan ke ViewModel entitas yang terpilih.
    if ($action === 'delete') {
        $viewModel->delete($id ?: 0);
    } else {
        $viewModel->save($_POST, $action === 'update' ? ($id ?: 0) : null);
    }

    // Menampilkan pesan berhasil setelah redirect agar form tidak terkirim ulang.
    $_SESSION['flash_message'] = 'Perubahan berhasil disimpan.';
    header('Location: index.php?entity=' . rawurlencode($entity));
    exit;
} catch (InvalidArgumentException $exception) {
    // Menyimpan kesalahan validasi dan mengarahkan pengguna kembali ke form terkait.
    $_SESSION['flash_message'] = $exception->getMessage();
    $destination = $action === 'update'
        ? 'index.php?entity=' . rawurlencode($entity) . '&action=edit&id=' . (int) $id
        : ($action === 'save'
            ? 'index.php?entity=' . rawurlencode($entity) . '&action=add'
            : 'index.php?entity=' . rawurlencode($entity));
    header('Location: ' . $destination);
    exit;
} catch (PDOException $exception) {
    // Mencatat detail teknis ke log dan menampilkan pesan aman kepada pengguna.
    error_log($exception->getMessage());
    $_SESSION['flash_message'] = 'Data tidak dapat dihapus atau disimpan. Pastikan data ini tidak sedang digunakan oleh transaksi lain.';
    header('Location: index.php?entity=' . rawurlencode($entity));
    exit;
}
