<?php

declare(strict_types=1);

abstract class BaseViewModel
{
    /** Merender daftar data untuk ViewModel konkret. */
    abstract public function renderList(): string;

    /** Merender formulir tambah atau ubah berdasarkan ID opsional. */
    abstract public function renderForm(?int $id = null): string;

    /** Memvalidasi dan menyimpan data baru atau perubahan data. */
    abstract public function save(array $input, ?int $id): void;

    /** Menghapus data berdasarkan ID. */
    abstract public function delete(int $id): void;

    /** Mengikat data ke template HTML dan membungkusnya dengan layout utama. */
    protected function renderPage(string $title, string $viewFile, array $bindings): string
    {
        $viewPath = __DIR__ . '/../Views/' . $viewFile;
        $viewContent = file_get_contents($viewPath);
        $layoutContent = file_get_contents(__DIR__ . '/../Views/layout.html');

        if ($viewContent === false || $layoutContent === false) {
            throw new RuntimeException('Template halaman tidak dapat dibaca.');
        }

        $content = str_replace(array_keys($bindings), array_values($bindings), $viewContent);
        $flashMessage = (string) ($_SESSION['flash_message'] ?? '');
        unset($_SESSION['flash_message']);

        return str_replace(
            ['{{page_title}}', '{{content}}', '{{flash_message}}'],
            [$this->escape($title), $content, $this->escape($flashMessage)],
            $layoutContent
        );
    }

    /** Mengamankan teks sebelum ditampilkan sebagai HTML. */
    protected function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Mengambil token CSRF sesi untuk disisipkan ke formulir. */
    protected function csrfToken(): string
    {
        return $this->escape((string) ($_SESSION['csrf_token'] ?? ''));
    }

    /** Mengambil nilai teks wajib dan menolak nilai yang kosong. */
    protected function requiredText(array $input, string $key, string $label): string
    {
        $value = trim((string) ($input[$key] ?? ''));
        if ($value === '') {
            throw new InvalidArgumentException($label . ' wajib diisi.');
        }

        return $value;
    }

    /** Mengambil bilangan bulat positif dari input atau menolak nilai yang tidak valid. */
    protected function positiveInt(array $input, string $key, string $label): int
    {
        $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < 1) {
            throw new InvalidArgumentException($label . ' harus berupa angka positif.');
        }

        return $value;
    }
}
