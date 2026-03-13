<?php
/**
 * Модель категорії подій
 * 
 * @package App\Models
 */

namespace App\Models;

use App\Core\Model;

class Category extends Model
{
    protected string $table = 'categories';

    /**
     * Отримання категорій користувача
     * 
     * @param int $userId ID користувача
     * @return array
     */
    public function getUserCategories(int $userId): array
    {
        $sql = "SELECT c.*, COUNT(e.id) as events_count
                FROM {$this->table} c
                LEFT JOIN events e ON c.id = e.category_id
                WHERE c.user_id = ?
                GROUP BY c.id
                ORDER BY c.name ASC";

        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Перевірка належності категорії користувачу
     * 
     * @param int $categoryId ID категорії
     * @param int $userId     ID користувача
     * @return bool
     */
    public function belongsToUser(int $categoryId, int $userId): bool
    {
        $result = $this->db->fetch(
            "SELECT id FROM {$this->table} WHERE id = ? AND user_id = ?",
            [$categoryId, $userId]
        );
        return (bool) $result;
    }

    /**
     * Перевірка унікальності назви категорії для користувача
     * 
     * @param int    $userId     ID користувача
     * @param string $name       Назва
     * @param int|null $excludeId Виключити ID категорії
     * @return bool
     */
    public function isNameUnique(int $userId, string $name, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as cnt FROM {$this->table} WHERE user_id = ? AND name = ?";
        $params = [$userId, $name];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return $result['cnt'] == 0;
    }
}
