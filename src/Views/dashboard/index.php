<?php
/**
 * Дашборд — головна сторінка
 */
$pageTitle = 'Дашборд';
$currentPage = 'dashboard';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-tachometer-alt"></i> Дашборд</h1>
    <a href="/events/create" class="btn btn-primary">
        <i class="fas fa-plus"></i> Нова подія
    </a>
</div>

<!-- Статистичні картки -->
<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info">
            <h3><?= $statistics['total'] ?? 0 ?></h3>
            <p>Всього подій</p>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <h3><?= $statistics['by_status']['upcoming'] ?? 0 ?></h3>
            <p>Заплановано</p>
        </div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
        <div class="stat-info">
            <h3><?= $statistics['today'] ?? 0 ?></h3>
            <p>Сьогодні</p>
        </div>
    </div>
    <div class="stat-card stat-danger">
        <div class="stat-icon"><i class="fas fa-bell"></i></div>
        <div class="stat-info">
            <h3><?= $unreadCount ?? 0 ?></h3>
            <p>Сповіщень</p>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <!-- Події на сьогодні -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-calendar-day"></i> Сьогодні (<?= date('d.m.Y') ?>)</h3>
        </div>
        <div class="card-body">
            <?php if (empty($todayEvents)): ?>
                <div class="empty-state">
                    <i class="fas fa-sun"></i>
                    <p>На сьогодні подій немає</p>
                </div>
            <?php else: ?>
                <div class="event-list">
                    <?php foreach ($todayEvents as $event): ?>
                        <a href="/events/show?id=<?= $event['id'] ?>" class="event-item">
                            <div class="event-color-bar" style="background-color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>"></div>
                            <div class="event-item-content">
                                <div class="event-item-title"><?= htmlspecialchars($event['title']) ?></div>
                                <div class="event-item-meta">
                                    <span><i class="fas fa-clock"></i> <?= date('H:i', strtotime($event['event_date'])) ?></span>
                                    <?php if ($event['location']): ?>
                                        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($event['location']) ?></span>
                                    <?php endif; ?>
                                    <span class="priority-badge priority-<?= $event['priority'] ?>">
                                        <?= match($event['priority']) { 'high' => 'Високий', 'medium' => 'Середній', 'low' => 'Низький' } ?>
                                    </span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Найближчі події -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Найближчі події</h3>
            <a href="/events" class="btn btn-sm btn-outline">Всі події</a>
        </div>
        <div class="card-body">
            <?php if (empty($upcomingEvents)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-plus"></i>
                    <p>Немає запланованих подій</p>
                    <a href="/events/create" class="btn btn-sm btn-primary">Створити</a>
                </div>
            <?php else: ?>
                <div class="event-list">
                    <?php foreach ($upcomingEvents as $event): ?>
                        <a href="/events/show?id=<?= $event['id'] ?>" class="event-item">
                            <div class="event-color-bar" style="background-color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>"></div>
                            <div class="event-item-content">
                                <div class="event-item-title"><?= htmlspecialchars($event['title']) ?></div>
                                <div class="event-item-meta">
                                    <span><i class="fas fa-calendar"></i> <?= date('d.m.Y H:i', strtotime($event['event_date'])) ?></span>
                                    <?php if ($event['category_name']): ?>
                                        <span class="category-tag" style="background-color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>20; color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>">
                                            <?= htmlspecialchars($event['category_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Статистика по категоріях -->
<?php if (!empty($statistics['by_category'])): ?>
<div class="card mt-20">
    <div class="card-header">
        <h3><i class="fas fa-chart-pie"></i> Розподіл по категоріях</h3>
    </div>
    <div class="card-body">
        <div class="category-stats">
            <?php foreach ($statistics['by_category'] as $cat): ?>
                <div class="category-stat-item">
                    <div class="category-stat-color" style="background-color: <?= htmlspecialchars($cat['color']) ?>"></div>
                    <span class="category-stat-name"><?= htmlspecialchars($cat['name']) ?></span>
                    <span class="category-stat-count"><?= $cat['cnt'] ?></span>
                    <div class="category-stat-bar">
                        <div style="width: <?= $statistics['total'] > 0 ? round(($cat['cnt'] / $statistics['total']) * 100) : 0 ?>%; background-color: <?= htmlspecialchars($cat['color']) ?>"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Останні сповіщення -->
<?php if (!empty($notifications)): ?>
<div class="card mt-20">
    <div class="card-header">
        <h3><i class="fas fa-bell"></i> Останні сповіщення</h3>
        <a href="/reminders" class="btn btn-sm btn-outline">Усі</a>
    </div>
    <div class="card-body">
        <div class="notification-list">
            <?php foreach ($notifications as $notif): ?>
                <div class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?>">
                    <div class="notification-icon">
                        <i class="fas fa-<?= $notif['type'] === 'reminder' ? 'bell' : 'info-circle' ?>"></i>
                    </div>
                    <div class="notification-content">
                        <strong><?= htmlspecialchars($notif['title']) ?></strong>
                        <p><?= htmlspecialchars($notif['message'] ?? '') ?></p>
                        <small><?= date('d.m.Y H:i', strtotime($notif['created_at'])) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
