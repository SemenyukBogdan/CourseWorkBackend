<?php
/**
 * Контролер аутентифікації
 * Обробляє реєстрацію, вхід, вихід та управління профілем
 * 
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;
use App\Models\ActivityLog;

class AuthController extends Controller
{
    private User $userModel;
    private ActivityLog $activityLog;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
        $this->activityLog = new ActivityLog();
    }

    /**
     * Сторінка входу / обробка форми входу
     */
    public function login(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('dashboard');
        }

        if ($this->isMethod('POST')) {
            if (!$this->verifyCsrfToken()) {
                Session::set('flash_error', 'Помилка безпеки. Спробуйте ще раз.');
                $this->redirect('login');
            }

            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $validator = new Validator($_POST);
            $validator->required('email', 'Email')->email('email')
                      ->required('password', 'Пароль');

            if (!$validator->isValid()) {
                Session::set('flash_error', $validator->getFirstError());
                $this->redirect('login');
            }

            $user = $this->userModel->authenticate($email, $password);

            if ($user) {
                Session::set('user_id', $user['id']);
                Session::set('user_name', $user['name']);
                Session::set('user_email', $user['email']);
                Session::set('user_role', $user['role']);

                $this->activityLog->log($user['id'], 'login', 'user', $user['id']);

                Session::set('flash_success', 'Ласкаво просимо, ' . htmlspecialchars($user['name']) . '!');
                $this->redirect('dashboard');
            } else {
                $this->activityLog->log(null, 'failed_login', 'user', null, ['email' => $email]);
                Session::set('flash_error', 'Невірний email або пароль, або обліковий запис деактивовано.');
                $this->redirect('login');
            }
        }

        $csrf = $this->generateCsrfToken();
        $this->view('auth/login', ['csrf' => $csrf]);
    }

    /**
     * Сторінка реєстрації / обробка форми реєстрації
     */
    public function register(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('dashboard');
        }

        if ($this->isMethod('POST')) {
            if (!$this->verifyCsrfToken()) {
                Session::set('flash_error', 'Помилка безпеки. Спробуйте ще раз.');
                $this->redirect('register');
            }

            $validator = new Validator($_POST);
            $validator->required('name', 'Ім\'я')
                      ->minLength('name', 2, 'Ім\'я')
                      ->maxLength('name', 100, 'Ім\'я')
                      ->required('email', 'Email')
                      ->email('email')
                      ->unique('email', 'users', 'email')
                      ->required('password', 'Пароль')
                      ->minLength('password', 6, 'Пароль')
                      ->matches('password', 'password_confirm');

            if (!$validator->isValid()) {
                Session::set('flash_error', $validator->getFirstError());
                Session::set('old_input', $_POST);
                $this->redirect('register');
            }

            $userId = $this->userModel->register(
                trim($_POST['name']),
                trim($_POST['email']),
                $_POST['password']
            );

            $this->activityLog->log($userId, 'register', 'user', $userId);

            // Автоматичний вхід після реєстрації
            $user = $this->userModel->find($userId);
            Session::set('user_id', $user['id']);
            Session::set('user_name', $user['name']);
            Session::set('user_email', $user['email']);
            Session::set('user_role', $user['role']);

            Session::set('flash_success', 'Реєстрація успішна! Ласкаво просимо!');
            $this->redirect('dashboard');
        }

        $csrf = $this->generateCsrfToken();
        $old = Session::flash('old_input') ?? [];
        $this->view('auth/register', ['csrf' => $csrf, 'old' => $old]);
    }

    /**
     * Вихід з системи
     */
    public function logout(): void
    {
        if ($this->isAuthenticated()) {
            $this->activityLog->log($this->getUserId(), 'logout', 'user', $this->getUserId());
        }
        Session::destroy();
        session_start();
        Session::set('flash_success', 'Ви успішно вийшли з системи.');
        $this->redirect('login');
    }

    /**
     * Сторінка профілю
     */
    public function profile(): void
    {
        $this->requireAuth();
        $user = $this->userModel->find($this->getUserId());
        $csrf = $this->generateCsrfToken();
        $this->view('auth/profile', ['user' => $user, 'csrf' => $csrf]);
    }

    /**
     * Оновлення профілю
     */
    public function updateProfile(): void
    {
        $this->requireAuth();

        if (!$this->isMethod('POST') || !$this->verifyCsrfToken()) {
            $this->redirect('profile');
        }

        $userId = $this->getUserId();
        $validator = new Validator($_POST);
        $validator->required('name', 'Ім\'я')
                  ->minLength('name', 2, 'Ім\'я')
                  ->required('email', 'Email')
                  ->email('email')
                  ->unique('email', 'users', 'email', $userId);

        if (!$validator->isValid()) {
            Session::set('flash_error', $validator->getFirstError());
            $this->redirect('profile');
        }

        $this->userModel->update($userId, [
            'name'                => trim($_POST['name']),
            'email'               => trim($_POST['email']),
            'timezone'            => $_POST['timezone'] ?? 'Europe/Kyiv',
            'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
        ]);

        Session::set('user_name', trim($_POST['name']));
        Session::set('user_email', trim($_POST['email']));

        $this->activityLog->log($userId, 'update_profile', 'user', $userId);
        Session::set('flash_success', 'Профіль успішно оновлено.');
        $this->redirect('profile');
    }

    /**
     * Зміна пароля
     */
    public function changePassword(): void
    {
        $this->requireAuth();

        if (!$this->isMethod('POST') || !$this->verifyCsrfToken()) {
            $this->redirect('profile');
        }

        $userId = $this->getUserId();
        $user = $this->userModel->find($userId);

        // Перевірка поточного пароля
        if (!password_verify($_POST['current_password'] ?? '', $user['password'])) {
            Session::set('flash_error', 'Поточний пароль невірний.');
            $this->redirect('profile');
        }

        $validator = new Validator($_POST);
        $validator->required('new_password', 'Новий пароль')
                  ->minLength('new_password', 6, 'Новий пароль')
                  ->matches('new_password', 'new_password_confirm');

        if (!$validator->isValid()) {
            Session::set('flash_error', $validator->getFirstError());
            $this->redirect('profile');
        }

        $this->userModel->updatePassword($userId, $_POST['new_password']);
        $this->activityLog->log($userId, 'change_password', 'user', $userId);

        Session::set('flash_success', 'Пароль успішно змінено.');
        $this->redirect('profile');
    }
}
