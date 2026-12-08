<?php

declare(strict_types=1);

class LoanViewModel extends BaseViewModel
{
    /** Menyimpan model peminjaman, buku, dan anggota untuk kebutuhan halaman pinjaman. */
    public function __construct(
        private LoanModel $model,
        private BookModel $bookModel,
        private MemberModel $memberModel
    ) {}

    /** Menyiapkan baris riwayat peminjaman dan merender halaman daftar. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $loan) {
            $id = (int) $loan['id'];
            $statusClass = $loan['status'] === 'returned' ? 'status-returned' : 'status-borrowed';
            $statusLabel = $loan['status'] === 'returned' ? 'Dikembalikan' : 'Dipinjam';
            $rows .= '<tr><td>' . $this->escape((string) $loan['full_name']) . '</td>'
                . '<td>' . $this->escape((string) $loan['title']) . '</td>'
                . '<td>' . $this->escape((string) $loan['loan_date']) . '</td>'
                . '<td>' . $this->escape((string) $loan['due_date']) . '</td>'
                . '<td><span class="status ' . $statusClass . '">' . $statusLabel . '</span></td><td class="actions">'
                . '<a class="button button-small button-muted" href="index.php?entity=loans&amp;action=edit&amp;id=' . $id . '">Ubah</a>'
                . '<form class="inline-form" action="index.php?entity=loans&amp;action=delete" method="post" onsubmit="return confirm(\'Hapus catatan peminjaman ini?\')">'
                . '<input type="hidden" name="csrf_token" value="' . $this->csrfToken() . '">'
                . '<input type="hidden" name="id" value="' . $id . '"><button class="button button-small button-danger" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Peminjaman', 'loan_list.html', [
            '{{loan_rows}}' => $rows ?: '<tr><td class="empty-state" colspan="6">Belum ada catatan peminjaman.</td></tr>',
            '{{csrf_token}}' => $this->csrfToken(),
        ]);
    }

    /** Mengisi formulir pinjaman, pilihan anggota/buku, serta statusnya. */
    public function renderForm(?int $id = null): string
    {
        $loan = $id !== null ? $this->model->getById($id) : null;
        if ($id !== null && $loan === null) {
            throw new InvalidArgumentException('Data peminjaman tidak ditemukan.');
        }
        $members = $this->memberModel->getAll();
        $books = $this->bookModel->getAll();
        if ($members === [] || $books === []) {
            throw new InvalidArgumentException('Tambahkan minimal satu anggota dan satu buku sebelum mencatat peminjaman.');
        }

        $memberOptions = '';
        foreach ($members as $member) {
            $memberId = (int) $member['id'];
            $selected = $memberId === (int) ($loan['member_id'] ?? 0) ? ' selected' : '';
            $memberOptions .= '<option value="' . $memberId . '"' . $selected . '>'
                . $this->escape((string) $member['full_name']) . '</option>';
        }
        $bookOptions = '';
        foreach ($books as $book) {
            $bookId = (int) $book['id'];
            $selected = $bookId === (int) ($loan['book_id'] ?? 0) ? ' selected' : '';
            $bookOptions .= '<option value="' . $bookId . '"' . $selected . '>'
                . $this->escape((string) $book['title']) . '</option>';
        }
        $isEdit = $loan !== null;

        return $this->renderPage($isEdit ? 'Ubah Peminjaman' : 'Tambah Peminjaman', 'loan_form.html', [
            '{{form_title}}' => $isEdit ? 'Ubah peminjaman' : 'Catat peminjaman',
            '{{form_action}}' => $isEdit ? 'index.php?entity=loans&amp;action=update' : 'index.php?entity=loans&amp;action=save',
            '{{id_field}}' => $isEdit ? '<input type="hidden" name="id" value="' . (int) $loan['id'] . '">' : '',
            '{{csrf_token}}' => $this->csrfToken(),
            '{{member_options}}' => $memberOptions,
            '{{book_options}}' => $bookOptions,
            '{{loan_date}}' => $this->escape((string) ($loan['loan_date'] ?? date('Y-m-d'))),
            '{{due_date}}' => $this->escape((string) ($loan['due_date'] ?? date('Y-m-d', strtotime('+7 days')))),
            '{{borrowed_selected}}' => ($loan['status'] ?? 'borrowed') === 'borrowed' ? ' selected' : '',
            '{{returned_selected}}' => ($loan['status'] ?? '') === 'returned' ? ' selected' : '',
        ]);
    }

    /** Memvalidasi data pinjaman lalu membuat catatan baru atau memperbaruinya. */
    public function save(array $input, ?int $id): void
    {
        $memberId = $this->positiveInt($input, 'member_id', 'Anggota');
        $bookId = $this->positiveInt($input, 'book_id', 'Buku');
        $loanDate = $this->requiredText($input, 'loan_date', 'Tanggal pinjam');
        $dueDate = $this->requiredText($input, 'due_date', 'Batas pengembalian');
        $status = (string) ($input['status'] ?? '');

        if (!$this->isDate($loanDate) || !$this->isDate($dueDate) || $dueDate < $loanDate) {
            throw new InvalidArgumentException('Tanggal harus valid dan batas pengembalian tidak boleh sebelum tanggal pinjam.');
        }
        if (!in_array($status, ['borrowed', 'returned'], true)) {
            throw new InvalidArgumentException('Status peminjaman tidak valid.');
        }

        if ($id === null) {
            $this->model->create($memberId, $bookId, $loanDate, $dueDate, $status);
        } else {
            $this->model->update($id, $memberId, $bookId, $loanDate, $dueDate, $status);
        }
    }

    /** Menghapus catatan peminjaman melalui model. */
    public function delete(int $id): void
    {
        $this->model->delete($id);
    }

    /** Memastikan tanggal mengikuti format kalender YYYY-MM-DD yang valid. */
    private function isDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
