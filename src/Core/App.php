<?php
/**
 * Головний клас додатку
 * Ініціалізація та запуск системи
 * 
 * @package App\Core
 */

namespace App\Core;

class App
{
    /** @var Router Екземпляр маршрутизатора */
    private Router $router;

    /**
     * Конструктор — ініціалізація компонентів
     */
    public function __construct()
    {
        $this->loadEnvironment();
        $this->initSession();
        $this->router = new Router();
    }

    /**
     * Завантаження змінних оточення з .env
     */
    private function loadEnvironment(): void
    {
        $envPath = __DIR__ . '/../../.env';
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#')) {
                    continue;
                }
                if (str_contains($line, '=')) {
                    [$key, $value] = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value, " \t\n\r\0\x0B\"'");
                    $_ENV[$key] = $value;
                    putenv("{$key}={$value}");
                }
            }
        }
    }

    /**
     * Ініціалізація сесії
     */
    private function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Запуск додатку
     */
    public function run(): void
    {
        $this->router
            ->loadRoutes(__DIR__ . '/../../config/routes.php')
            ->dispatch();
    }
}
