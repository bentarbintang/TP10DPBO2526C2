<?php

declare(strict_types=1);

class CategoryModel
{
    /** Menyimpan koneksi PDO yang digunakan model kategori. */
    public function __construct(private PDO $db) {}

    /** Mengambil seluruh kategori berdasarkan urutan nama. */
    public function getAll(): array
    {
        return $this->db->query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll();
    }

    /** Mencari satu kategori berdasarkan ID atau mengembalikan null jika tidak ada. */
    public function getById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, name, description FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    /** Menambahkan kategori baru ke basis data. */
    public function create(string $name, string $description): void
    {
        $statement = $this->db->prepare('INSERT INTO categories (name, description) VALUES (:name, :description)');
        $statement->execute(['name' => $name, 'description' => $description]);
    }

    /** Memperbarui nama dan deskripsi kategori berdasarkan ID. */
    public function update(int $id, string $name, string $description): void
    {
        $statement = $this->db->prepare('UPDATE categories SET name = :name, description = :description WHERE id = :id');
        $statement->execute(['id' => $id, 'name' => $name, 'description' => $description]);
    }

    /** Menghapus kategori berdasarkan ID. */
    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
    }
}
