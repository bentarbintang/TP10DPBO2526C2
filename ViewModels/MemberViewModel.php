<?php

declare(strict_types=1);

class MemberViewModel extends BaseViewModel
{
    /** Menyimpan model anggota untuk kebutuhan halaman anggota. */
    public function __construct(private MemberModel $model) {}

    /** Menyiapkan baris anggota dan merender halaman daftar. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $member) {
            $id = (int) $member['id'];
            $rows .= '<tr><td>' . $this->escape((string) $member['full_name']) . '</td>'
                . '<td>' . $this->escape((string) $member['email']) . '</td>'
                . '<td>' . $this->escape((string) $member['phone']) . '</td><td class="actions">'
                . '<a class="button button-small button-muted" href="index.php?entity=members&amp;action=edit&amp;id=' . $id . '">Ubah</a>'
                . '<form class="inline-form" action="index.php?entity=members&amp;action=delete" method="post" onsubmit="return confirm(\'Hapus anggota ini?\')">'
                . '<input type="hidden" name="csrf_token" value="' . $this->csrfToken() . '">'
                . '<input type="hidden" name="id" value="' . $id . '"><button class="button button-small button-danger" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Anggota', 'member_list.html', [
            '{{member_rows}}' => $rows ?: '<tr><td class="empty-state" colspan="4">Belum ada anggota.</td></tr>',
            '{{csrf_token}}' => $this->csrfToken(),
        ]);
    }

    /** Mengisi formulir anggota untuk mode tambah atau ubah. */
    public function renderForm(?int $id = null): string
    {
        $member = $id !== null ? $this->model->getById($id) : null;
        if ($id !== null && $member === null) {
            throw new InvalidArgumentException('Anggota tidak ditemukan.');
        }
        $isEdit = $member !== null;

        return $this->renderPage($isEdit ? 'Ubah Anggota' : 'Tambah Anggota', 'member_form.html', [
            '{{form_title}}' => $isEdit ? 'Ubah data anggota' : 'Tambah anggota',
            '{{form_action}}' => $isEdit ? 'index.php?entity=members&amp;action=update' : 'index.php?entity=members&amp;action=save',
            '{{id_field}}' => $isEdit ? '<input type="hidden" name="id" value="' . (int) $member['id'] . '">' : '',
            '{{csrf_token}}' => $this->csrfToken(),
            '{{full_name}}' => $this->escape((string) ($member['full_name'] ?? '')),
            '{{email}}' => $this->escape((string) ($member['email'] ?? '')),
            '{{phone}}' => $this->escape((string) ($member['phone'] ?? '')),
        ]);
    }

    /** Memvalidasi input anggota lalu membuat atau memperbarui datanya. */
    public function save(array $input, ?int $id): void
    {
        $fullName = $this->requiredText($input, 'full_name', 'Nama lengkap');
        $email = $this->requiredText($input, 'email', 'Email');
        $phone = $this->requiredText($input, 'phone', 'Nomor telepon');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }
        if (mb_strlen($fullName) > 120 || mb_strlen($email) > 160 || mb_strlen($phone) > 30) {
            throw new InvalidArgumentException('Nama maksimal 120 karakter, email 160 karakter, dan telepon 30 karakter.');
        }

        if ($id === null) {
            $this->model->create($fullName, $email, $phone);
        } else {
            $this->model->update($id, $fullName, $email, $phone);
        }
    }

    /** Menghapus anggota melalui model. */
    public function delete(int $id): void
    {
        $this->model->delete($id);
    }
}
