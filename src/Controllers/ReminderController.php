<?php
/**
 * Контролер нагадувань
 * Керування нагадуваннями та сповіщеннями
 * 
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Reminder;
use App\Models\Notification;
use App\Models\Event;

class ReminderController extends Controller
{
    private Reminder $reminderModel;
    private Notification $notificationModel;
    private Event $eventModel;

    public function __construct()
    {
        parent::__construct();
        $this->reminderModel = new Reminder();
        $this->notificationModel = new Notification();
        $this->eventModel = new Event();
    }

    /**
     * Перегляд нагадувань та сповіщень
     */
    public function index(): void
    {
        $this->requireAuth();
        $userId = $this->getUserId();

        $reminders = $this->reminderModel->getUserReminders($userId);
        $notifications = $this->notificationModel->getUserNotifications($userId, 50);

        $this->view('reminders/index', [
            'reminders'     => $reminders,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Створення кастомного нагадування
     */
    public function store(): void
    {
        $this->requireAuth();

        if (!$this->isMethod('POST') || !$this->verifyCsrfToken()) {
            $this->redirect('reminders');
        }

        $userId = $this->getUserId();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $remindAt = $_POST['remind_at'] ?? '';
        $type = $_POST['type'] ?? 'both';

        // Перевірка, що подія належить користувачу
        $event = $this->eventModel->getEventWithCategory($eventId, $userId);
        if (!$event) {
            Session::set('flash_error', 'Подію не знайдено.');
            $this->redirect('reminders');
        }

        if (empty($remindAt)) {
            Session::set('flash_error', 'Вкажіть час нагадування.');
            $this->redirect('reminders');
        }

        $remindAtFormatted = str_replace('T', ' ', $remindAt);
        if (strlen($remindAtFormatted) === 16) {
            $remindAtFormatted .= ':00';
        }

        $this->reminderModel->create([
            'event_id'  => $eventId,
            'user_id'   => $userId,
            'remind_at' => $remindAtFormatted,
            'type'      => in_array($type, ['email', 'web', 'both']) ? $type : 'both',
        ]);

        Session::set('flash_success', 'Нагадування додано.');
        $this->redirect("events/show?id={$eventId}");
    }

    /**
     * Видалення нагадування
     */
    public function delete(): void
    {
        $this->requireAuth();
        $reminderId = (int) $this->input('id');
        $userId = $this->getUserId();

        $reminder = $this->reminderModel->find($reminderId);
        if (!$reminder || $reminder['user_id'] != $userId) {
            Session::set('flash_error', 'Нагадування не знайдено.');
            $this->redirect('reminders');
        }

        $this->reminderModel->delete($reminderId);
        Session::set('flash_success', 'Нагадування видалено.');
        $this->redirect('reminders');
    }

    /**
     * Позначити сповіщення як прочитане
     */
    public function markRead(): void
    {
        $this->requireAuth();
        $notificationId = (int) $this->input('id');
        $this->notificationModel->markAsRead($notificationId, $this->getUserId());

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            $this->json(['success' => true]);
        }
        $this->redirect('reminders');
    }

    /**
     * Позначити всі як прочитані
     */
    public function markAllRead(): void
    {
        $this->requireAuth();
        $this->notificationModel->markAllAsRead($this->getUserId());

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            $this->json(['success' => true]);
        }

        Session::set('flash_success', 'Всі сповіщення прочитано.');
        $this->redirect('reminders');
    }
}
