<?php
/**
 * Модель події
 * Забезпечує роботу з подіями користувача
 * 
 * @package App\Models
 */

namespace App\Models;

use App\Core\Model;

class Event extends Model
{
    protected string $table = 'events';

    /**
     * Отримання подій користувача з інформацією про категорію
     * 
     * @param int    $userId   ID користувача
     * @param int    $page     Номер сторінки
     * @param int    $perPage  Кількість на сторінці
     * @param array  $filters  Фільтри [status, priority, category_id, search]
     * @return array
     */
    public function getUserEvents(int $userId, int $page = 1, int $perPage = 10, array $filters = []): array
    {
        $where = 'e.user_id = ?';
        $params = [$userId];

        if (!empty($filters['status'])) {
            $where .= ' AND e.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['priority'])) {
            $where .= ' AND e.priority = ?';
            $params[] = $filters['priority'];
        }

        if (!empty($filters['category_id'])) {
            $where .= ' AND e.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $where .= ' AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)';
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['date_from'])) {
            $where .= ' AND e.event_date >= ?';
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where .= ' AND e.event_date <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        // Підрахунок записів
        $countSql = "SELECT COUNT(*) as count FROM {$this->table} e WHERE {$where}";
        $total = (int) $this->db->fetch($countSql, $params)['count'];
        $pages = (int) ceil($total / $perPage);
        $page = max(1, min($page, $pages ?: 1));
        $offset = ($page - 1) * $perPage;

        // Вибірка з JOIN на категорії
        $sql = "SELECT e.*, c.name as category_name, c.color as category_color, c.icon as category_icon
                FROM {$this->table} e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE {$where}
                ORDER BY e.event_date ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $data = $this->db->fetchAll($sql, $params);

        return [
            'data'    => $data,
            'total'   => $total,
            'pages'   => $pages,
            'current' => $page,
            'perPage' => $perPage,
        ];
    }

    /**
     * Отримання однієї події з категорією
     * 
     * @param int $eventId ID події
     * @param int $userId  ID користувача (для перевірки доступу)
     * @return array|false
     */
    public function getEventWithCategory(int $eventId, int $userId): array|false
    {
        $sql = "SELECT e.*, c.name as category_name, c.color as category_color, c.icon as category_icon
                FROM {$this->table} e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.id = ? AND e.user_id = ?";

        return $this->db->fetch($sql, [$eventId, $userId]);
    }

    /**
     * Отримання найближчих подій
     * 
     * @param int $userId ID користувача
     * @param int $limit  Кількість
     * @return array
     */
    public function getUpcoming(int $userId, int $limit = 5): array
    {
        $sql = "SELECT e.*, c.name as category_name, c.color as category_color
                FROM {$this->table} e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.user_id = ? AND e.event_date >= NOW() AND e.status = 'upcoming'
                ORDER BY e.event_date ASC
                LIMIT ?";

        return $this->db->fetchAll($sql, [$userId, $limit]);
    }

    /**
     * Отримання подій на конкретний день
     * 
     * @param int    $userId ID користувача
     * @param string $date   Дата (Y-m-d)
     * @return array
     */
    public function getByDate(int $userId, string $date): array
    {
        $sql = "SELECT e.*, c.name as category_name, c.color as category_color
                FROM {$this->table} e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.user_id = ? AND DATE(e.event_date) = ?
                ORDER BY e.event_date ASC";

        return $this->db->fetchAll($sql, [$userId, $date]);
    }

    /**
     * Отримання подій за діапазон дат (для календаря)
     * 
     * @param int    $userId ID користувача
     * @param string $start  Початкова дата
     * @param string $end    Кінцева дата
     * @return array
     */
    public function getByDateRange(int $userId, string $start, string $end): array
    {
        $sql = "SELECT e.*, c.name as category_name, c.color as category_color
                FROM {$this->table} e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.user_id = ? AND e.event_date BETWEEN ? AND ?
                ORDER BY e.event_date ASC";

        return $this->db->fetchAll($sql, [$userId, $start, $end . ' 23:59:59']);
    }

    /**
     * Отримання статистики подій
     * 
     * @param int $userId ID користувача
     * @return array
     */
    public function getStatistics(int $userId): array
    {
        $stats = [];

        // Загальна кількість
        $stats['total'] = $this->count('user_id = ?', [$userId]);

        // За статусами
        $statusSql = "SELECT status, COUNT(*) as cnt FROM {$this->table} WHERE user_id = ? GROUP BY status";
        $statuses = $this->db->fetchAll($statusSql, [$userId]);
        $stats['by_status'] = array_column($statuses, 'cnt', 'status');

        // За пріоритетами
        $prioritySql = "SELECT priority, COUNT(*) as cnt FROM {$this->table} WHERE user_id = ? GROUP BY priority";
        $priorities = $this->db->fetchAll($prioritySql, [$userId]);
        $stats['by_priority'] = array_column($priorities, 'cnt', 'priority');

        // На цей тиждень
        $stats['this_week'] = $this->count(
            'user_id = ? AND event_date BETWEEN ? AND ?',
            [$userId, date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))]
        );

        // Сьогодні
        $stats['today'] = $this->count(
            'user_id = ? AND DATE(event_date) = CURDATE()',
            [$userId]
        );

        // За категоріями
        $catSql = "SELECT c.name, c.color, COUNT(e.id) as cnt
                   FROM {$this->table} e
                   JOIN categories c ON e.category_id = c.id
                   WHERE e.user_id = ?
                   GROUP BY c.id, c.name, c.color
                   ORDER BY cnt DESC";
        $stats['by_category'] = $this->db->fetchAll($catSql, [$userId]);

        // По місяцях (останні 6 місяців)
        $monthSql = "SELECT DATE_FORMAT(event_date, '%Y-%m') as month, COUNT(*) as cnt
                     FROM {$this->table}
                     WHERE user_id = ? AND event_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                     GROUP BY month
                     ORDER BY month ASC";
        $stats['by_month'] = $this->db->fetchAll($monthSql, [$userId]);

        return $stats;
    }

    /**
     * Автоматичне оновлення статусів (минулі події → completed)
     * 
     * @return int Кількість оновлених записів
     */
    public function updateExpiredStatuses(): int
    {
        $stmt = $this->db->query(
            "UPDATE {$this->table} SET status = 'completed' WHERE event_date < NOW() AND status = 'upcoming'"
        );
        return $stmt->rowCount();
    }

    /**
     * Отримання загальної кількості подій (для адмін-панелі)
     * 
     * @return int
     */
    public function getTotalCount(): int
    {
        return $this->count();
    }

    /**
     * Пошук подій
     * 
     * @param int    $userId ID користувача
     * @param string $query  Пошуковий запит
     * @return array
     */
    public function search(int $userId, string $query): array
    {
        $search = '%' . $query . '%';
        $sql = "SELECT e.*, c.name as category_name, c.color as category_color
                FROM {$this->table} e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.user_id = ? AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)
                ORDER BY e.event_date ASC
                LIMIT 20";

        return $this->db->fetchAll($sql, [$userId, $search, $search, $search]);
    }
}
