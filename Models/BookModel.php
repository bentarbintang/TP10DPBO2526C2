<?php

declare(strict_types=1);

class BookModel
{
    /** Menyimpan koneksi PDO yang digunakan model buku. */
    public function __construct(private PDO $db) {}

    /** Mengambil seluruh buku beserta nama kategorinya. */
    public function getAll(): array
    {
        $query = 'SELECT b.id, b.category_id, b.title, b.author, b.isbn, b.published_year, b.copies,
                         c.name AS category_name
                  FROM books b
                  JOIN categories c ON c.id = b.category_id
                  ORDER BY b.title';

        return $this->db->query($query)->fetchAll();
    }

    /** Mencari satu buku berdasarkan ID atau mengembalikan null jika tidak ada. */
    public function getById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, category_id, title, author, isbn, published_year, copies FROM books WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    /** Menambahkan buku baru ke basis data. */
    public function create(int $categoryId, string $title, string $author, string $isbn, int $year, int $copies): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO books (category_id, title, author, isbn, published_year, copies)
             VALUES (:category_id, :title, :author, :isbn, :published_year, :copies)'
        );
        $statement->execute([
            'category_id' => $categoryId,
            'title' => $title,
            'author' => $author,
            'isbn' => $isbn,
            'published_year' => $year,
            'copies' => $copies,
        ]);
    }

    /** Memperbarui data buku berdasarkan ID. */
    public function update(int $id, int $categoryId, string $title, string $author, string $isbn, int $year, int $copies): void
    {
        $statement = $this->db->prepare(
            'UPDATE books SET category_id = :category_id, title = :title, author = :author, isbn = :isbn,
                              published_year = :published_year, copies = :copies WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'category_id' => $categoryId,
            'title' => $title,
            'author' => $author,
            'isbn' => $isbn,
            'published_year' => $year,
            'copies' => $copies,
        ]);
    }

    /** Menghapus buku berdasarkan ID. */
    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM books WHERE id = :id');
        $statement->execute(['id' => $id]);
    }
}
