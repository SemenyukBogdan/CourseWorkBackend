<?php
/**
 * Головна сторінка адмін-панелі
 */
$pageTitle = 'Адмін-панель';
$currentPage = 'admin';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-shield-alt"></i> Адмін-панель</h1>
</div>

<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <h3><?= $totalUsers ?></h3>
            <p>Користувачів</p>
        </div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info">
            <h3><?= $totalEvents ?></h3>
            <p>Подій</p>
        </div>
    </div>
</div>

<!-- Швидкі посилання -->
<div class="grid grid-3 mt-20">
    <a href="/admin/users" class="card card-link">
        <div class="card-body text-center">
            <i class="fas fa-users-cog fa-3x text-primary"></i>
            <h3>Користувачі</h3>
            <p>Управління обліковими записами</p>
        </div>
    </a>
    <a href="/admin/statistics" class="card card-link">
        <div class="card-body text-center">
            <i class="fas fa-chart-bar fa-3x text-success"></i>
            <h3>Статистика</h3>
            <p>Аналітика системи</p>
        </div>
    </a>
    <a href="/admin/logs" class="card card-link">
        <div class="card-body text-center">
            <i class="fas fa-history fa-3x text-warning"></i>
            <h3>Логи</h3>
            <p>Журнал активності</p>
        </div>
    </a>
</div>

<!-- Останні дії -->
<div class="card mt-20">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> Останні дії</h3>
        <a href="/admin/logs" class="btn btn-sm btn-outline">Всі логи</a>
    </div>
    <div class="card-body">
        <?php if (empty($recentLogs)): ?>
            <p class="text-muted">Логів поки немає.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Час</th>
                            <th>Користувач</th>
                            <th>Дія</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLogs as $log): ?>
                            <tr>
                                <td><small><?= date('d.m.Y H:i:s', strtotime($log['created_at'])) ?></small></td>
                                <td><?= htmlspecialchars($log['user_name'] ?? 'Невідомий') ?></td>
                                <td>
                                    <span class="badge badge-info"><?= htmlspecialchars($log['action']) ?></span>
                                    <?php if ($log['entity_type']): ?>
                                        <small class="text-muted">(<?= $log['entity_type'] ?> #<?= $log['entity_id'] ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td><small><?= htmlspecialchars($log['ip_address'] ?? '') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
