<?php
/**
 * Контролер адміністрування
 * Управління користувачами, перегляд логів, статистика системи
 * 
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use App\Models\Event;
use App\Models\ActivityLog;
use App\Models\Notification;

class AdminController extends Controller
{
    private User $userModel;
    private Event $eventModel;
    private ActivityLog $activityLog;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
        $this->eventModel = new Event();
        $this->activityLog = new ActivityLog();
    }

    /**
     * Головна сторінка адмін-панелі
     */
    public function index(): void
    {
        $this->requireAdmin();

        $totalUsers = $this->userModel->getActiveCount();
        $totalEvents = $this->eventModel->getTotalCount();
        $recentLogs = $this->activityLog->getRecent(10);

        $this->view('admin/index', [
            'totalUsers'  => $totalUsers,
            'totalEvents' => $totalEvents,
            'recentLogs'  => $recentLogs,
        ]);
    }

    /**
     * Управління користувачами
     */
    public function users(): void
    {
        $this->requireAdmin();
        $page = max(1, (int) ($this->input('page', 1)));
        $users = $this->userModel->getPaginated($page, 15);

        $this->view('admin/users', ['users' => $users]);
    }

    /**
     * Активація/деактивація користувача
     */
    public function toggleUser(): void
    {
        $this->requireAdmin();
        $userId = (int) $this->input('id');

        if ($userId === $this->getUserId()) {
            Session::set('flash_error', 'Не можна деактивувати власний обліковий запис.');
            $this->redirect('admin/users');
        }

        $user = $this->userModel->find($userId);
        if (!$user) {
            Session::set('flash_error', 'Користувача не знайдено.');
            $this->redirect('admin/users');
        }

        $newStatus = $user['is_active'] ? 0 : 1;
        $this->userModel->update($userId, ['is_active' => $newStatus]);

        $this->activityLog->log($this->getUserId(), 'toggle_user', 'user', $userId, [
            'new_status' => $newStatus ? 'active' : 'inactive',
        ]);

        Session::set('flash_success', 'Статус користувача змінено.');
        $this->redirect('admin/users');
    }

    /**
     * Видалення користувача
     */
    public function deleteUser(): void
    {
        $this->requireAdmin();
        $userId = (int) $this->input('id');

        if ($userId === $this->getUserId()) {
            Session::set('flash_error', 'Не можна видалити власний обліковий запис.');
            $this->redirect('admin/users');
        }

        $user = $this->userModel->find($userId);
        if (!$user) {
            Session::set('flash_error', 'Користувача не знайдено.');
            $this->redirect('admin/users');
        }

        $this->userModel->delete($userId);

        $this->activityLog->log($this->getUserId(), 'delete_user', 'user', $userId, [
            'email' => $user['email'],
        ]);

        Session::set('flash_success', 'Користувача видалено.');
        $this->redirect('admin/users');
    }

    /**
     * Всі події (адмін-перегляд)
     */
    public function events(): void
    {
        $this->requireAdmin();

        $db = $this->db;
        $page = max(1, (int) ($this->input('page', 1)));
        $perPage = 15;
        $offset = ($page - 1) * $perPage;

        $total = (int) $db->fetch("SELECT COUNT(*) as cnt FROM events")['cnt'];
        $pages = (int) ceil($total / $perPage);

        $events = $db->fetchAll(
            "SELECT e.*, u.name as user_name, u.email as user_email, c.name as category_name
             FROM events e
             JOIN users u ON e.user_id = u.id
             LEFT JOIN categories c ON e.category_id = c.id
             ORDER BY e.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );

        $this->view('admin/events', [
            'events' => ['data' => $events, 'total' => $total, 'pages' => $pages, 'current' => $page],
        ]);
    }

    /**
     * Системна статистика
     */
    public function statistics(): void
    {
        $this->requireAdmin();

        $db = $this->db;

        $stats = [
            'users_total' => (int) $db->fetch("SELECT COUNT(*) as cnt FROM users")['cnt'],
            'users_active' => (int) $db->fetch("SELECT COUNT(*) as cnt FROM users WHERE is_active = 1")['cnt'],
            'events_total' => (int) $db->fetch("SELECT COUNT(*) as cnt FROM events")['cnt'],
            'events_upcoming' => (int) $db->fetch("SELECT COUNT(*) as cnt FROM events WHERE status = 'upcoming'")['cnt'],
            'reminders_pending' => (int) $db->fetch("SELECT COUNT(*) as cnt FROM reminders WHERE is_sent = 0")['cnt'],
            'reminders_sent' => (int) $db->fetch("SELECT COUNT(*) as cnt FROM reminders WHERE is_sent = 1")['cnt'],
        ];

        // По днях за останні 30 днів
        $stats['events_by_day'] = $db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as cnt
             FROM events
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY DATE(created_at)
             ORDER BY date ASC"
        );

        $this->view('admin/statistics', ['stats' => $stats]);
    }

    /**
     * Перегляд логів активності
     */
    public function logs(): void
    {
        $this->requireAdmin();
        $logs = $this->activityLog->getRecent(100);

        $this->view('admin/logs', ['logs' => $logs]);
    }
}
