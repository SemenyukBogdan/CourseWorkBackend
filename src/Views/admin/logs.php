<?php
/**
 * Журнал активності (адмін)
 */
$pageTitle = 'Журнал активності';
$currentPage = 'admin';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-history"></i> Журнал активності</h1>
    <a href="/admin" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Адмін-панель</a>
</div>

<div class="card">
    <div class="card-header">
        <h3>Останні дії користувачів</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Дата/час</th>
                        <th>Користувач</th>
                        <th>Дія</th>
                        <th>Деталі</th>
                        <th>IP-адреса</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <span class="text-nowrap"><?= date('d.m.Y', strtotime($log['created_at'])) ?></span><br>
                                <small class="text-muted"><?= date('H:i:s', strtotime($log['created_at'])) ?></small>
                            </td>
                            <td>
                                <?= htmlspecialchars($log['user_name'] ?? 'Система') ?><br>
                                <small class="text-muted"><?= htmlspecialchars($log['user_email'] ?? '') ?></small>
                            </td>
                            <td>
                                <span class="action-badge action-<?= strstr($log['action'], '_', true) ?: $log['action'] ?>">
                                    <?= htmlspecialchars($log['action']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($log['details'] ?? '—') ?></td>
                            <td><code><?= htmlspecialchars($log['ip_address'] ?? '—') ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($logs)): ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-list"></i>
                <p>Журнал порожній</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
