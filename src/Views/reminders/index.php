<?php
/**
 * Сторінка нагадувань та сповіщень
 */
$pageTitle = 'Нагадування';
$currentPage = 'reminders';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-bell"></i> Нагадування та сповіщення</h1>
    <?php $unread = array_filter($notifications, fn($n) => !$n['is_read']); ?>
    <?php if (!empty($unread)): ?>
        <a href="/reminders/mark-all-read" class="btn btn-outline">
            <i class="fas fa-check-double"></i> Прочитати всі
        </a>
    <?php endif; ?>
</div>

<div class="grid grid-2">
    <!-- Заплановані нагадування -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Заплановані нагадування</h3>
        </div>
        <div class="card-body">
            <?php if (empty($reminders)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <p>Активних нагадувань немає</p>
                </div>
            <?php else: ?>
                <div class="reminder-list">
                    <?php foreach ($reminders as $rem): ?>
                        <div class="reminder-item <?= $rem['is_sent'] ? 'sent' : '' ?>">
                            <div class="reminder-icon" style="color: <?= htmlspecialchars($rem['category_color'] ?? '#667eea') ?>">
                                <i class="fas fa-<?= $rem['is_sent'] ? 'check-circle' : 'bell' ?>"></i>
                            </div>
                            <div class="reminder-info">
                                <a href="/events/show?id=<?= $rem['event_id'] ?>">
                                    <strong><?= htmlspecialchars($rem['event_title']) ?></strong>
                                </a>
                                <div>
                                    <small>
                                        <i class="fas fa-bell"></i> Нагадування: <?= date('d.m.Y H:i', strtotime($rem['remind_at'])) ?><br>
                                        <i class="fas fa-calendar"></i> Подія: <?= date('d.m.Y H:i', strtotime($rem['event_date'])) ?>
                                    </small>
                                </div>
                                <span class="badge badge-sm">
                                    <?= match($rem['type']) { 'email' => '📧 Email', 'web' => '🌐 Web', 'both' => '📧+🌐' } ?>
                                </span>
                                <span class="priority-badge priority-<?= $rem['priority'] ?> badge-sm">
                                    <?= match($rem['priority']) { 'high' => 'Високий', 'medium' => 'Середній', 'low' => 'Низький' } ?>
                                </span>
                            </div>
                            <?php if (!$rem['is_sent']): ?>
                                <a href="/reminders/delete?id=<?= $rem['id'] ?>" class="btn btn-sm btn-danger"
                                   onclick="return confirm('Видалити нагадування?')">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php else: ?>
                                <span class="badge badge-success">Відправлено</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Сповіщення -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-inbox"></i> Сповіщення</h3>
        </div>
        <div class="card-body">
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>Сповіщень поки немає</p>
                </div>
            <?php else: ?>
                <div class="notification-list">
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?>">
                            <div class="notification-icon">
                                <i class="fas fa-<?= match($notif['type']) { 'reminder' => 'bell', 'system' => 'cog', default => 'info-circle' } ?>"></i>
                            </div>
                            <div class="notification-content">
                                <strong><?= htmlspecialchars($notif['title']) ?></strong>
                                <?php if ($notif['message']): ?>
                                    <p><?= htmlspecialchars($notif['message']) ?></p>
                                <?php endif; ?>
                                <small>
                                    <?= date('d.m.Y H:i', strtotime($notif['created_at'])) ?>
                                    <?php if ($notif['event_title']): ?>
                                        | <a href="/events/show?id=<?= $notif['event_id'] ?>"><?= htmlspecialchars($notif['event_title']) ?></a>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <?php if (!$notif['is_read']): ?>
                                <a href="/reminders/mark-read?id=<?= $notif['id'] ?>" class="btn btn-sm btn-outline" title="Прочитано">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
