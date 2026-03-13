<?php
/**
 * API-контролер
 * Забезпечує REST API для AJAX-запитів (календар, статистика, сповіщення)
 * 
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Event;
use App\Models\Notification;

class ApiController extends Controller
{
    private Event $eventModel;
    private Notification $notificationModel;

    public function __construct()
    {
        parent::__construct();
        $this->eventModel = new Event();
        $this->notificationModel = new Notification();
    }

    /**
     * Перевірка авторизації для API-запитів
     */
    private function apiAuth(): void
    {
        if (!$this->isAuthenticated()) {
            $this->json(['error' => 'Unauthorized'], 401);
        }
    }

    /**
     * Отримання подій (з фільтрами)
     */
    public function events(): void
    {
        $this->apiAuth();
        $userId = $this->getUserId();

        $page = max(1, (int) ($this->input('page', 1)));
        $filters = [
            'status'   => $this->input('status', ''),
            'priority' => $this->input('priority', ''),
            'search'   => $this->input('search', ''),
        ];

        $events = $this->eventModel->getUserEvents($userId, $page, 20, $filters);
        $this->json($events);
    }

    /**
     * Найближчі події
     */
    public function upcoming(): void
    {
        $this->apiAuth();
        $limit = min(20, max(1, (int) ($this->input('limit', 5))));
        $events = $this->eventModel->getUpcoming($this->getUserId(), $limit);
        $this->json(['data' => $events]);
    }

    /**
     * Сповіщення користувача
     */
    public function notifications(): void
    {
        $this->apiAuth();
        $userId = $this->getUserId();

        $notifications = $this->notificationModel->getUserNotifications($userId, 10);
        $unreadCount = $this->notificationModel->getUnreadCount($userId);

        $this->json([
            'notifications' => $notifications,
            'unread_count'  => $unreadCount,
        ]);
    }

    /**
     * Статистика подій
     */
    public function statistics(): void
    {
        $this->apiAuth();
        $stats = $this->eventModel->getStatistics($this->getUserId());
        $this->json($stats);
    }

    /**
     * Дані для календарного представлення
     */
    public function calendarData(): void
    {
        $this->apiAuth();
        $userId = $this->getUserId();

        $start = $this->input('start', date('Y-m-01'));
        $end = $this->input('end', date('Y-m-t'));

        $events = $this->eventModel->getByDateRange($userId, $start, $end);

        // Форматування для календаря
        $calendarEvents = array_map(function ($event) {
            return [
                'id'          => $event['id'],
                'title'       => $event['title'],
                'start'       => $event['event_date'],
                'end'         => $event['end_date'] ?? $event['event_date'],
                'color'       => $event['color'] ?? $event['category_color'] ?? '#667eea',
                'priority'    => $event['priority'],
                'category'    => $event['category_name'] ?? '',
                'location'    => $event['location'] ?? '',
                'description' => $event['description'] ?? '',
            ];
        }, $events);

        $this->json($calendarEvents);
    }
}
