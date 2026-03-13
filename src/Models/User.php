<?php
/**
 * Модель користувача
 * Забезпечує CRUD-операції та бізнес-логіку для таблиці users
 * 
 * @package App\Models
 */

namespace App\Models;

use App\Core\Model;
use App\Core\Database;

class User extends Model
{
    protected string $table = 'users';

    /**
     * Реєстрація нового користувача
     * 
     * @param string $name     Ім'я
     * @param string $email    Email
     * @param string $password Пароль (відкритий текст)
     * @return int ID створеного користувача
     */
    public function register(string $name, string $email, string $password): int
    {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        $userId = $this->create([
            'name'     => $name,
            'email'    => $email,
            'password' => $hashedPassword,
            'role'     => 'user',
        ]);

        // Створення стандартних категорій для нового користувача
        $defaultCategories = [
            ['name' => 'Робота',    'color' => '#4CAF50', 'icon' => 'briefcase'],
            ['name' => 'Навчання',  'color' => '#2196F3', 'icon' => 'book'],
            ['name' => 'Особисте',  'color' => '#FF9800', 'icon' => 'heart'],
            ['name' => 'Здоров\'я', 'color' => '#f44336', 'icon' => 'activity'],
        ];

        $categoryModel = new Category();
        foreach ($defaultCategories as $cat) {
            $categoryModel->create([
                'user_id' => $userId,
                'name'    => $cat['name'],
                'color'   => $cat['color'],
                'icon'    => $cat['icon'],
            ]);
        }

        return $userId;
    }

    /**
     * Аутентифікація користувача
     * 
     * @param string $email    Email
     * @param string $password Пароль
     * @return array|false Дані користувача або false
     */
    public function authenticate(string $email, string $password): array|false
    {
        $user = $this->findBy('email', $email);

        if ($user && password_verify($password, $user['password'])) {
            if (!$user['is_active']) {
                return false;
            }
            // Оновлення часу останнього входу
            $this->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
            return $user;
        }

        return false;
    }

    /**
     * Пошук користувача за email
     * 
     * @param string $email Email
     * @return array|false
     */
    public function findByEmail(string $email): array|false
    {
        return $this->findBy('email', $email);
    }

    /**
     * Оновлення пароля
     * 
     * @param int    $userId      ID користувача
     * @param string $newPassword Новий пароль
     * @return bool
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        return $this->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_BCRYPT),
        ]);
    }

    /**
     * Отримання кількості активних користувачів
     * 
     * @return int
     */
    public function getActiveCount(): int
    {
        return $this->count('is_active = 1');
    }

    /**
     * Отримання користувачів з пагінацією (для адмін-панелі)
     * 
     * @param int $page    Номер сторінки
     * @param int $perPage Кількість на сторінці
     * @return array
     */
    public function getPaginated(int $page = 1, int $perPage = 15): array
    {
        return $this->paginate($page, $perPage, null, [], 'created_at DESC');
    }
}
