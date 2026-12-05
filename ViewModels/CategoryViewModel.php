<?php

declare(strict_types=1);

class CategoryViewModel extends BaseViewModel
{
    /** Menyimpan model kategori untuk kebutuhan halaman kategori. */
    public function __construct(private CategoryModel $model) {}

    /** Menyiapkan baris kategori dan merender halaman daftar. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $category) {
            $id = (int) $category['id'];
            $rows .= '<tr><td>' . $this->escape((string) $category['name']) . '</td>'
                . '<td>' . $this->escape((string) $category['description']) . '</td><td class="actions">'
                . '<a class="button button-small button-muted" href="index.php?entity=categories&amp;action=edit&amp;id=' . $id . '">Ubah</a>'
                . '<form class="inline-form" action="index.php?entity=categories&amp;action=delete" method="post" onsubmit="return confirm(\'Hapus kategori ini?\')">'
                . '<input type="hidden" name="csrf_token" value="' . $this->csrfToken() . '">'
                . '<input type="hidden" name="id" value="' . $id . '"><button class="button button-small button-danger" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Kategori', 'category_list.html', [
            '{{category_rows}}' => $rows ?: '<tr><td class="empty-state" colspan="3">Belum ada kategori.</td></tr>',
            '{{csrf_token}}' => $this->csrfToken(),
        ]);
    }

    /** Mengisi formulir kategori untuk mode tambah atau ubah. */
    public function renderForm(?int $id = null): string
    {
        $category = $id !== null ? $this->model->getById($id) : null;
        if ($id !== null && $category === null) {
            throw new InvalidArgumentException('Kategori tidak ditemukan.');
        }
        $isEdit = $category !== null;

        return $this->renderPage($isEdit ? 'Ubah Kategori' : 'Tambah Kategori', 'category_form.html', [
            '{{form_title}}' => $isEdit ? 'Ubah kategori' : 'Tambah kategori',
            '{{form_action}}' => $isEdit ? 'index.php?entity=categories&amp;action=update' : 'index.php?entity=categories&amp;action=save',
            '{{id_field}}' => $isEdit ? '<input type="hidden" name="id" value="' . (int) $category['id'] . '">' : '',
            '{{csrf_token}}' => $this->csrfToken(),
            '{{name}}' => $this->escape((string) ($category['name'] ?? '')),
            '{{description}}' => $this->escape((string) ($category['description'] ?? '')),
        ]);
    }

    /** Memvalidasi input kategori lalu membuat atau memperbarui datanya. */
    public function save(array $input, ?int $id): void
    {
        $name = $this->requiredText($input, 'name', 'Nama kategori');
        $description = $this->requiredText($input, 'description', 'Deskripsi');
        if (mb_strlen($name) > 100 || mb_strlen($description) > 255) {
            throw new InvalidArgumentException('Nama kategori maksimal 100 karakter dan deskripsi maksimal 255 karakter.');
        }

        if ($id === null) {
            $this->model->create($name, $description);
        } else {
            $this->model->update($id, $name, $description);
        }
    }

    /** Menghapus kategori melalui model. */
    public function delete(int $id): void
    {
        $this->model->delete($id);
    }
}
