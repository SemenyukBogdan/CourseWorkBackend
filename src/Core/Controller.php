<?php
/**
 * Базовий контролер
 * Спільний функціонал для всіх контролерів
 * 
 * @package App\Core
 */

namespace App\Core;

class Controller
{
    /** @var Database Екземпляр БД */
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Рендеринг представлення з даними
     * 
     * @param string $view Шлях до файлу представлення (відносно Views/)
     * @param array  $data Масив даних для передачі в представлення
     */
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $viewPath = __DIR__ . '/../Views/' . $view . '.php';

        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            throw new \RuntimeException("Представлення [{$view}] не знайдено.");
        }
    }

    /**
     * Перенаправлення на іншу сторінку
     * 
     * @param string $url URL для перенаправлення
     */
    protected function redirect(string $url): void
    {
        header("Location: /{$url}");
        exit;
    }

    /**
     * Повернення JSON-відповіді
     * 
     * @param mixed $data    Дані для серіалізації
     * @param int   $status  HTTP статус-код
     */
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Перевірка, чи авторизований користувач
     * 
     * @return bool
     */
    protected function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Перевірка авторизації та перенаправлення
     */
    protected function requireAuth(): void
    {
        if (!$this->isAuthenticated()) {
            Session::set('flash_error', 'Необхідно авторизуватися для доступу.');
            $this->redirect('login');
        }
    }

    /**
     * Перевірка прав адміністратора
     */
    protected function requireAdmin(): void
    {
        $this->requireAuth();
        if (($_SESSION['user_role'] ?? '') !== 'admin') {
            Session::set('flash_error', 'Доступ заборонено. Потрібні права адміністратора.');
            $this->redirect('dashboard');
        }
    }

    /**
     * Отримання ID поточного користувача
     * 
     * @return int|null
     */
    protected function getUserId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Перевірка типу запиту
     * 
     * @param string $method HTTP-метод (GET, POST)
     * @return bool
     */
    protected function isMethod(string $method): bool
    {
        return strtoupper($_SERVER['REQUEST_METHOD']) === strtoupper($method);
    }

    /**
     * Отримання параметра з GET або POST
     * 
     * @param string $key     Назва параметра
     * @param mixed  $default Значення за замовчуванням
     * @return mixed
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Захист від CSRF-атак: генерація токена
     * 
     * @return string
     */
    protected function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Перевірка CSRF-токена
     * 
     * @return bool
     */
    protected function verifyCsrfToken(): bool
    {
        $token = $_POST['csrf_token'] ?? '';
        return hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
}
