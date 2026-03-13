<?php
/**
 * Системна статистика (адмін)
 */
$pageTitle = 'Статистика';
$currentPage = 'admin';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-chart-bar"></i> Системна статистика</h1>
    <a href="/admin" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Адмін-панель</a>
</div>

<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <h3><?= $stats['users_total'] ?></h3>
            <p>Всього користувачів</p>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon"><i class="fas fa-user-check"></i></div>
        <div class="stat-info">
            <h3><?= $stats['users_active'] ?></h3>
            <p>Активних</p>
        </div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info">
            <h3><?= $stats['events_total'] ?></h3>
            <p>Всього подій</p>
        </div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <h3><?= $stats['events_upcoming'] ?></h3>
            <p>Заплановано</p>
        </div>
    </div>
    <div class="stat-card stat-danger">
        <div class="stat-icon"><i class="fas fa-bell"></i></div>
        <div class="stat-info">
            <h3><?= $stats['reminders_pending'] ?></h3>
            <p>Очікують відправки</p>
        </div>
    </div>
    <div class="stat-card stat-secondary">
        <div class="stat-icon"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <h3><?= $stats['reminders_sent'] ?></h3>
            <p>Відправлено</p>
        </div>
    </div>
</div>

<?php if (!empty($stats['events_by_day'])): ?>
<div class="card mt-20">
    <div class="card-header">
        <h3><i class="fas fa-chart-line"></i> Створення подій (30 днів)</h3>
    </div>
    <div class="card-body">
        <div class="simple-chart">
            <?php
            $maxCnt = max(array_column($stats['events_by_day'], 'cnt'));
            foreach ($stats['events_by_day'] as $day):
                $height = $maxCnt > 0 ? round(($day['cnt'] / $maxCnt) * 100) : 0;
            ?>
                <div class="chart-bar-wrapper">
                    <div class="chart-bar" style="height: <?= $height ?>%;" title="<?= $day['date'] ?>: <?= $day['cnt'] ?>">
                        <span class="chart-value"><?= $day['cnt'] ?></span>
                    </div>
                    <small><?= date('d.m', strtotime($day['date'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
