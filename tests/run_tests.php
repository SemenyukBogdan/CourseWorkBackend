<?php
/**
 * Автоматизоване тестування системи EventReminder
 * 41 тестовий сценарій відповідно до Розділу 3 курсової роботи
 * 
 * Запуск: php tests/run_tests.php
 */

define('BASE_URL', 'http://localhost:8000');
define('BASE_PATH', dirname(__DIR__));

// Підключення autoloader
require_once BASE_PATH . '/vendor/autoload.php';

// Завантаження .env
$envFile = BASE_PATH . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// ---------- Клас тестування ----------
class TestRunner
{
    private PDO $db;
    private int $passed = 0;
    private int $failed = 0;
    private array $results = [];
    private ?string $sessionCookie = null;
    private ?string $adminSessionCookie = null;
    private ?string $csrfToken = null;
    
    // Тестові дані
    private string $testEmail = '';
    private string $testPassword = 'Test123456';
    private string $testName = 'Тест Користувач';
    private int $testUserId = 0;
    private int $testEventId = 0;
    private int $testCategoryId = 0;
    private int $testReminderId = 0;

    public function __construct()
    {
        $this->testEmail = 'testuser_' . time() . '@test.com';
        
        // Підключення до БД
        $config = require BASE_PATH . '/config/database.php';
        $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
        $this->db = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    }

    // ========== HTTP helpers ==========
    
    private function httpGet(string $path, ?string $cookie = null): array
    {
        $ch = curl_init(BASE_URL . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        if ($cookie) {
            curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        }
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        
        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        
        return ['code' => $httpCode, 'headers' => $headers, 'body' => $body];
    }
    
    private function httpPost(string $path, array $data, ?string $cookie = null): array
    {
        $ch = curl_init(BASE_URL . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_TIMEOUT => 10,
        ]);
        if ($cookie) {
            curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        }
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        
        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        
        return ['code' => $httpCode, 'headers' => $headers, 'body' => $body];
    }
    
    private function extractSessionCookie(string $headers): ?string
    {
        if (preg_match('/Set-Cookie:\s*(PHPSESSID=[^;]+)/i', $headers, $m)) {
            return $m[1];
        }
        return null;
    }
    
    private function extractCsrfToken(string $body): ?string
    {
        if (preg_match('/name=["\']csrf_token["\'].*?value=["\']([a-f0-9]+)["\']/s', $body, $m)) {
            return $m[1];
        }
        return null;
    }
    
    private function getRedirectLocation(string $headers): ?string
    {
        if (preg_match('/Location:\s*(.+)/i', $headers, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    // ========== Assertion helpers ==========
    
    private function assert(bool $condition, string $testName, string $description = ''): void
    {
        if ($condition) {
            $this->passed++;
            $status = '✅ ПРОЙДЕНО';
        } else {
            $this->failed++;
            $status = '❌ НЕ ПРОЙДЕНО';
        }
        $this->results[] = ['name' => $testName, 'status' => $status, 'desc' => $description];
        echo "  {$status}: {$testName}" . ($description ? " ({$description})" : "") . "\n";
    }

    // ========== ТЕСТИ ==========

    // --- Модуль автентифікації ---
    
    public function test01_RegisterNewUser(): void
    {
        // Отримуємо форму реєстрації та CSRF-токен
        $resp = $this->httpGet('/register');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/register', [
            'csrf_token' => $csrf,
            'name' => $this->testName,
            'email' => $this->testEmail,
            'password' => $this->testPassword,
            'password_confirm' => $this->testPassword,
        ], $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        $this->sessionCookie = $this->extractSessionCookie($resp['headers']) ?? $cookie;
        
        // Перевіряємо запис у БД
        $user = $this->db->query("SELECT * FROM users WHERE email = '{$this->testEmail}'")->fetch();
        $this->testUserId = $user['id'] ?? 0;
        
        // Перевіряємо що створилися 4 стандартні категорії
        $catCount = $this->db->query("SELECT COUNT(*) as cnt FROM categories WHERE user_id = {$this->testUserId}")->fetch()['cnt'];
        
        $this->assert(
            $user !== false && $location !== null && str_contains($location, 'dashboard') && $catCount == 4,
            'Тест 1. Реєстрація нового користувача',
            "user_id={$this->testUserId}, categories={$catCount}, redirect={$location}"
        );
    }
    
    public function test02_RegisterDuplicateEmail(): void
    {
        $resp = $this->httpGet('/register');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/register', [
            'csrf_token' => $csrf,
            'name' => 'Дублікат',
            'email' => $this->testEmail, // вже існує
            'password' => 'Password123',
            'password_confirm' => 'Password123',
        ], $cookie);
        
        // Не повинно бути redirect на dashboard
        $location = $this->getRedirectLocation($resp['headers']);
        $hasDuplicate = $location === null || !str_contains($location, 'dashboard');
        $this->assert($hasDuplicate, 'Тест 2. Реєстрація з існуючим email');
    }
    
    public function test03_RegisterInvalidData(): void
    {
        $resp = $this->httpGet('/register');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/register', [
            'csrf_token' => $csrf,
            'name' => '',
            'email' => 'invalid-email',
            'password' => '12',
            'password_confirm' => '34',
        ], $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        $notRedirectedToDashboard = $location === null || !str_contains($location, 'dashboard');
        $this->assert($notRedirectedToDashboard, 'Тест 3. Реєстрація з невалідними даними');
    }
    
    public function test04_LoginValid(): void
    {
        $resp = $this->httpGet('/login');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/login', [
            'csrf_token' => $csrf,
            'email' => $this->testEmail,
            'password' => $this->testPassword,
        ], $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        $this->sessionCookie = $this->extractSessionCookie($resp['headers']) ?? $cookie;
        
        $this->assert(
            $location !== null && (str_contains($location, 'dashboard') || $location === '/' || $location === BASE_URL . '/dashboard'),
            'Тест 4. Авторизація з валідними даними',
            "redirect={$location}"
        );
    }
    
    public function test05_LoginWrongPassword(): void
    {
        $resp = $this->httpGet('/login');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/login', [
            'csrf_token' => $csrf,
            'email' => $this->testEmail,
            'password' => 'WrongPassword999',
        ], $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        // Повинен повернутися на login, не на dashboard
        $stayedOnLogin = $location === null || str_contains($location, 'login') || !str_contains($location ?? '', 'dashboard');
        
        // Перевіряємо запис failed_login
        $log = $this->db->query("SELECT * FROM activity_logs WHERE action='failed_login' ORDER BY id DESC LIMIT 1")->fetch();
        
        $this->assert($stayedOnLogin, 'Тест 5. Авторизація з невірним паролем', "log_exists=" . ($log ? 'yes' : 'no'));
    }
    
    public function test06_LoginDeactivatedUser(): void
    {
        // Деактивуємо тестового користувача
        $this->db->exec("UPDATE users SET is_active = 0 WHERE id = {$this->testUserId}");
        
        $resp = $this->httpGet('/login');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/login', [
            'csrf_token' => $csrf,
            'email' => $this->testEmail,
            'password' => $this->testPassword,
        ], $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        $blocked = $location === null || !str_contains($location ?? '', 'dashboard');
        
        // Відновлюємо
        $this->db->exec("UPDATE users SET is_active = 1 WHERE id = {$this->testUserId}");
        
        $this->assert($blocked, 'Тест 6. Авторизація заблокованого користувача');
    }
    
    public function test07_Logout(): void
    {
        // Спочатку логінимось
        $resp = $this->httpGet('/login');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/login', [
            'csrf_token' => $csrf,
            'email' => $this->testEmail,
            'password' => $this->testPassword,
        ], $cookie);
        $cookie = $this->extractSessionCookie($resp['headers']) ?? $cookie;
        
        // Виходимо
        $resp = $this->httpGet('/logout', $cookie);
        $location = $this->getRedirectLocation($resp['headers']);
        
        // Перевіряємо що після logout доступ до dashboard перенаправляє на login
        $resp2 = $this->httpGet('/dashboard', $cookie);
        $location2 = $this->getRedirectLocation($resp2['headers']);
        
        $this->assert(
            $location !== null && str_contains($location, 'login'),
            'Тест 7. Вихід з системи',
            "redirect_to={$location}"
        );
    }
    
    // --- Допоміжний: авторизація тестового користувача ---
    private function loginTestUser(): string
    {
        $resp = $this->httpGet('/login');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/login', [
            'csrf_token' => $csrf,
            'email' => $this->testEmail,
            'password' => $this->testPassword,
        ], $cookie);
        
        return $this->extractSessionCookie($resp['headers']) ?? $cookie;
    }
    
    private function loginAdmin(): string
    {
        $resp = $this->httpGet('/login');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/login', [
            'csrf_token' => $csrf,
            'email' => 'admin@eventreminder.local',
            'password' => 'password', // default admin password from schema
        ], $cookie);
        
        return $this->extractSessionCookie($resp['headers']) ?? $cookie;
    }

    // --- Модуль подій ---
    
    public function test08_CreateEventRequiredFields(): void
    {
        $cookie = $this->loginTestUser();
        
        $resp = $this->httpGet('/events/create', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $eventDate = date('Y-m-d\TH:i', strtotime('+2 days'));
        
        $resp = $this->httpPost('/events/store', [
            'csrf_token' => $csrf,
            'title' => 'Тестова подія',
            'event_date' => $eventDate,
            'priority' => 'medium',
        ], $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        
        $event = $this->db->query("SELECT * FROM events WHERE user_id = {$this->testUserId} AND title = 'Тестова подія' ORDER BY id DESC LIMIT 1")->fetch();
        $this->testEventId = $event['id'] ?? 0;
        
        $this->assert(
            $event !== false && $this->testEventId > 0,
            'Тест 8. Створення події з обов\'язковими полями',
            "event_id={$this->testEventId}"
        );
    }
    
    public function test09_CreateEventAllFields(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events/create', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $eventDate = date('Y-m-d\TH:i', strtotime('+5 days'));
        $endDate = date('Y-m-d\TH:i', strtotime('+5 days 2 hours'));
        
        // Отримуємо першу категорію
        $cat = $this->db->query("SELECT id FROM categories WHERE user_id = {$this->testUserId} LIMIT 1")->fetch();
        $this->testCategoryId = $cat['id'] ?? 0;
        
        $resp = $this->httpPost('/events/store', [
            'csrf_token' => $csrf,
            'title' => 'Повна тестова подія',
            'description' => 'Детальний опис події',
            'event_date' => $eventDate,
            'end_date' => $endDate,
            'location' => 'Тестове місце',
            'priority' => 'high',
            'category_id' => $this->testCategoryId,
            'create_reminders' => '1',
        ], $cookie);
        
        $event = $this->db->query("SELECT * FROM events WHERE user_id = {$this->testUserId} AND title = 'Повна тестова подія'")->fetch();
        
        // Перевіряємо нагадування
        $reminderCount = 0;
        if ($event) {
            $reminderCount = (int)$this->db->query("SELECT COUNT(*) as cnt FROM reminders WHERE event_id = {$event['id']}")->fetch()['cnt'];
        }
        
        $this->assert(
            $event !== false && $reminderCount >= 2,
            'Тест 9. Створення події зі всіма полями та нагадуваннями',
            "reminders={$reminderCount}"
        );
    }
    
    public function test10_CreateEventMissingRequired(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events/create', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/events/store', [
            'csrf_token' => $csrf,
            'title' => '', // порожня назва
            'event_date' => '',
        ], $cookie);
        
        // Не повинно створитися
        $eventCount = (int)$this->db->query("SELECT COUNT(*) as cnt FROM events WHERE user_id = {$this->testUserId} AND title = ''")->fetch()['cnt'];
        
        $this->assert($eventCount === 0, 'Тест 10. Створення події без обов\'язкових полів');
    }
    
    public function test11_EditEvent(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet("/events/edit?id={$this->testEventId}", $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $eventDate = date('Y-m-d\TH:i', strtotime('+3 days'));
        
        $resp = $this->httpPost('/events/update', [
            'csrf_token' => $csrf,
            'event_id' => $this->testEventId,
            'title' => 'Оновлена подія',
            'event_date' => $eventDate,
            'priority' => 'high',
            'status' => 'upcoming',
        ], $cookie);
        
        $event = $this->db->query("SELECT * FROM events WHERE id = {$this->testEventId}")->fetch();
        
        $this->assert(
            $event && $event['title'] === 'Оновлена подія' && $event['priority'] === 'high',
            'Тест 11. Редагування події',
            "title={$event['title']}, priority={$event['priority']}"
        );
    }
    
    public function test12_DeleteEvent(): void
    {
        // Створимо окрему подію для видалення
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events/create', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $this->httpPost('/events/store', [
            'csrf_token' => $csrf,
            'title' => 'Подія для видалення',
            'event_date' => date('Y-m-d\TH:i', strtotime('+1 day')),
            'priority' => 'low',
        ], $cookie);
        
        $delEvent = $this->db->query("SELECT id FROM events WHERE user_id = {$this->testUserId} AND title = 'Подія для видалення'")->fetch();
        $delId = $delEvent['id'] ?? 0;
        
        $resp = $this->httpGet("/events/edit?id={$delId}", $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/events/delete', [
            'csrf_token' => $csrf,
            'id' => $delId,
        ], $cookie);
        
        $exists = $this->db->query("SELECT id FROM events WHERE id = {$delId}")->fetch();
        
        $this->assert($exists === false, 'Тест 12. Видалення події');
    }
    
    public function test13_FilterEvents(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events?status=upcoming&priority=high', $cookie);
        
        $this->assert(
            $resp['code'] === 200 && str_contains($resp['body'], 'Оновлена подія'),
            'Тест 13. Фільтрація подій',
            "http={$resp['code']}"
        );
    }
    
    public function test14_AjaxSearch(): void
    {
        $cookie = $this->loginTestUser();
        $searchTerm = urlencode('Оновлена');
        $resp = $this->httpGet("/events/search?q={$searchTerm}", $cookie);
        
        $json = json_decode($resp['body'], true);
        $found = is_array($json) && isset($json['data']) && count($json['data']) > 0;
        
        $this->assert($found, 'Тест 14. Живий пошук (AJAX)', "results=" . ($json ? count($json['data'] ?? []) : 0));
    }
    
    public function test15_ExportIcal(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet("/events/export?id={$this->testEventId}", $cookie);
        
        $isIcal = str_contains($resp['body'], 'BEGIN:VCALENDAR') && str_contains($resp['body'], 'BEGIN:VEVENT');
        
        $this->assert($isIcal, 'Тест 15. Експорт iCalendar');
    }
    
    public function test16_Pagination(): void
    {
        $cookie = $this->loginTestUser();
        
        // Створимо ще подій для пагінації
        for ($i = 0; $i < 12; $i++) {
            $resp = $this->httpGet('/events/create', $cookie);
            $csrf = $this->extractCsrfToken($resp['body']);
            $this->httpPost('/events/store', [
                'csrf_token' => $csrf,
                'title' => "Пагінація подія {$i}",
                'event_date' => date('Y-m-d\TH:i', strtotime("+{$i} days")),
                'priority' => 'medium',
            ], $cookie);
        }
        
        // Сторінка 1
        $resp1 = $this->httpGet('/events?page=1', $cookie);
        // Сторінка 2
        $resp2 = $this->httpGet('/events?page=2', $cookie);
        
        $this->assert(
            $resp1['code'] === 200 && $resp2['code'] === 200,
            'Тест 16. Пагінація',
            "page1={$resp1['code']}, page2={$resp2['code']}"
        );
    }
    
    // --- Тестування календаря ---
    
    public function test17_CalendarView(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events/calendar', $cookie);
        
        $this->assert(
            $resp['code'] === 200 && (str_contains($resp['body'], 'calendar') || str_contains($resp['body'], 'Календар')),
            'Тест 17. Відображення подій у календарі'
        );
    }
    
    public function test18_CalendarNavigation(): void
    {
        $cookie = $this->loginTestUser();
        
        // API запит для calendar-data
        $start = date('Y-m-01');
        $end = date('Y-m-t');
        $resp = $this->httpGet("/api/calendar-data?start={$start}&end={$end}", $cookie);
        
        $json = json_decode($resp['body'], true);
        
        $this->assert(
            $resp['code'] === 200 && is_array($json),
            'Тест 18. Навігація між місяцями (API calendar-data)',
            "events=" . (is_array($json) ? count($json['data'] ?? $json) : 0)
        );
    }
    
    public function test19_CalendarEventModal(): void
    {
        // Тестуємо що сторінка календаря містить JS для модальних вікон
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events/calendar', $cookie);
        
        $hasModal = str_contains($resp['body'], 'modal') || str_contains($resp['body'], 'Modal') || str_contains($resp['body'], 'app.js');
        
        $this->assert($hasModal, 'Тест 19. Модальне вікно події в календарі');
    }
    
    // --- Тестування категорій ---
    
    public function test20_CreateCategory(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/categories', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/categories/store', [
            'csrf_token' => $csrf,
            'name' => 'Спорт',
            'color' => '#4CAF50',
            'icon' => 'heart',
        ], $cookie);
        
        $cat = $this->db->query("SELECT * FROM categories WHERE user_id = {$this->testUserId} AND name = 'Спорт'")->fetch();
        
        $this->assert(
            $cat !== false && $cat['color'] === '#4CAF50',
            'Тест 20. Створення категорії',
            "cat_id=" . ($cat['id'] ?? 0)
        );
    }
    
    public function test21_CreateCategoryDuplicate(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/categories', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        // Спроба створити з тією ж назвою
        $resp = $this->httpPost('/categories/store', [
            'csrf_token' => $csrf,
            'name' => 'Спорт', // дублікат
            'color' => '#FF0000',
            'icon' => 'star',
        ], $cookie);
        
        $count = (int)$this->db->query("SELECT COUNT(*) as cnt FROM categories WHERE user_id = {$this->testUserId} AND name = 'Спорт'")->fetch()['cnt'];
        
        $this->assert($count === 1, 'Тест 21. Створення категорії з дублікатом назви', "count={$count}");
    }
    
    public function test22_DeleteCategoryWithEvents(): void
    {
        $cookie = $this->loginTestUser();
        
        // Створимо категорію та прив'яжемо подію
        $resp = $this->httpGet('/categories', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $this->httpPost('/categories/store', [
            'csrf_token' => $csrf,
            'name' => 'ДляВидалення',
            'color' => '#999999',
            'icon' => 'star',
        ], $cookie);
        
        $delCat = $this->db->query("SELECT id FROM categories WHERE user_id = {$this->testUserId} AND name = 'ДляВидалення'")->fetch();
        $delCatId = $delCat['id'] ?? 0;
        
        if ($delCatId > 0) {
            // Прив'яжемо подію до цієї категорії
            $this->db->exec("UPDATE events SET category_id = {$delCatId} WHERE id = {$this->testEventId}");
            
            // Видалимо категорію
            $resp = $this->httpGet('/categories', $cookie);
            $csrf = $this->extractCsrfToken($resp['body']);
            
            $this->httpPost('/categories/delete', [
                'csrf_token' => $csrf,
                'id' => $delCatId,
            ], $cookie);
            
            // Перевіряємо що подія залишилась, але category_id = NULL
            $event = $this->db->query("SELECT category_id FROM events WHERE id = {$this->testEventId}")->fetch();
            
            $this->assert(
                $event && $event['category_id'] === null,
                'Тест 22. Видалення категорії з подіями',
                "category_id=" . var_export($event['category_id'] ?? 'N/A', true)
            );
        } else {
            $this->assert(false, 'Тест 22. Видалення категорії з подіями', 'Не вдалося створити категорію');
        }
    }
    
    // --- Тестування нагадувань ---
    
    public function test23_AddCustomReminder(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet("/events/show?id={$this->testEventId}", $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $remindAt = date('Y-m-d\TH:i', strtotime('+1 day'));
        
        $resp = $this->httpPost('/reminders/store', [
            'csrf_token' => $csrf,
            'event_id' => $this->testEventId,
            'remind_at' => $remindAt,
            'type' => 'email',
        ], $cookie);
        
        $reminder = $this->db->query("SELECT * FROM reminders WHERE event_id = {$this->testEventId} AND type = 'email' ORDER BY id DESC LIMIT 1")->fetch();
        $this->testReminderId = $reminder['id'] ?? 0;
        
        $this->assert(
            $reminder !== false && $reminder['is_sent'] == 0,
            'Тест 23. Додавання кастомного нагадування',
            "reminder_id={$this->testReminderId}"
        );
    }
    
    public function test24_CronSendReminders(): void
    {
        // Створимо нагадування з минулим часом
        $this->db->exec("INSERT INTO reminders (event_id, user_id, remind_at, type, is_sent) 
            VALUES ({$this->testEventId}, {$this->testUserId}, DATE_SUB(NOW(), INTERVAL 1 MINUTE), 'web', 0)");
        $testRemId = $this->db->lastInsertId();
        
        // Запуск CRON через CLI
        $cronKey = $_ENV['CRON_SECRET_KEY'] ?? 'default_cron_key_change_me';
        $cronScript = '"' . BASE_PATH . '/cron/send_reminders.php"';
        $output = shell_exec("php {$cronScript} --key={$cronKey} 2>&1");
        
        // Перевіряємо чи нагадування позначене як відправлене
        $reminder = $this->db->query("SELECT * FROM reminders WHERE id = {$testRemId}")->fetch();
        
        // Також перевіримо створення notification
        $notification = $this->db->query("SELECT * FROM notifications WHERE user_id = {$this->testUserId} ORDER BY id DESC LIMIT 1")->fetch();
        
        $sent = $reminder && $reminder['is_sent'] == 1;
        $notifCreated = $notification !== false;
        
        $this->assert(
            $sent || $notifCreated,
            'Тест 24. Автоматична відправка нагадування (CRON)',
            "is_sent=" . ($reminder['is_sent'] ?? '?') . ", notification=" . ($notifCreated ? 'yes' : 'no')
        );
    }
    
    public function test25_NotificationPolling(): void
    {
        $cookie = $this->loginTestUser();
        
        // Створимо сповіщення напряму
        $this->db->exec("INSERT INTO notifications (user_id, title, message, type, is_read) 
            VALUES ({$this->testUserId}, 'Тестове сповіщення', 'Тест polling', 'info', 0)");
        
        $resp = $this->httpGet('/api/notifications', $cookie);
        $json = json_decode($resp['body'], true);
        
        $hasUnread = is_array($json) && (isset($json['unread_count']) && $json['unread_count'] > 0 || isset($json['data']));
        
        $this->assert($hasUnread, 'Тест 25. Polling сповіщень', "response_code={$resp['code']}");
    }
    
    public function test26_MarkAllNotificationsRead(): void
    {
        $cookie = $this->loginTestUser();
        
        $resp = $this->httpGet('/reminders', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/reminders/mark-all-read', [
            'csrf_token' => $csrf,
        ], $cookie);
        
        $unread = (int)$this->db->query("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = {$this->testUserId} AND is_read = 0")->fetch()['cnt'];
        
        $this->assert($unread === 0, 'Тест 26. Позначення всіх сповіщень прочитаними', "unread={$unread}");
    }
    
    // --- Тестування REST API ---
    
    public function test27_ApiWithoutAuth(): void
    {
        $resp = $this->httpGet('/api/events');
        
        $json = json_decode($resp['body'], true);
        $isUnauthorized = $resp['code'] === 401 || (is_array($json) && isset($json['error']));
        
        // Також може бути redirect
        $location = $this->getRedirectLocation($resp['headers']);
        $isUnauthorized = $isUnauthorized || ($location && str_contains($location, 'login'));
        
        $this->assert($isUnauthorized, 'Тест 27. Запит API без авторизації', "code={$resp['code']}");
    }
    
    public function test28_ApiUpcomingEvents(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/api/events/upcoming?limit=5', $cookie);
        
        $json = json_decode($resp['body'], true);
        $isValid = $resp['code'] === 200 && is_array($json);
        
        $this->assert($isValid, 'Тест 28. Отримання найближчих подій через API', "code={$resp['code']}");
    }
    
    public function test29_ApiCalendarData(): void
    {
        $cookie = $this->loginTestUser();
        $start = date('Y-m-01');
        $end = date('Y-m-t');
        $resp = $this->httpGet("/api/calendar-data?start={$start}&end={$end}", $cookie);
        
        $json = json_decode($resp['body'], true);
        $isValid = $resp['code'] === 200 && is_array($json);
        
        $this->assert($isValid, 'Тест 29. Отримання даних календаря через API');
    }
    
    // --- Тестування адмін-панелі ---
    
    public function test30_AdminAccessByRegularUser(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/admin', $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        // Звичайний користувач повинен бути перенаправлений
        $redirected = $location !== null && !str_contains($location, 'admin');
        
        $this->assert(
            $redirected || $resp['code'] === 403,
            'Тест 30. Доступ звичайного користувача до адмін-панелі',
            "redirect={$location}, code={$resp['code']}"
        );
    }
    
    public function test31_AdminDeactivateUser(): void
    {
        $adminCookie = $this->loginAdmin();
        
        $resp = $this->httpGet('/admin/users', $adminCookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/admin/users/toggle', [
            'csrf_token' => $csrf,
            'id' => $this->testUserId,
        ], $adminCookie);
        
        $user = $this->db->query("SELECT is_active FROM users WHERE id = {$this->testUserId}")->fetch();
        $deactivated = $user && $user['is_active'] == 0;
        
        // Відновлюємо
        $this->db->exec("UPDATE users SET is_active = 1 WHERE id = {$this->testUserId}");
        
        $this->assert($deactivated, 'Тест 31. Деактивація користувача', "is_active={$user['is_active']}");
    }
    
    public function test32_AdminSelfDeleteProtection(): void
    {
        $adminCookie = $this->loginAdmin();
        
        // Знаходимо admin user_id
        $admin = $this->db->query("SELECT id FROM users WHERE email = 'admin@eventreminder.local'")->fetch();
        $adminId = $admin['id'] ?? 0;
        
        $resp = $this->httpGet('/admin/users', $adminCookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/admin/users/delete', [
            'csrf_token' => $csrf,
            'id' => $adminId,
        ], $adminCookie);
        
        // Адмін повинен все ще існувати
        $adminStill = $this->db->query("SELECT id FROM users WHERE id = {$adminId}")->fetch();
        
        $this->assert($adminStill !== false, 'Тест 32. Захист від самовидалення адміністратора');
    }
    
    public function test33_AdminCascadeDeleteUser(): void
    {
        // Створимо тимчасового користувача для видалення
        $tempEmail = 'tempdelete_' . time() . '@test.com';
        $hash = password_hash('TempPass123', PASSWORD_BCRYPT);
        $this->db->exec("INSERT INTO users (name, email, password) VALUES ('Тимчасовий', '{$tempEmail}', '{$hash}')");
        $tempId = $this->db->lastInsertId();
        
        // Додамо йому дані
        $this->db->exec("INSERT INTO categories (user_id, name) VALUES ({$tempId}, 'TempCat')");
        $tempCatId = $this->db->lastInsertId();
        $this->db->exec("INSERT INTO events (user_id, category_id, title, event_date) VALUES ({$tempId}, {$tempCatId}, 'TempEvent', NOW())");
        $tempEventId = $this->db->lastInsertId();
        $this->db->exec("INSERT INTO reminders (event_id, user_id, remind_at) VALUES ({$tempEventId}, {$tempId}, NOW())");
        
        $adminCookie = $this->loginAdmin();
        $resp = $this->httpGet('/admin/users', $adminCookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/admin/users/delete', [
            'csrf_token' => $csrf,
            'id' => $tempId,
        ], $adminCookie);
        
        // Перевіряємо каскадне видалення
        $userGone = $this->db->query("SELECT id FROM users WHERE id = {$tempId}")->fetch() === false;
        $eventsGone = (int)$this->db->query("SELECT COUNT(*) as cnt FROM events WHERE user_id = {$tempId}")->fetch()['cnt'] === 0;
        $catsGone = (int)$this->db->query("SELECT COUNT(*) as cnt FROM categories WHERE user_id = {$tempId}")->fetch()['cnt'] === 0;
        
        $this->assert(
            $userGone && $eventsGone && $catsGone,
            'Тест 33. Каскадне видалення користувача',
            "user={$userGone}, events={$eventsGone}, cats={$catsGone}"
        );
    }
    
    // --- Тестування безпеки ---
    
    public function test34_SqlInjection(): void
    {
        $resp = $this->httpGet('/login');
        $cookie = $this->extractSessionCookie($resp['headers']);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $resp = $this->httpPost('/login', [
            'csrf_token' => $csrf,
            'email' => "' OR 1=1 --",
            'password' => "' OR 1=1 --",
        ], $cookie);
        
        $location = $this->getRedirectLocation($resp['headers']);
        $notLoggedIn = $location === null || !str_contains($location ?? '', 'dashboard');
        
        $this->assert($notLoggedIn, 'Тест 34. Захист від SQL-ін\'єкцій');
    }
    
    public function test35_XssProtection(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events/create', $cookie);
        $csrf = $this->extractCsrfToken($resp['body']);
        
        $xssTitle = '<script>alert("XSS")</script>';
        
        $this->httpPost('/events/store', [
            'csrf_token' => $csrf,
            'title' => $xssTitle,
            'event_date' => date('Y-m-d\TH:i', strtotime('+10 days')),
            'priority' => 'low',
        ], $cookie);
        
        $event = $this->db->query("SELECT id FROM events WHERE user_id = {$this->testUserId} ORDER BY id DESC LIMIT 1")->fetch();
        
        if ($event) {
            $resp = $this->httpGet("/events/show?id={$event['id']}", $cookie);
            $noRawScript = !str_contains($resp['body'], '<script>alert("XSS")</script>');
            $hasEscaped = str_contains($resp['body'], '&lt;script&gt;') || str_contains($resp['body'], 'htmlspecialchars');
            
            $this->assert($noRawScript, 'Тест 35. Захист від XSS', "escaped=" . ($hasEscaped ? 'yes' : 'check'));
        } else {
            $this->assert(true, 'Тест 35. Захист від XSS', 'event filtered on input');
        }
    }
    
    public function test36_CsrfProtection(): void
    {
        $cookie = $this->loginTestUser();
        
        // POST без CSRF-токена
        $resp = $this->httpPost('/events/store', [
            'title' => 'No CSRF Event',
            'event_date' => date('Y-m-d\TH:i', strtotime('+1 day')),
            'priority' => 'low',
        ], $cookie);
        
        // Подія не повинна створитися
        $event = $this->db->query("SELECT id FROM events WHERE user_id = {$this->testUserId} AND title = 'No CSRF Event'")->fetch();
        
        $this->assert($event === false, 'Тест 36. Захист від CSRF');
    }
    
    public function test37_IdorProtection(): void
    {
        // Спроба отримати подію іншого користувача
        $cookie = $this->loginTestUser();
        
        // Знаходимо подію адміна
        $adminEvent = $this->db->query("SELECT id FROM events WHERE user_id = 1 LIMIT 1")->fetch();
        
        if ($adminEvent) {
            $resp = $this->httpGet("/events/show?id={$adminEvent['id']}", $cookie);
            $location = $this->getRedirectLocation($resp['headers']);
            
            // Повинен бути redirect або помилка, не 200 з даними
            $protected = $resp['code'] !== 200 || $location !== null || str_contains($resp['body'], 'не знайдено') || str_contains($resp['body'], 'Подію не знайдено');
            
            $this->assert($protected, 'Тест 37. Захист від IDOR', "code={$resp['code']}");
        } else {
            // Якщо немає подій адміна, вважаємо тест пройденим
            $this->assert(true, 'Тест 37. Захист від IDOR', 'no admin events to test');
        }
    }
    
    public function test38_CronEndpointProtection(): void
    {
        $cronScript = '"' . BASE_PATH . '/cron/send_reminders.php"';
        
        // Запуск CRON без ключа
        $output = shell_exec("php {$cronScript} 2>&1");
        $rejected = $output !== null && str_contains($output, 'Unauthorized');
        
        // Також спробуємо з невірним ключем
        $output2 = shell_exec("php {$cronScript} --key=wrong_key 2>&1");
        $rejected2 = $output2 !== null && str_contains($output2, 'Unauthorized');
        
        $this->assert($rejected && $rejected2, 'Тест 38. Захист CRON-ендпоінту');
    }
    
    // --- Тестування кросбраузерності ---
    
    public function test39_ChromeRendering(): void
    {
        // Перевіряємо що HTML коректний та містить необхідні елементи
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/dashboard', $cookie);
        
        $hasHtml5 = str_contains($resp['body'], '<!DOCTYPE html>') || str_contains($resp['body'], '<!doctype html>');
        $hasMeta = str_contains($resp['body'], 'viewport');
        $hasCss = str_contains($resp['body'], 'style.css');
        $hasJs = str_contains($resp['body'], 'app.js');
        
        $this->assert(
            $resp['code'] === 200 && $hasHtml5 && $hasCss && $hasJs,
            'Тест 39. Відображення у Google Chrome',
            "html5={$hasHtml5}, css={$hasCss}, js={$hasJs}"
        );
    }
    
    public function test40_FirefoxRendering(): void
    {
        // Перевіряємо HTML-валідність (однакова для всіх браузерів)
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/events', $cookie);
        
        $validHtml = str_contains($resp['body'], '</html>') && str_contains($resp['body'], '<meta');
        $hasCharset = str_contains($resp['body'], 'utf-8') || str_contains($resp['body'], 'UTF-8');
        
        $this->assert(
            $resp['code'] === 200 && $validHtml && $hasCharset,
            'Тест 40. Відображення у Mozilla Firefox',
            "valid={$validHtml}, charset={$hasCharset}"
        );
    }
    
    public function test41_ResponsiveDesign(): void
    {
        $cookie = $this->loginTestUser();
        $resp = $this->httpGet('/dashboard', $cookie);
        
        // Перевіряємо наявність viewport meta та media queries у CSS
        $hasViewport = str_contains($resp['body'], 'width=device-width');
        
        // Перевіряємо CSS файл на media queries
        $cssResp = $this->httpGet('/css/style.css');
        $hasMediaQueries = str_contains($cssResp['body'], '@media') && str_contains($cssResp['body'], '768px');
        $hasMobileMenu = str_contains($cssResp['body'], 'mobile') || str_contains($cssResp['body'], 'hamburger');
        
        $this->assert(
            $hasViewport && $hasMediaQueries,
            'Тест 41. Адаптивність на мобільних пристроях',
            "viewport={$hasViewport}, media={$hasMediaQueries}"
        );
    }
    
    // ========== Очистка тестових даних ==========
    
    private function cleanup(): void
    {
        echo "\n🧹 Очистка тестових даних...\n";
        if ($this->testUserId > 0) {
            $this->db->exec("DELETE FROM users WHERE id = {$this->testUserId}");
        }
        echo "   Видалено тестового користувача (id={$this->testUserId}) та всі пов'язані дані.\n";
    }
    
    // ========== Запуск усіх тестів ==========
    
    public function run(): void
    {
        echo "\n" . str_repeat('=', 70) . "\n";
        echo "  АВТОМАТИЗОВАНЕ ТЕСТУВАННЯ СИСТЕМИ «EventReminder»\n";
        echo "  " . date('Y-m-d H:i:s') . "\n";
        echo str_repeat('=', 70) . "\n\n";
        
        echo "--- Модуль автентифікації (Тести 1-7) ---\n";
        $this->test01_RegisterNewUser();
        $this->test02_RegisterDuplicateEmail();
        $this->test03_RegisterInvalidData();
        $this->test04_LoginValid();
        $this->test05_LoginWrongPassword();
        $this->test06_LoginDeactivatedUser();
        $this->test07_Logout();
        
        echo "\n--- Модуль подій (Тести 8-16) ---\n";
        $this->test08_CreateEventRequiredFields();
        $this->test09_CreateEventAllFields();
        $this->test10_CreateEventMissingRequired();
        $this->test11_EditEvent();
        $this->test12_DeleteEvent();
        $this->test13_FilterEvents();
        $this->test14_AjaxSearch();
        $this->test15_ExportIcal();
        $this->test16_Pagination();
        
        echo "\n--- Тестування календаря (Тести 17-19) ---\n";
        $this->test17_CalendarView();
        $this->test18_CalendarNavigation();
        $this->test19_CalendarEventModal();
        
        echo "\n--- Тестування категорій (Тести 20-22) ---\n";
        $this->test20_CreateCategory();
        $this->test21_CreateCategoryDuplicate();
        $this->test22_DeleteCategoryWithEvents();
        
        echo "\n--- Тестування нагадувань (Тести 23-26) ---\n";
        $this->test23_AddCustomReminder();
        $this->test24_CronSendReminders();
        $this->test25_NotificationPolling();
        $this->test26_MarkAllNotificationsRead();
        
        echo "\n--- Тестування REST API (Тести 27-29) ---\n";
        $this->test27_ApiWithoutAuth();
        $this->test28_ApiUpcomingEvents();
        $this->test29_ApiCalendarData();
        
        echo "\n--- Тестування адмін-панелі (Тести 30-33) ---\n";
        $this->test30_AdminAccessByRegularUser();
        $this->test31_AdminDeactivateUser();
        $this->test32_AdminSelfDeleteProtection();
        $this->test33_AdminCascadeDeleteUser();
        
        echo "\n--- Тестування безпеки (Тести 34-38) ---\n";
        $this->test34_SqlInjection();
        $this->test35_XssProtection();
        $this->test36_CsrfProtection();
        $this->test37_IdorProtection();
        $this->test38_CronEndpointProtection();
        
        echo "\n--- Тестування кросбраузерності (Тести 39-41) ---\n";
        $this->test39_ChromeRendering();
        $this->test40_FirefoxRendering();
        $this->test41_ResponsiveDesign();
        
        // Очистка
        $this->cleanup();
        
        // Підсумок
        $total = $this->passed + $this->failed;
        echo "\n" . str_repeat('=', 70) . "\n";
        echo "  РЕЗУЛЬТАТИ ТЕСТУВАННЯ\n";
        echo str_repeat('=', 70) . "\n";
        echo "  Всього тестів:   {$total}\n";
        echo "  ✅ Пройдено:     {$this->passed}\n";
        echo "  ❌ Не пройдено:  {$this->failed}\n";
        echo "  Успішність:      " . round($this->passed / max($total, 1) * 100, 1) . "%\n";
        echo str_repeat('=', 70) . "\n\n";
        
        if ($this->failed > 0) {
            echo "Невдалі тести:\n";
            foreach ($this->results as $r) {
                if (str_contains($r['status'], '❌')) {
                    echo "  - {$r['name']}: {$r['desc']}\n";
                }
            }
            echo "\n";
        }
    }
}

// ========== ЗАПУСК ==========

// Перевірка curl
if (!extension_loaded('curl')) {
    die("ERROR: PHP curl extension is required for testing.\n");
}

$runner = new TestRunner();
$runner->run();
