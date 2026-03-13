<?php
/**
 * Маршрутизатор додатку
 * Відповідає за обробку URL та виклик відповідних контролерів
 * 
 * @package App\Core
 */

namespace App\Core;

class Router
{
    /** @var array Масив зареєстрованих маршрутів */
    private array $routes = [];

    /**
     * Завантаження маршрутів з конфігураційного файлу
     * 
     * @param string $path Шлях до файлу маршрутів
     * @return self
     */
    public function loadRoutes(string $path): self
    {
        $this->routes = require $path;
        return $this;
    }

    /**
     * Парсинг URL-адреси з запиту
     * 
     * @return string Очищений URI
     */
    public function parseUrl(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = trim($uri, '/');
        return $uri;
    }

    /**
     * Обробка запиту та виклик відповідного контролера
     */
    public function dispatch(): void
    {
        $uri = $this->parseUrl();

        if (isset($this->routes[$uri])) {
            [$controllerName, $method] = $this->routes[$uri];
            $controllerClass = "App\\Controllers\\{$controllerName}";

            if (class_exists($controllerClass)) {
                $controller = new $controllerClass();

                if (method_exists($controller, $method)) {
                    $controller->$method();
                    return;
                }
            }
        }

        // Перевірка маршрутів з параметрами (events/show?id=1)
        $basePath = explode('?', $uri)[0];
        if (isset($this->routes[$basePath])) {
            [$controllerName, $method] = $this->routes[$basePath];
            $controllerClass = "App\\Controllers\\{$controllerName}";

            if (class_exists($controllerClass)) {
                $controller = new $controllerClass();
                if (method_exists($controller, $method)) {
                    $controller->$method();
                    return;
                }
            }
        }

        // 404 — маршрут не знайдено
        http_response_code(404);
        require __DIR__ . '/../Views/errors/404.php';
    }
}
