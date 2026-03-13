<?php
/**
 * Контролер подій
 * CRUD-операції, пошук, фільтрація, експорт подій
 * 
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Event;
use App\Models\Category;
use App\Models\Reminder;
use App\Models\ActivityLog;

class EventController extends Controller
{
    private Event $eventModel;
    private Category $categoryModel;
    private Reminder $reminderModel;
    private ActivityLog $activityLog;

    public function __construct()
    {
        parent::__construct();
        $this->eventModel = new Event();
        $this->categoryModel = new Category();
        $this->reminderModel = new Reminder();
        $this->activityLog = new ActivityLog();
    }

    /**
     * Список подій з фільтрацією та пагінацією
     */
    public function index(): void
    {
        $this->requireAuth();
        $userId = $this->getUserId();

        $page = max(1, (int) ($this->input('page', 1)));
        $filters = [
            'status'      => $this->input('status', ''),
            'priority'    => $this->input('priority', ''),
            'category_id' => $this->input('category_id', ''),
            'search'      => $this->input('search', ''),
            'date_from'   => $this->input('date_from', ''),
            'date_to'     => $this->input('date_to', ''),
        ];

        $events = $this->eventModel->getUserEvents($userId, $page, 10, $filters);
        $categories = $this->categoryModel->getUserCategories($userId);

        $this->view('events/index', [
            'events'     => $events,
            'categories' => $categories,
            'filters'    => $filters,
        ]);
    }

    /**
     * Форма створення нової події
     */
    public function create(): void
    {
        $this->requireAuth();
        $categories = $this->categoryModel->getUserCategories($this->getUserId());
        $csrf = $this->generateCsrfToken();
        $old = Session::flash('old_input') ?? [];

        $this->view('events/create', [
            'categories' => $categories,
            'csrf'       => $csrf,
            'old'        => $old,
        ]);
    }

    /**
     * Збереження нової події
     */
    public function store(): void
    {
        $this->requireAuth();

        if (!$this->isMethod('POST') || !$this->verifyCsrfToken()) {
            $this->redirect('events');
        }

        $validator = new Validator($_POST);
        $validator->required('title', 'Назва події')
                  ->maxLength('title', 255, 'Назва')
                  ->required('event_date', 'Дата події')
                  ->datetime('event_date')
                  ->in('priority', ['low', 'medium', 'high'])
                  ->maxLength('description', 5000, 'Опис')
                  ->maxLength('location', 255, 'Місце');

        if (!$validator->isValid()) {
            Session::set('flash_error', $validator->getFirstError());
            Session::set('old_input', $_POST);
            $this->redirect('events/create');
        }

        $userId = $this->getUserId();
        $eventDate = str_replace('T', ' ', $_POST['event_date']) . ':00';

        $data = [
            'user_id'     => $userId,
            'title'       => trim($_POST['title']),
            'description' => trim($_POST['description'] ?? ''),
            'event_date'  => $eventDate,
            'location'    => trim($_POST['location'] ?? ''),
            'priority'    => $_POST['priority'] ?? 'medium',
            'status'      => 'upcoming',
        ];

        // Категорія
        if (!empty($_POST['category_id'])) {
            $data['category_id'] = (int) $_POST['category_id'];
        }

        // Дата завершення
        if (!empty($_POST['end_date'])) {
            $data['end_date'] = str_replace('T', ' ', $_POST['end_date']) . ':00';
        }

        // Рекурентність
        if (!empty($_POST['is_recurring'])) {
            $data['is_recurring'] = 1;
            $data['recurrence_type'] = $_POST['recurrence_type'] ?? 'weekly';
            $data['recurrence_end'] = $_POST['recurrence_end'] ?? null;
        }

        // Колір
        if (!empty($_POST['color'])) {
            $data['color'] = $_POST['color'];
        }

        $eventId = $this->eventModel->create($data);

        // Створення нагадувань
        $reminderType = $_POST['reminder_type'] ?? 'both';
        if (!empty($_POST['create_reminders'])) {
            $this->reminderModel->createDefaultReminders($eventId, $userId, $eventDate, $reminderType);
        }

        // Кастомне нагадування
        if (!empty($_POST['custom_remind_at'])) {
            $customRemindAt = str_replace('T', ' ', $_POST['custom_remind_at']) . ':00';
            $this->reminderModel->create([
                'event_id'  => $eventId,
                'user_id'   => $userId,
                'remind_at' => $customRemindAt,
                'type'      => $reminderType,
            ]);
        }

        $this->activityLog->log($userId, 'create_event', 'event', $eventId, [
            'title' => $data['title'],
        ]);

        Session::set('flash_success', 'Подію успішно створено!');
        $this->redirect('events');
    }

    /**
     * Перегляд деталей події
     */
    public function show(): void
    {
        $this->requireAuth();
        $eventId = (int) $this->input('id');
        $userId = $this->getUserId();

        $event = $this->eventModel->getEventWithCategory($eventId, $userId);

        if (!$event) {
            Session::set('flash_error', 'Подію не знайдено.');
            $this->redirect('events');
        }

        // Нагадування для цієї події
        $reminders = $this->reminderModel->where('event_id', $eventId);

        $this->view('events/show', [
            'event'     => $event,
            'reminders' => $reminders,
        ]);
    }

    /**
     * Форма редагування події
     */
    public function edit(): void
    {
        $this->requireAuth();
        $eventId = (int) $this->input('id');
        $userId = $this->getUserId();

        $event = $this->eventModel->getEventWithCategory($eventId, $userId);

        if (!$event) {
            Session::set('flash_error', 'Подію не знайдено.');
            $this->redirect('events');
        }

        $categories = $this->categoryModel->getUserCategories($userId);
        $csrf = $this->generateCsrfToken();

        $this->view('events/edit', [
            'event'      => $event,
            'categories' => $categories,
            'csrf'       => $csrf,
        ]);
    }

    /**
     * Оновлення події
     */
    public function update(): void
    {
        $this->requireAuth();

        if (!$this->isMethod('POST') || !$this->verifyCsrfToken()) {
            $this->redirect('events');
        }

        $eventId = (int) ($_POST['event_id'] ?? 0);
        $userId = $this->getUserId();

        $event = $this->eventModel->getEventWithCategory($eventId, $userId);
        if (!$event) {
            Session::set('flash_error', 'Подію не знайдено.');
            $this->redirect('events');
        }

        $validator = new Validator($_POST);
        $validator->required('title', 'Назва події')
                  ->required('event_date', 'Дата події')
                  ->in('priority', ['low', 'medium', 'high'])
                  ->in('status', ['upcoming', 'completed', 'cancelled']);

        if (!$validator->isValid()) {
            Session::set('flash_error', $validator->getFirstError());
            $this->redirect("events/edit?id={$eventId}");
        }

        $eventDate = str_replace('T', ' ', $_POST['event_date']);
        if (strlen($eventDate) === 16) {
            $eventDate .= ':00';
        }

        $data = [
            'title'       => trim($_POST['title']),
            'description' => trim($_POST['description'] ?? ''),
            'event_date'  => $eventDate,
            'location'    => trim($_POST['location'] ?? ''),
            'priority'    => $_POST['priority'] ?? 'medium',
            'status'      => $_POST['status'] ?? 'upcoming',
            'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        ];

        if (!empty($_POST['end_date'])) {
            $data['end_date'] = str_replace('T', ' ', $_POST['end_date']) . ':00';
        }

        if (!empty($_POST['is_recurring'])) {
            $data['is_recurring'] = 1;
            $data['recurrence_type'] = $_POST['recurrence_type'] ?? 'weekly';
            $data['recurrence_end'] = $_POST['recurrence_end'] ?? null;
        } else {
            $data['is_recurring'] = 0;
            $data['recurrence_type'] = null;
            $data['recurrence_end'] = null;
        }

        if (!empty($_POST['color'])) {
            $data['color'] = $_POST['color'];
        }

        $this->eventModel->update($eventId, $data);

        $this->activityLog->log($userId, 'update_event', 'event', $eventId, [
            'title' => $data['title'],
        ]);

        Session::set('flash_success', 'Подію успішно оновлено!');
        $this->redirect("events/show?id={$eventId}");
    }

    /**
     * Видалення події
     */
    public function delete(): void
    {
        $this->requireAuth();
        $eventId = (int) $this->input('id');
        $userId = $this->getUserId();

        $event = $this->eventModel->getEventWithCategory($eventId, $userId);
        if (!$event) {
            Session::set('flash_error', 'Подію не знайдено.');
            $this->redirect('events');
        }

        $this->reminderModel->deleteByEvent($eventId);
        $this->eventModel->delete($eventId);

        $this->activityLog->log($userId, 'delete_event', 'event', $eventId, [
            'title' => $event['title'],
        ]);

        Session::set('flash_success', 'Подію видалено.');
        $this->redirect('events');
    }

    /**
     * Пошук подій (AJAX)
     */
    public function search(): void
    {
        $this->requireAuth();
        $query = $this->input('q', '');
        $userId = $this->getUserId();

        if (empty($query)) {
            $this->json(['data' => []]);
        }

        $results = $this->eventModel->search($userId, $query);
        $this->json(['data' => $results]);
    }

    /**
     * Експорт події в iCalendar-форматі
     */
    public function exportIcal(): void
    {
        $this->requireAuth();
        $eventId = (int) $this->input('id');
        $userId = $this->getUserId();

        $event = $this->eventModel->getEventWithCategory($eventId, $userId);
        if (!$event) {
            Session::set('flash_error', 'Подію не знайдено.');
            $this->redirect('events');
        }

        $dtStart = date('Ymd\THis', strtotime($event['event_date']));
        $dtEnd = $event['end_date']
            ? date('Ymd\THis', strtotime($event['end_date']))
            : date('Ymd\THis', strtotime($event['event_date'] . ' +1 hour'));
        $now = date('Ymd\THis');
        $uid = uniqid('event-') . '@eventreminder.local';

        $ical = "BEGIN:VCALENDAR\r\n";
        $ical .= "VERSION:2.0\r\n";
        $ical .= "PRODID:-//Event Reminder System//UA\r\n";
        $ical .= "BEGIN:VEVENT\r\n";
        $ical .= "UID:{$uid}\r\n";
        $ical .= "DTSTART:{$dtStart}\r\n";
        $ical .= "DTEND:{$dtEnd}\r\n";
        $ical .= "DTSTAMP:{$now}\r\n";
        $ical .= "SUMMARY:" . $this->escapeIcal($event['title']) . "\r\n";
        if ($event['description']) {
            $ical .= "DESCRIPTION:" . $this->escapeIcal($event['description']) . "\r\n";
        }
        if ($event['location']) {
            $ical .= "LOCATION:" . $this->escapeIcal($event['location']) . "\r\n";
        }
        $ical .= "END:VEVENT\r\n";
        $ical .= "END:VCALENDAR\r\n";

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="event-' . $eventId . '.ics"');
        echo $ical;
        exit;
    }

    /**
     * Календарний вигляд
     */
    public function calendar(): void
    {
        $this->requireAuth();
        $this->view('events/calendar', []);
    }

    /**
     * Екранування тексту для iCal-формату
     */
    private function escapeIcal(string $text): string
    {
        $text = str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $text);
        return $text;
    }
}
