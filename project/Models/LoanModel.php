<?php

declare(strict_types=1);

class LoanModel
{
    /** Menyimpan koneksi PDO yang digunakan model peminjaman. */
    public function __construct(private PDO $db) {}

    /** Mengambil catatan peminjaman beserta nama anggota dan judul buku. */
    public function getAll(): array
    {
        $query = 'SELECT l.id, l.member_id, l.book_id, l.loan_date, l.due_date, l.status,
                         m.full_name, b.title
                  FROM loans l
                  JOIN members m ON m.id = l.member_id
                  JOIN books b ON b.id = l.book_id
                  ORDER BY l.loan_date DESC, l.id DESC';

        return $this->db->query($query)->fetchAll();
    }

    /** Mencari satu peminjaman berdasarkan ID atau mengembalikan null jika tidak ada. */
    public function getById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, member_id, book_id, loan_date, due_date, status FROM loans WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    /** Mencatat peminjaman baru ke basis data. */
    public function create(int $memberId, int $bookId, string $loanDate, string $dueDate, string $status): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO loans (member_id, book_id, loan_date, due_date, status)
             VALUES (:member_id, :book_id, :loan_date, :due_date, :status)'
        );
        $statement->execute([
            'member_id' => $memberId,
            'book_id' => $bookId,
            'loan_date' => $loanDate,
            'due_date' => $dueDate,
            'status' => $status,
        ]);
    }

    /** Memperbarui informasi peminjaman berdasarkan ID. */
    public function update(int $id, int $memberId, int $bookId, string $loanDate, string $dueDate, string $status): void
    {
        $statement = $this->db->prepare(
            'UPDATE loans SET member_id = :member_id, book_id = :book_id, loan_date = :loan_date,
                              due_date = :due_date, status = :status WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'member_id' => $memberId,
            'book_id' => $bookId,
            'loan_date' => $loanDate,
            'due_date' => $dueDate,
            'status' => $status,
        ]);
    }

    /** Menghapus catatan peminjaman berdasarkan ID. */
    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM loans WHERE id = :id');
        $statement->execute(['id' => $id]);
    }
}
