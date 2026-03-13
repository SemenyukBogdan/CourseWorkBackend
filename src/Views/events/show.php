<?php
/**
 * Перегляд деталей події
 */
$pageTitle = htmlspecialchars($event['title']);
$currentPage = 'events';
require __DIR__ . '/../layouts/header.php';

$eventDate = strtotime($event['event_date']);
$now = time();
$diff = $eventDate - $now;
$isUpcoming = $diff > 0 && $event['status'] === 'upcoming';

if ($isUpcoming) {
    $days = floor($diff / 86400);
    $hours = floor(($diff % 86400) / 3600);
    $timeLeft = $days > 0 ? "{$days} дн. {$hours} год." : "{$hours} год. " . floor(($diff % 3600) / 60) . ' хв.';
} else {
    $timeLeft = '';
}
?>

<div class="page-header">
    <h1>
        <?php if ($event['color']): ?>
            <span class="color-dot-lg" style="background-color: <?= htmlspecialchars($event['color']) ?>"></span>
        <?php endif; ?>
        <?= htmlspecialchars($event['title']) ?>
    </h1>
    <div class="page-actions">
        <a href="/events/export?id=<?= $event['id'] ?>" class="btn btn-outline" title="Завантажити iCal">
            <i class="fas fa-download"></i> iCal
        </a>
        <a href="/events/edit?id=<?= $event['id'] ?>" class="btn btn-warning">
            <i class="fas fa-edit"></i> Редагувати
        </a>
        <a href="/events/delete?id=<?= $event['id'] ?>" class="btn btn-danger"
           onclick="return confirm('Видалити подію?')">
            <i class="fas fa-trash"></i> Видалити
        </a>
        <a href="/events" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Назад
        </a>
    </div>
</div>

<?php if ($isUpcoming): ?>
    <div class="countdown-bar">
        <i class="fas fa-hourglass-half"></i>
        До початку події залишилось: <strong><?= $timeLeft ?></strong>
    </div>
<?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-info-circle"></i> Деталі події</h3>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-calendar"></i> Початок:</span>
                    <span class="detail-value"><?= date('d.m.Y H:i', strtotime($event['event_date'])) ?></span>
                </div>

                <?php if ($event['end_date']): ?>
                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-calendar-check"></i> Завершення:</span>
                    <span class="detail-value"><?= date('d.m.Y H:i', strtotime($event['end_date'])) ?></span>
                </div>
                <?php endif; ?>

                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-flag"></i> Пріоритет:</span>
                    <span class="priority-badge priority-<?= $event['priority'] ?>">
                        <?= match($event['priority']) { 'high' => '🔴 Високий', 'medium' => '🟡 Середній', 'low' => '🟢 Низький' } ?>
                    </span>
                </div>

                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-info"></i> Статус:</span>
                    <span class="status-badge status-<?= $event['status'] ?>">
                        <?= match($event['status']) { 'upcoming' => 'Заплановано', 'completed' => 'Завершено', 'cancelled' => 'Скасовано' } ?>
                    </span>
                </div>

                <?php if ($event['location']): ?>
                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-map-marker-alt"></i> Місце:</span>
                    <span class="detail-value"><?= htmlspecialchars($event['location']) ?></span>
                </div>
                <?php endif; ?>

                <?php if ($event['category_name']): ?>
                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-tag"></i> Категорія:</span>
                    <span class="category-tag" style="background-color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>20; color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>">
                        <?= htmlspecialchars($event['category_name']) ?>
                    </span>
                </div>
                <?php endif; ?>

                <?php if ($event['is_recurring']): ?>
                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-redo"></i> Повторення:</span>
                    <span class="detail-value">
                        <?= match($event['recurrence_type']) { 'daily' => 'Щодня', 'weekly' => 'Щотижня', 'monthly' => 'Щомісяця', 'yearly' => 'Щороку', default => '' } ?>
                        <?= $event['recurrence_end'] ? ' до ' . date('d.m.Y', strtotime($event['recurrence_end'])) : '' ?>
                    </span>
                </div>
                <?php endif; ?>

                <div class="detail-item">
                    <span class="detail-label"><i class="fas fa-clock"></i> Створено:</span>
                    <span class="detail-value"><?= date('d.m.Y H:i', strtotime($event['created_at'])) ?></span>
                </div>
            </div>

            <?php if ($event['description']): ?>
            <div class="detail-description mt-20">
                <h4>Опис</h4>
                <p><?= nl2br(htmlspecialchars($event['description'])) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Нагадування для цієї події -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-bell"></i> Нагадування</h3>
        </div>
        <div class="card-body">
            <?php if (empty($reminders)): ?>
                <div class="empty-state-sm">
                    <p>Нагадувань немає</p>
                </div>
            <?php else: ?>
                <div class="reminder-list">
                    <?php foreach ($reminders as $rem): ?>
                        <div class="reminder-item <?= $rem['is_sent'] ? 'sent' : '' ?>">
                            <div class="reminder-icon">
                                <i class="fas fa-<?= $rem['is_sent'] ? 'check-circle' : 'clock' ?>"></i>
                            </div>
                            <div class="reminder-info">
                                <strong><?= date('d.m.Y H:i', strtotime($rem['remind_at'])) ?></strong>
                                <small>
                                    Тип: <?= match($rem['type']) { 'email' => 'Email', 'web' => 'Web', 'both' => 'Email + Web' } ?>
                                    <?php if ($rem['is_sent']): ?>
                                        | Відправлено: <?= date('d.m.Y H:i', strtotime($rem['sent_at'])) ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <?php if (!$rem['is_sent']): ?>
                                <a href="/reminders/delete?id=<?= $rem['id'] ?>" class="btn btn-sm btn-danger"
                                   onclick="return confirm('Видалити нагадування?')">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Додати нагадування -->
            <div class="mt-20">
                <h4>Додати нагадування</h4>
                <form method="POST" action="/reminders/store" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf ?? $_SESSION['csrf_token'] ?? '') ?>">
                    <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                    <div class="grid grid-3">
                        <div class="form-group">
                            <input type="datetime-local" name="remind_at" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <select name="type" class="form-control">
                                <option value="both">Email + Web</option>
                                <option value="email">Email</option>
                                <option value="web">Web</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Додати
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
