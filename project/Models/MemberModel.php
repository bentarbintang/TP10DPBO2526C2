<?php

declare(strict_types=1);

class MemberModel
{
    /** Menyimpan koneksi PDO yang digunakan model anggota. */
    public function __construct(private PDO $db) {}

    /** Mengambil seluruh anggota berdasarkan urutan nama. */
    public function getAll(): array
    {
        return $this->db->query('SELECT id, full_name, email, phone FROM members ORDER BY full_name')->fetchAll();
    }

    /** Mencari satu anggota berdasarkan ID atau mengembalikan null jika tidak ada. */
    public function getById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, full_name, email, phone FROM members WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    /** Menambahkan anggota baru ke basis data. */
    public function create(string $fullName, string $email, string $phone): void
    {
        $statement = $this->db->prepare('INSERT INTO members (full_name, email, phone) VALUES (:full_name, :email, :phone)');
        $statement->execute(['full_name' => $fullName, 'email' => $email, 'phone' => $phone]);
    }

    /** Memperbarui data anggota berdasarkan ID. */
    public function update(int $id, string $fullName, string $email, string $phone): void
    {
        $statement = $this->db->prepare('UPDATE members SET full_name = :full_name, email = :email, phone = :phone WHERE id = :id');
        $statement->execute(['id' => $id, 'full_name' => $fullName, 'email' => $email, 'phone' => $phone]);
    }

    /** Menghapus anggota berdasarkan ID. */
    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM members WHERE id = :id');
        $statement->execute(['id' => $id]);
    }
}
