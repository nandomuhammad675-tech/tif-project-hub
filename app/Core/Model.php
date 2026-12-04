<?php

namespace App\Core;

use PDO;

/**
 * Base Model
 * 
 * Semua model harus extend class ini.
 * Menyediakan akses ke database connection.
 */
class Model
{
    protected PDO $db;
    protected string $table;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    private function assertIdentifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Invalid SQL identifier.');
        }
        return $name;
    }

    private function assertOrderBy(string $orderBy): string
    {
        $parts = array_map('trim', explode(',', $orderBy));
        $safe = [];
        foreach ($parts as $part) {
            if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)(?:\s+(ASC|DESC))?$/i', $part, $m)) {
                throw new \InvalidArgumentException('Invalid ORDER BY clause.');
            }
            $safe[] = $m[1] . (isset($m[2]) ? ' ' . strtoupper($m[2]) : '');
        }
        return implode(', ', $safe);
    }

    /**
     * Ambil semua data dari tabel
     */
    public function all(string $orderBy = 'id DESC'): array
    {
        $table = $this->assertIdentifier($this->table);
        $order = $this->assertOrderBy($orderBy);
        $stmt = $this->db->query("SELECT * FROM {$table} ORDER BY {$order}");
        return $stmt->fetchAll();
    }

    /**
     * Cari data berdasarkan ID
     */
    public function find(int $id): ?array
    {
        $table = $this->assertIdentifier($this->table);
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Cari data berdasarkan kolom tertentu
     */
    public function findBy(string $column, mixed $value): ?array
    {
        $table = $this->assertIdentifier($this->table);
        $col = $this->assertIdentifier($column);
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE {$col} = ? LIMIT 1");
        $stmt->execute([$value]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Cari banyak data berdasarkan kolom
     */
    public function where(string $column, mixed $value, string $orderBy = 'id DESC'): array
    {
        $table = $this->assertIdentifier($this->table);
        $col = $this->assertIdentifier($column);
        $order = $this->assertOrderBy($orderBy);
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE {$col} = ? ORDER BY {$order}");
        $stmt->execute([$value]);
        return $stmt->fetchAll();
    }

    /**
     * Insert data baru
     * 
     * @return int Last insert ID
     */
    public function create(array $data): int
    {
        $table = $this->assertIdentifier($this->table);
        $columns = array_map(fn(string $c): string => $this->assertIdentifier($c), array_keys($data));
        $placeholders = array_fill(0, count($columns), '?');

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update data berdasarkan ID
     */
    public function update(int $id, array $data): bool
    {
        $table = $this->assertIdentifier($this->table);
        $columns = array_map(fn(string $c): string => $this->assertIdentifier($c), array_keys($data));
        $set = implode(' = ?, ', $columns) . ' = ?';

        $sql = "UPDATE {$table} SET {$set} WHERE id = ?";

        $values = array_values($data);
        $values[] = $id;

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    /**
     * Hapus data berdasarkan ID
     */
    public function delete(int $id): bool
    {
        $table = $this->assertIdentifier($this->table);
        $stmt = $this->db->prepare("DELETE FROM {$table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Hitung jumlah baris
     */
    public function count(string $where = '1=1', array $params = []): int
    {
        $table = $this->assertIdentifier($this->table);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$table} WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
