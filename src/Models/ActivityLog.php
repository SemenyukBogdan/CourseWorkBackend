<?php
/**
 * Модель логів активності (аудит-лог)
 * 
 * @package App\Models
 */

namespace App\Models;

use App\Core\Model;

class ActivityLog extends Model
{
    protected string $table = 'activity_logs';

    /**
     * Запис дії в лог
     * 
     * @param int|null $userId     ID користувача
     * @param string   $action     Тип дії
     * @param string|null $entityType Тип сутності
     * @param int|null $entityId   ID сутності
     * @param array|null $details  Додаткові деталі
     * @return int
     */
    public function log(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, ?array $details = null): int
    {
        return $this->create([
            'user_id'     => $userId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'details'     => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        ]);
    }

    /**
     * Отримання останніх логів (для адмін-панелі)
     * 
     * @param int $limit Кількість записів
     * @return array
     */
    public function getRecent(int $limit = 50): array
    {
        $sql = "SELECT al.*, u.name as user_name, u.email as user_email
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC
                LIMIT ?";

        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Отримання логів користувача 
     * 
     * @param int $userId ID користувача
     * @param int $limit  Кількість
     * @return array
     */
    public function getUserLogs(int $userId, int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }
}
