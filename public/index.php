<?php
/**
 * Точка входу у додаток
 * Всі HTTP-запити перенаправляються сюди через .htaccess
 */

// Визначення кореневого каталогу
define('BASE_PATH', dirname(__DIR__));

// Autoloader (Composer)
$autoloader = BASE_PATH . '/vendor/autoload.php';
if (!file_exists($autoloader)) {
    die('Помилка: Виконайте "composer install" для встановлення залежностей.');
}
require_once $autoloader;

// Запуск додатку
$app = new \App\Core\App();
$app->run();
