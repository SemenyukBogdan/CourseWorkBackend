<?php
/**
 * Модель сповіщень (web-нотифікації)
 * 
 * @package App\Models
 */

namespace App\Models;

use App\Core\Model;

class Notification extends Model
{
    protected string $table = 'notifications';

    /**
     * Отримання сповіщень користувача
     * 
     * @param int $userId ID користувача
     * @param int $limit  Кількість
     * @return array
     */
    public function getUserNotifications(int $userId, int $limit = 20): array
    {
        $sql = "SELECT n.*, e.title as event_title
                FROM {$this->table} n
                LEFT JOIN events e ON n.event_id = e.id
                WHERE n.user_id = ?
                ORDER BY n.created_at DESC
                LIMIT ?";

        return $this->db->fetchAll($sql, [$userId, $limit]);
    }

    /**
     * Отримання кількості непрочитаних сповіщень
     * 
     * @param int $userId ID користувача
     * @return int
     */
    public function getUnreadCount(int $userId): int
    {
        return $this->count('user_id = ? AND is_read = 0', [$userId]);
    }

    /**
     * Позначення сповіщення як прочитаного
     * 
     * @param int $notificationId ID сповіщення
     * @param int $userId         ID користувача
     * @return bool
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->query(
            "UPDATE {$this->table} SET is_read = 1 WHERE id = ? AND user_id = ?",
            [$notificationId, $userId]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Позначення всіх сповіщень як прочитаних
     * 
     * @param int $userId ID користувача
     * @return bool
     */
    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db->query(
            "UPDATE {$this->table} SET is_read = 1 WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
        return $stmt->rowCount() >= 0;
    }

    /**
     * Створення сповіщення-нагадування
     * 
     * @param int    $userId  ID користувача
     * @param int    $eventId ID події
     * @param string $title   Заголовок
     * @param string $message Текст повідомлення
     * @return int ID сповіщення
     */
    public function createReminder(int $userId, int $eventId, string $title, string $message): int
    {
        return $this->create([
            'user_id'  => $userId,
            'event_id' => $eventId,
            'title'    => $title,
            'message'  => $message,
            'type'     => 'reminder',
        ]);
    }
}
