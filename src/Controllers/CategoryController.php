<?php
/**
 * Контролер категорій
 * CRUD-операції для категорій подій
 * 
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\ActivityLog;

class CategoryController extends Controller
{
    private Category $categoryModel;
    private ActivityLog $activityLog;

    public function __construct()
    {
        parent::__construct();
        $this->categoryModel = new Category();
        $this->activityLog = new ActivityLog();
    }

    /**
     * Список категорій
     */
    public function index(): void
    {
        $this->requireAuth();
        $categories = $this->categoryModel->getUserCategories($this->getUserId());
        $csrf = $this->generateCsrfToken();

        $this->view('categories/index', [
            'categories' => $categories,
            'csrf'       => $csrf,
        ]);
    }

    /**
     * Створення категорії
     */
    public function store(): void
    {
        $this->requireAuth();

        if (!$this->isMethod('POST') || !$this->verifyCsrfToken()) {
            $this->redirect('categories');
        }

        $userId = $this->getUserId();

        $validator = new Validator($_POST);
        $validator->required('name', 'Назва категорії')
                  ->maxLength('name', 100, 'Назва');

        if (!$validator->isValid()) {
            Session::set('flash_error', $validator->getFirstError());
            $this->redirect('categories');
        }

        $name = trim($_POST['name']);

        if (!$this->categoryModel->isNameUnique($userId, $name)) {
            Session::set('flash_error', 'Категорія з такою назвою вже існує.');
            $this->redirect('categories');
        }

        $categoryId = $this->categoryModel->create([
            'user_id' => $userId,
            'name'    => $name,
            'color'   => $_POST['color'] ?? '#667eea',
            'icon'    => $_POST['icon'] ?? 'calendar',
        ]);

        $this->activityLog->log($userId, 'create_category', 'category', $categoryId, ['name' => $name]);

        Session::set('flash_success', 'Категорію створено.');
        $this->redirect('categories');
    }

    /**
     * Оновлення категорії
     */
    public function update(): void
    {
        $this->requireAuth();

        if (!$this->isMethod('POST') || !$this->verifyCsrfToken()) {
            $this->redirect('categories');
        }

        $userId = $this->getUserId();
        $categoryId = (int) ($_POST['category_id'] ?? 0);

        if (!$this->categoryModel->belongsToUser($categoryId, $userId)) {
            Session::set('flash_error', 'Категорію не знайдено.');
            $this->redirect('categories');
        }

        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            Session::set('flash_error', 'Назва категорії обов\'язкова.');
            $this->redirect('categories');
        }

        if (!$this->categoryModel->isNameUnique($userId, $name, $categoryId)) {
            Session::set('flash_error', 'Категорія з такою назвою вже існує.');
            $this->redirect('categories');
        }

        $this->categoryModel->update($categoryId, [
            'name'  => $name,
            'color' => $_POST['color'] ?? '#667eea',
            'icon'  => $_POST['icon'] ?? 'calendar',
        ]);

        $this->activityLog->log($userId, 'update_category', 'category', $categoryId, ['name' => $name]);

        Session::set('flash_success', 'Категорію оновлено.');
        $this->redirect('categories');
    }

    /**
     * Видалення категорії
     */
    public function delete(): void
    {
        $this->requireAuth();
        $categoryId = (int) $this->input('id');
        $userId = $this->getUserId();

        if (!$this->categoryModel->belongsToUser($categoryId, $userId)) {
            Session::set('flash_error', 'Категорію не знайдено.');
            $this->redirect('categories');
        }

        $category = $this->categoryModel->find($categoryId);
        $this->categoryModel->delete($categoryId);

        $this->activityLog->log($userId, 'delete_category', 'category', $categoryId, [
            'name' => $category['name'] ?? '',
        ]);

        Session::set('flash_success', 'Категорію видалено.');
        $this->redirect('categories');
    }
}
