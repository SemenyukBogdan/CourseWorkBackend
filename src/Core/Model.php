<?php
/**
 * Базовий клас моделі
 * Забезпечує спільний функціонал для роботи з БД через Active Record
 * 
 * @package App\Core
 */

namespace App\Core;

abstract class Model
{
    /** @var Database Екземпляр БД */
    protected Database $db;

    /** @var string Назва таблиці БД */
    protected string $table;

    /** @var string Первинний ключ */
    protected string $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Знайти запис за первинним ключем
     * 
     * @param int $id Значення ключа
     * @return array|false
     */
    public function find(int $id): array|false
    {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?",
            [$id]
        );
    }

    /**
     * Отримати всі записи з таблиці
     * 
     * @param string $orderBy   Поле для сортування
     * @param string $direction Напрямок (ASC/DESC)
     * @return array
     */
    public function all(string $orderBy = 'id', string $direction = 'ASC'): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} ORDER BY {$orderBy} {$direction}"
        );
    }

    /**
     * Отримати записи за умовою
     * 
     * @param string $column Назва поля
     * @param mixed  $value  Значення
     * @return array
     */
    public function where(string $column, mixed $value): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$column} = ?",
            [$value]
        );
    }

    /**
     * Знайти один запис за умовою
     * 
     * @param string $column Назва поля
     * @param mixed  $value  Значення
     * @return array|false
     */
    public function findBy(string $column, mixed $value): array|false
    {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE {$column} = ? LIMIT 1",
            [$value]
        );
    }

    /**
     * Вставка нового запису
     * 
     * @param array $data Асоціативний масив [поле => значення]
     * @return int ID вставленого запису
     */
    public function create(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $this->db->query(
            "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})",
            array_values($data)
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Оновлення запису
     * 
     * @param int   $id   Ідентифікатор запису
     * @param array $data Масив полів для оновлення
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $sets = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
        $values = array_values($data);
        $values[] = $id;

        $stmt = $this->db->query(
            "UPDATE {$this->table} SET {$sets} WHERE {$this->primaryKey} = ?",
            $values
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Видалення запису
     * 
     * @param int $id Ідентифікатор запису
     * @return bool
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->query(
            "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?",
            [$id]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Підрахунок записів
     * 
     * @param string|null $where  Умова WHERE
     * @param array       $params Параметри
     * @return int
     */
    public function count(?string $where = null, array $params = []): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE {$where}";
        }
        $result = $this->db->fetch($sql, $params);
        return (int) $result['count'];
    }

    /**
     * Пагінація записів
     * 
     * @param int         $page    Номер сторінки
     * @param int         $perPage Кількість на сторінці
     * @param string|null $where   Умова WHERE
     * @param array       $params  Параметри
     * @param string      $orderBy Поле сортування
     * @return array ['data' => [], 'total' => int, 'pages' => int, 'current' => int]
     */
    public function paginate(int $page = 1, int $perPage = 10, ?string $where = null, array $params = [], string $orderBy = 'id DESC'): array
    {
        $total = $this->count($where, $params);
        $pages = (int) ceil($total / $perPage);
        $page = max(1, min($page, $pages ?: 1));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE {$where}";
        }
        $sql .= " ORDER BY {$orderBy} LIMIT {$perPage} OFFSET {$offset}";

        $data = $this->db->fetchAll($sql, $params);

        return [
            'data'    => $data,
            'total'   => $total,
            'pages'   => $pages,
            'current' => $page,
            'perPage' => $perPage,
        ];
    }
}
