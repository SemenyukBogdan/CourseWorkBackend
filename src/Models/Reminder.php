<?php
/**
 * Модель нагадування
 * Забезпечує планування та відправку нагадувань
 * 
 * @package App\Models
 */

namespace App\Models;

use App\Core\Model;

class Reminder extends Model
{
    protected string $table = 'reminders';

    /**
     * Отримання нагадувань користувача з інформацією про подію
     * 
     * @param int $userId ID користувача
     * @return array
     */
    public function getUserReminders(int $userId): array
    {
        $sql = "SELECT r.*, e.title as event_title, e.event_date, e.priority, e.location,
                       c.name as category_name, c.color as category_color
                FROM {$this->table} r
                JOIN events e ON r.event_id = e.id
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE r.user_id = ? AND e.status = 'upcoming'
                ORDER BY r.remind_at ASC";

        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Отримання нагадувань, які потрібно відправити зараз
     * 
     * @return array
     */
    public function getPendingReminders(): array
    {
        $sql = "SELECT r.*, e.title as event_title, e.description as event_description,
                       e.event_date, e.priority, e.location,
                       u.name as user_name, u.email as user_email, u.email_notifications
                FROM {$this->table} r
                JOIN events e ON r.event_id = e.id
                JOIN users u ON r.user_id = u.id
                WHERE r.is_sent = 0 AND r.remind_at <= NOW() AND e.status = 'upcoming' AND u.is_active = 1
                ORDER BY r.remind_at ASC
                LIMIT 50";

        return $this->db->fetchAll($sql);
    }

    /**
     * Позначення нагадування як відправленого
     * 
     * @param int $reminderId ID нагадування
     * @return bool
     */
    public function markAsSent(int $reminderId): bool
    {
        return $this->update($reminderId, [
            'is_sent' => 1,
            'sent_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Створення нагадування за замовчуванням для події
     * Автоматично створює нагадування за 1 годину, 1 день до події
     * 
     * @param int    $eventId   ID події
     * @param int    $userId    ID користувача
     * @param string $eventDate Дата події
     * @param string $type      Тип нагадування
     */
    public function createDefaultReminders(int $eventId, int $userId, string $eventDate, string $type = 'both'): void
    {
        $eventTimestamp = strtotime($eventDate);
        $now = time();

        // За 1 годину до події
        $oneHourBefore = $eventTimestamp - 3600;
        if ($oneHourBefore > $now) {
            $this->create([
                'event_id'  => $eventId,
                'user_id'   => $userId,
                'remind_at' => date('Y-m-d H:i:s', $oneHourBefore),
                'type'      => $type,
            ]);
        }

        // За 1 день до події
        $oneDayBefore = $eventTimestamp - 86400;
        if ($oneDayBefore > $now) {
            $this->create([
                'event_id'  => $eventId,
                'user_id'   => $userId,
                'remind_at' => date('Y-m-d H:i:s', $oneDayBefore),
                'type'      => $type,
            ]);
        }
    }

    /**
     * Видалення всіх нагадувань для події
     * 
     * @param int $eventId ID події
     * @return bool
     */
    public function deleteByEvent(int $eventId): bool
    {
        $stmt = $this->db->query(
            "DELETE FROM {$this->table} WHERE event_id = ?",
            [$eventId]
        );
        return $stmt->rowCount() >= 0;
    }

    /**
     * Підрахунок невідправлених нагадувань
     * 
     * @param int $userId ID користувача
     * @return int
     */
    public function getPendingCount(int $userId): int
    {
        return $this->count('user_id = ? AND is_sent = 0', [$userId]);
    }
}
