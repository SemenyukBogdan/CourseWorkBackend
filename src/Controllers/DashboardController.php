<?php
/**
 * Контролер дашборду (головна сторінка)
 * 
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Event;
use App\Models\Notification;
use App\Models\Reminder;

class DashboardController extends Controller
{
    private Event $eventModel;
    private Notification $notificationModel;
    private Reminder $reminderModel;

    public function __construct()
    {
        parent::__construct();
        $this->eventModel = new Event();
        $this->notificationModel = new Notification();
        $this->reminderModel = new Reminder();
    }

    /**
     * Головна сторінка — дашборд з віджетами
     */
    public function index(): void
    {
        if (!$this->isAuthenticated()) {
            $this->redirect('login');
            return;
        }

        $userId = $this->getUserId();

        // Автоматичне оновлення статусів минулих подій
        $this->eventModel->updateExpiredStatuses();

        // Найближчі події
        $upcomingEvents = $this->eventModel->getUpcoming($userId, 8);

        // Події на сьогодні
        $todayEvents = $this->eventModel->getByDate($userId, date('Y-m-d'));

        // Статистика
        $statistics = $this->eventModel->getStatistics($userId);

        // Непрочитані сповіщення
        $unreadCount = $this->notificationModel->getUnreadCount($userId);
        $notifications = $this->notificationModel->getUserNotifications($userId, 5);

        // Невідправлені нагадування
        $pendingReminders = $this->reminderModel->getPendingCount($userId);

        $this->view('dashboard/index', [
            'upcomingEvents'   => $upcomingEvents,
            'todayEvents'      => $todayEvents,
            'statistics'       => $statistics,
            'unreadCount'      => $unreadCount,
            'notifications'    => $notifications,
            'pendingReminders' => $pendingReminders,
        ]);
    }
}
