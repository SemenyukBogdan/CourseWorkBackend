<?php
/**
 * Клас для роботи з сесіями
 * Забезпечує зберігання та отримання даних сесії, flash-повідомлень
 * 
 * @package App\Core
 */

namespace App\Core;

class Session
{
    /**
     * Встановлення значення сесії
     * 
     * @param string $key   Ключ
     * @param mixed  $value Значення
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Отримання значення з сесії
     * 
     * @param string $key     Ключ
     * @param mixed  $default Значення за замовчуванням
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Видалення значення з сесії
     * 
     * @param string $key Ключ
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Перевірка наявності ключа в сесії
     * 
     * @param string $key Ключ
     * @return bool
     */
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Отримання та видалення flash-повідомлення
     * 
     * @param string $key Тип повідомлення (flash_success, flash_error)
     * @return string|null
     */
    public static function flash(string $key): ?string
    {
        $value = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $value;
    }

    /**
     * Знищення сесії
     */
    public static function destroy(): void
    {
        session_unset();
        session_destroy();
    }
}
