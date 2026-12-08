<?php

declare(strict_types=1);

class BookViewModel extends BaseViewModel
{
    /** Menghubungkan model buku dan kategori yang dibutuhkan halaman buku. */
    public function __construct(private BookModel $model, private CategoryModel $categoryModel) {}

    /** Menyiapkan baris koleksi buku dan merender halaman daftar. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $book) {
            $id = (int) $book['id'];
            $rows .= '<tr><td><strong>' . $this->escape((string) $book['title']) . '</strong><span class="subline">'
                . $this->escape((string) $book['author']) . '</span></td>'
                . '<td>' . $this->escape((string) $book['category_name']) . '</td>'
                . '<td>' . $this->escape((string) $book['isbn']) . '</td>'
                . '<td>' . (int) $book['published_year'] . '</td><td>' . (int) $book['copies'] . '</td><td class="actions">'
                . '<a class="button button-small button-muted" href="index.php?entity=books&amp;action=edit&amp;id=' . $id . '">Ubah</a>'
                . '<form class="inline-form" action="index.php?entity=books&amp;action=delete" method="post" onsubmit="return confirm(\'Hapus buku ini?\')">'
                . '<input type="hidden" name="csrf_token" value="' . $this->csrfToken() . '">'
                . '<input type="hidden" name="id" value="' . $id . '"><button class="button button-small button-danger" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Koleksi Buku', 'book_list.html', [
            '{{book_rows}}' => $rows ?: '<tr><td class="empty-state" colspan="6">Belum ada buku dalam koleksi.</td></tr>',
            '{{csrf_token}}' => $this->csrfToken(),
        ]);
    }

    /** Menyiapkan nilai formulir serta pilihan kategori untuk tambah atau ubah buku. */
    public function renderForm(?int $id = null): string
    {
        $book = $id !== null ? $this->model->getById($id) : null;
        if ($id !== null && $book === null) {
            throw new InvalidArgumentException('Buku tidak ditemukan.');
        }
        $categories = $this->categoryModel->getAll();
        if ($categories === []) {
            throw new InvalidArgumentException('Tambahkan kategori terlebih dahulu sebelum menambahkan buku.');
        }
        $selectedCategoryId = (int) ($book['category_id'] ?? 0);
        $options = '';
        foreach ($categories as $category) {
            $categoryId = (int) $category['id'];
            $selected = $categoryId === $selectedCategoryId ? ' selected' : '';
            $options .= '<option value="' . $categoryId . '"' . $selected . '>'
                . $this->escape((string) $category['name']) . '</option>';
        }
        $isEdit = $book !== null;

        return $this->renderPage($isEdit ? 'Ubah Buku' : 'Tambah Buku', 'book_form.html', [
            '{{form_title}}' => $isEdit ? 'Ubah data buku' : 'Tambah buku',
            '{{form_action}}' => $isEdit ? 'index.php?entity=books&amp;action=update' : 'index.php?entity=books&amp;action=save',
            '{{id_field}}' => $isEdit ? '<input type="hidden" name="id" value="' . (int) $book['id'] . '">' : '',
            '{{csrf_token}}' => $this->csrfToken(),
            '{{category_options}}' => $options,
            '{{title}}' => $this->escape((string) ($book['title'] ?? '')),
            '{{author}}' => $this->escape((string) ($book['author'] ?? '')),
            '{{isbn}}' => $this->escape((string) ($book['isbn'] ?? '')),
            '{{published_year}}' => $this->escape((string) ($book['published_year'] ?? date('Y'))),
            '{{current_year}}' => date('Y'),
            '{{copies}}' => $this->escape((string) ($book['copies'] ?? '1')),
        ]);
    }

    /** Memvalidasi input buku lalu membuat data baru atau memperbarui data lama. */
    public function save(array $input, ?int $id): void
    {
        $categoryId = $this->positiveInt($input, 'category_id', 'Kategori');
        $title = $this->requiredText($input, 'title', 'Judul');
        $author = $this->requiredText($input, 'author', 'Penulis');
        $isbn = $this->requiredText($input, 'isbn', 'ISBN');
        $year = $this->positiveInt($input, 'published_year', 'Tahun terbit');
        $copies = $this->positiveInt($input, 'copies', 'Jumlah eksemplar');

        if (mb_strlen($title) > 180 || mb_strlen($author) > 120 || mb_strlen($isbn) > 30 || $year > (int) date('Y')) {
            throw new InvalidArgumentException('Periksa panjang judul, penulis, ISBN, dan tahun terbit.');
        }

        if ($id === null) {
            $this->model->create($categoryId, $title, $author, $isbn, $year, $copies);
        } else {
            $this->model->update($id, $categoryId, $title, $author, $isbn, $year, $copies);
        }
    }

    /** Menghapus buku melalui model. */
    public function delete(int $id): void
    {
        $this->model->delete($id);
    }
}
