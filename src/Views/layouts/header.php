<?php
/**
 * Шаблон заголовка сторінки (header)
 * Спільний для всіх сторінок додатку
 */

$pageTitle = ($pageTitle ?? 'Головна') . ' — Event Reminder';
$currentPage = $currentPage ?? '';
$userName = $_SESSION['user_name'] ?? '';
$userRole = $_SESSION['user_role'] ?? '';
$isAuth = isset($_SESSION['user_id']);

// Flash-повідомлення
$flashSuccess = \App\Core\Session::flash('flash_success');
$flashError = \App\Core\Session::flash('flash_error');

// Кількість непрочитаних сповіщень
$headerUnreadCount = 0;
if ($isAuth) {
    $notifModel = new \App\Models\Notification();
    $headerUnreadCount = $notifModel->getUnreadCount($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php if ($isAuth): ?>
    <nav class="navbar">
        <div class="navbar-container">
            <a href="/dashboard" class="navbar-brand">
                <i class="fas fa-bell"></i>
                <span>EventReminder</span>
            </a>

            <button class="navbar-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </button>

            <div class="navbar-menu" id="navMenu">
                <a href="/dashboard" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i> Дашборд
                </a>
                <a href="/events" class="nav-link <?= $currentPage === 'events' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-alt"></i> Події
                </a>
                <a href="/events/calendar" class="nav-link <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                    <i class="fas fa-calendar"></i> Календар
                </a>
                <a href="/categories" class="nav-link <?= $currentPage === 'categories' ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i> Категорії
                </a>
                <a href="/reminders" class="nav-link <?= $currentPage === 'reminders' ? 'active' : '' ?>">
                    <i class="fas fa-bell"></i> Нагадування
                    <?php if ($headerUnreadCount > 0): ?>
                        <span class="badge"><?= $headerUnreadCount ?></span>
                    <?php endif; ?>
                </a>
                <?php if ($userRole === 'admin'): ?>
                <a href="/admin" class="nav-link <?= $currentPage === 'admin' ? 'active' : '' ?>">
                    <i class="fas fa-shield-alt"></i> Адмін
                </a>
                <?php endif; ?>
            </div>

            <div class="navbar-user">
                <a href="/profile" class="nav-link user-link">
                    <i class="fas fa-user-circle"></i>
                    <span><?= htmlspecialchars($userName) ?></span>
                </a>
                <a href="/logout" class="nav-link logout-link" title="Вийти">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <main class="main-content">
        <div class="container">
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($flashSuccess) ?>
                    <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($flashError) ?>
                    <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>
